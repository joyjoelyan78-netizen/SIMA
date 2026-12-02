<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use App\Models\SpkAssessment;
use App\Models\SpkCriterion;
use App\Models\SpkPeriod;
use App\Models\SpkResult;
use App\Models\SpkRun;
use App\Models\SpkScheme;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SawCalculator;
use App\Services\SpkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class SpkController extends Controller
{
    public function __construct(private SpkService $spk, private SawCalculator $saw) {}

    /** Skema yang boleh diakses user: admin semua, Guru BK hanya konseling. */
    private function schemesFor(User $user)
    {
        abort_unless($user->isAdmin() || $user->isBk(), 403);

        return SpkScheme::when(! $user->isAdmin(), fn ($q) => $q->where('code', 'counseling'))->orderBy('id')->get();
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $schemes = $this->schemesFor($user);
        $semesters = Semester::with('academicYear')->orderByDesc('start_date')->get();
        $periods = SpkPeriod::with(['scheme', 'semester.academicYear', 'runs'])->whereIn('spk_scheme_id', $schemes->pluck('id'))->orderByDesc('id')->get();

        return view('spk.index', compact('schemes', 'semesters', 'periods') + ['criteria' => SpkCriterion::whereIn('spk_scheme_id', $schemes->pluck('id'))->orderBy('sort_order')->get()->groupBy('spk_scheme_id')]);
    }

    public function periodeStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'spk_scheme_id' => ['required', 'exists:spk_schemes,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);
        $scheme = SpkScheme::findOrFail($data['spk_scheme_id']);
        $user = $request->user();
        abort_unless($user->isAdmin() || ($user->isBk() && $scheme->code === 'counseling'), 403);
        if (SpkPeriod::where('spk_scheme_id', $scheme->id)->where('semester_id', $data['semester_id'])->exists()) {
            throw ValidationException::withMessages(['semester_id' => 'Periode untuk skema dan semester ini sudah ada.']);
        }
        $sem = Semester::with('academicYear')->findOrFail($data['semester_id']);
        $period = SpkPeriod::create([
            'spk_scheme_id' => $scheme->id, 'semester_id' => $sem->id, 'status' => 'draft', 'created_by' => $user->id,
            'name' => $data['name'] ?: $scheme->name.' — '.$sem->label,
        ]);
        ActivityLogger::log('tambah', 'spk', 'Periode SPK '.$period->name, $period);

        return redirect()->route('spk.periode.show', $period)->with('success', 'Periode penilaian dibuat.');
    }

    public function periode(SpkPeriod $period): View
    {
        $this->authorize('view', $period);
        $period->load(['scheme.criteria', 'semester.academicYear', 'runs.calculator', 'runs.approvals.user']);
        $current = $period->scheme->criteria->sortBy('sort_order');

        return view('spk.periode', ['period' => $period, 'criteria' => $current, 'weightSum' => $current->sum('weight')]);
    }

    public function hitung(Request $request, SpkPeriod $period): RedirectResponse
    {
        $this->authorize('manage', $period);
        try {
            $run = $this->spk->calculate($period, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('spk.run', $run)->with('success', "Perhitungan SAW selesai (run #{$run->run_number}).");
    }

    public function run(Request $request, SpkRun $run): View
    {
        $this->authorize('view', $run);
        $run->load(['period.scheme', 'period.semester.academicYear', 'criteria', 'calculator', 'approvals.user']);
        $criteria = $run->criteria->sortBy('sort_order')->values();

        $results = SpkResult::with(['alternative', 'details'])->where('spk_run_id', $run->id)->get();
        $complete = $results->where('is_complete', true)->sortBy([['rank', 'asc'], ['alternative.label', 'asc']])->values();
        $incomplete = $results->where('is_complete', false)->sortBy('alternative.label')->values();

        $stats = [];
        foreach ($criteria as $c) {
            $col = $complete->map(fn ($r) => $r->details->firstWhere('spk_run_criterion_id', $c->id)?->raw_value)->filter(fn ($v) => $v !== null);
            $stats[$c->id] = ['max' => $col->max(), 'min' => $col->min()];
        }

        $isCounseling = $run->period->scheme->code === 'counseling';
        $weightedRisk = [];
        if ($isCounseling) {
            foreach ($complete as $r) {
                $sum = 0;
                foreach ($criteria as $c) {
                    $sum += $c->weight * (float) ($r->details->firstWhere('spk_run_criterion_id', $c->id)?->raw_value ?? 0);
                }
                $weightedRisk[$r->id] = round($sum, 2);
            }
        }

        return view('spk.run', [
            'run' => $run, 'criteria' => $criteria, 'complete' => $complete, 'incomplete' => $incomplete, 'stats' => $stats,
            'isCounseling' => $isCounseling, 'weightedRisk' => $weightedRisk, 'canApprove' => $request->user()->can('approve', $run),
            'canManage' => $request->user()->can('manage', $run),
        ]);
    }

    /** Detail & alasan perhitungan untuk satu kandidat. */
    public function hasil(Request $request, SpkResult $result): View
    {
        $result->load(['run.period.scheme', 'run.criteria', 'alternative', 'details']);
        $this->authorize('view', $result->run);
        $notes = SpkAssessment::where('spk_run_id', $result->spk_run_id)->where('spk_alternative_id', $result->spk_alternative_id)->get()->keyBy('spk_run_criterion_id');

        return view('spk.hasil', ['result' => $result, 'run' => $result->run, 'criteria' => $result->run->criteria->sortBy('sort_order'), 'notes' => $notes]);
    }

    public function ajukan(Request $request, SpkRun $run): RedirectResponse
    {
        $this->authorize('manage', $run);
        try {
            $this->spk->submit($run, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Hasil diajukan untuk persetujuan.');
    }

    public function putusan(Request $request, SpkRun $run): RedirectResponse
    {
        $this->authorize('approve', $run);
        $data = $request->validate(['decision' => ['required', 'in:approved,rejected'], 'note' => ['nullable', 'string', 'max:500']]);
        try {
            $this->spk->decide($run, $request->user(), $data['decision'] === 'approved', $data['note'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Keputusan persetujuan disimpan. Hasil SPK adalah rekomendasi pendukung keputusan.');
    }

    /** Pengaturan bobot kriteria (total wajib 100%). Hasil lama tidak berubah karena memakai snapshot. */
    public function kriteria(Request $request, SpkScheme $scheme): View
    {
        $this->assertCanConfigure($request->user(), $scheme);

        return view('spk.kriteria', ['scheme' => $scheme, 'criteria' => $scheme->criteria()->orderBy('sort_order')->get()]);
    }

    public function kriteriaUpdate(Request $request, SpkScheme $scheme): RedirectResponse
    {
        $this->assertCanConfigure($request->user(), $scheme);
        $data = $request->validate(['weight' => ['required', 'array'], 'weight.*' => ['required', 'numeric', 'between:0,100']]);
        $criteria = $scheme->criteria()->get();
        $payload = [];
        foreach ($criteria as $c) {
            if (! array_key_exists($c->id, $data['weight'])) {
                throw ValidationException::withMessages(['weight' => 'Bobot ada yang belum diisi.']);
            }
            $payload[$c->code] = ['weight' => round($data['weight'][$c->id] / 100, 4), 'type' => $c->type];
        }
        try {
            $this->saw->validateCriteria($payload);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['weight' => $e->getMessage()]);
        }
        DB::transaction(function () use ($criteria, $payload, $scheme) {
            foreach ($criteria as $c) {
                $c->update(['weight' => $payload[$c->code]['weight']]);
            }
            ActivityLogger::log('ubah', 'spk', 'Mengubah bobot kriteria '.$scheme->name, $scheme);
        });

        return redirect()->route('spk.index')->with('success', 'Bobot kriteria diperbarui. Hasil perhitungan lama tidak berubah (memakai snapshot).');
    }

    private function assertCanConfigure(User $user, SpkScheme $scheme): void
    {
        abort_unless($user->isAdmin() || ($user->isBk() && $scheme->code === 'counseling'), 403);
    }
}

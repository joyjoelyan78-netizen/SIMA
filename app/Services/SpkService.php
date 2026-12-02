<?php

namespace App\Services;

use App\Models\SpkAlternative;
use App\Models\SpkApproval;
use App\Models\SpkAssessment;
use App\Models\SpkCriterion;
use App\Models\SpkPeriod;
use App\Models\SpkResult;
use App\Models\SpkResultDetail;
use App\Models\SpkRun;
use App\Models\SpkRunCriterion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SpkService
{
    public function __construct(
        private SawCalculator $saw,
        private SpkDataService $data,
    ) {}

    public function calculate(SpkPeriod $period, User $by): SpkRun
    {
        $period->loadMissing('scheme', 'semester');
        $scheme = $period->scheme;
        $criteria = SpkCriterion::where('spk_scheme_id', $scheme->id)->orderBy('sort_order')->get();

        $crit = [];
        foreach ($criteria as $c) {
            $crit[$c->code] = ['weight' => $c->weight, 'type' => $c->type, 'name' => $c->name];
        }
        $this->saw->validateCriteria($crit); // lempar exception jika bobot tidak 100%

        $candidates = $this->data->candidates($scheme->code, $period->semester);
        if (! $candidates) {
            throw new InvalidArgumentException('Tidak ada kandidat pada periode ini.');
        }

        return DB::transaction(function () use ($period, $by, $scheme, $criteria, $crit, $candidates) {
            $alts = [];
            foreach ($candidates as $cand) {
                $alts[$cand['id']] = SpkAlternative::firstOrCreate(
                    ['spk_period_id' => $period->id, 'subject_type' => $scheme->subject_type, 'subject_id' => $cand['id']],
                    ['label' => $cand['label']]
                );
            }

            $run = SpkRun::create([
                'spk_period_id' => $period->id,
                'run_number' => ((int) SpkRun::where('spk_period_id', $period->id)->max('run_number')) + 1,
                'calculated_by' => $by->id,
                'calculated_at' => now(),
                'status' => 'calculated',
            ]);

            $runCrit = [];
            foreach ($criteria as $c) { // snapshot kriteria & bobot
                $runCrit[$c->code] = SpkRunCriterion::create([
                    'spk_run_id' => $run->id, 'spk_criterion_id' => $c->id, 'code' => $c->code, 'name' => $c->name,
                    'weight' => $c->weight, 'type' => $c->type, 'sort_order' => $c->sort_order,
                ]);
            }

            $matrix = [];
            $notes = [];
            foreach ($candidates as $cand) {
                $vals = $this->data->values($scheme->code, $cand['id'], $period->semester);
                foreach ($crit as $code => $_) {
                    $v = $vals[$code]['value'] ?? null;
                    $matrix[$cand['id']][$code] = $v;
                    SpkAssessment::create([
                        'spk_run_id' => $run->id, 'spk_alternative_id' => $alts[$cand['id']]->id,
                        'spk_run_criterion_id' => $runCrit[$code]->id, 'value' => $v, 'source_note' => $vals[$code]['note'] ?? null,
                    ]);
                }
            }

            $labels = collect($candidates)->pluck('label', 'id')->all();
            $calc = $this->saw->calculate($crit, $matrix, $labels);

            foreach ($calc['results'] as $sid => $r) {
                $res = SpkResult::create([
                    'spk_run_id' => $run->id, 'spk_alternative_id' => $alts[$sid]->id, 'is_complete' => true,
                    'preference' => $r['preference'], 'rank' => $r['rank'], 'is_tied' => $r['tied'],
                ]);
                foreach ($crit as $code => $_) {
                    SpkResultDetail::create([
                        'spk_result_id' => $res->id, 'spk_run_criterion_id' => $runCrit[$code]->id,
                        'raw_value' => $calc['complete'][$sid][$code], 'normalized' => $calc['normalized'][$sid][$code],
                        'weighted' => $calc['weighted'][$sid][$code],
                    ]);
                }
            }
            foreach ($calc['incomplete'] as $sid => $missing) {
                $names = collect($missing)->map(fn ($c) => $crit[$c]['name'])->implode(', ');
                SpkResult::create([
                    'spk_run_id' => $run->id, 'spk_alternative_id' => $alts[$sid]->id, 'is_complete' => false,
                    'missing_note' => 'Data belum lengkap: '.$names,
                ]);
            }

            $run->update(['complete_count' => count($calc['complete']), 'incomplete_count' => count($calc['incomplete'])]);
            $period->update(['status' => 'calculated']);

            ActivityLogger::log('hitung', 'spk', "Perhitungan SAW {$scheme->name} periode {$period->name} (run #{$run->run_number})", $run, $by->id);

            return $run;
        });
    }

    public function submit(SpkRun $run, User $by): void
    {
        $this->ensureStatus($run, ['calculated', 'rejected']);
        DB::transaction(function () use ($run, $by) {
            $run->update(['status' => 'pending_approval']);
            $run->period->update(['status' => 'pending_approval']);
            SpkApproval::create(['spk_run_id' => $run->id, 'user_id' => $by->id, 'decision' => 'submitted', 'decided_at' => now()]);
            ActivityLogger::log('ajukan', 'spk', "Hasil SPK run #{$run->run_number} diajukan untuk persetujuan", $run, $by->id);
        });
    }

    public function decide(SpkRun $run, User $by, bool $approve, ?string $note = null): void
    {
        $this->ensureStatus($run, ['pending_approval']);
        $status = $approve ? 'approved' : 'rejected';
        DB::transaction(function () use ($run, $by, $status, $note) {
            $run->update(['status' => $status]);
            $run->period->update(['status' => $status]);
            SpkApproval::create(['spk_run_id' => $run->id, 'user_id' => $by->id, 'decision' => $status, 'note' => $note, 'decided_at' => now()]);
            ActivityLogger::log($status === 'approved' ? 'setujui' : 'tolak', 'spk', "Hasil SPK run #{$run->run_number} {$status}", $run, $by->id);
        });
    }

    private function ensureStatus(SpkRun $run, array $allowed): void
    {
        if (! in_array($run->status, $allowed, true)) {
            throw new InvalidArgumentException("Status run saat ini ({$run->status}) tidak memungkinkan aksi ini.");
        }
    }
}

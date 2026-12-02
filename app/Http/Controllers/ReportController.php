<?php

namespace App\Http\Controllers;

use App\Exports\ArrayExport;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    private function filters(Request $request): array
    {
        return $request->validate([
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'], 'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'], 'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'run_id' => ['nullable', 'integer'],
        ]);
    }

    private function ensureAllowed(Request $request): void
    {
        abort_if($request->user()->hasRole(User::ROLE_SISWA), 403);
    }

    public function index(Request $request): View
    {
        $this->ensureAllowed($request);

        return view('laporan.index', ['types' => ReportService::allowedTypes($request->user())]);
    }

    public function show(Request $request, string $type): View
    {
        $this->ensureAllowed($request);
        $f = $this->filters($request);
        $data = $this->reports->build($type, $f, $request->user());
        ActivityLogger::log('lihat', 'laporan', $data['title']);

        return view('laporan.show', $this->viewData($type, $f, $data));
    }

    public function cetak(Request $request, string $type): View
    {
        $this->ensureAllowed($request);
        $f = $this->filters($request);
        $data = $this->reports->build($type, $f, $request->user());
        ActivityLogger::log('cetak', 'laporan', $data['title']);

        return view('laporan.print', ['data' => $data, 'school' => SchoolSetting::current(), 'type' => $type, 'autoprint' => true]);
    }

    public function excel(Request $request, string $type)
    {
        $this->ensureAllowed($request);
        if (! class_exists(\Maatwebsite\Excel\Facades\Excel::class)) {
            return back()->with('error', 'Ekspor Excel membutuhkan paket maatwebsite/excel. Jalankan: composer require maatwebsite/excel');
        }
        $data = $this->reports->build($type, $this->filters($request), $request->user());
        ActivityLogger::log('ekspor_excel', 'laporan', $data['title']);

        return \Maatwebsite\Excel\Facades\Excel::download(new ArrayExport($data['headings'], $data['rows']), 'laporan-'.$type.'-'.now()->format('Ymd-His').'.xlsx');
    }

    public function pdf(Request $request, string $type)
    {
        $this->ensureAllowed($request);
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return back()->with('error', 'Ekspor PDF membutuhkan paket barryvdh/laravel-dompdf. Jalankan: composer require barryvdh/laravel-dompdf');
        }
        $data = $this->reports->build($type, $this->filters($request), $request->user());
        ActivityLogger::log('ekspor_pdf', 'laporan', $data['title']);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('laporan.print', ['data' => $data, 'school' => SchoolSetting::current(), 'type' => $type, 'autoprint' => false])
            ->setPaper('a4', count($data['headings']) > 7 ? 'landscape' : 'portrait')->download('laporan-'.$type.'-'.now()->format('Ymd-His').'.pdf');
    }

    private function viewData(string $type, array $f, array $data): array
    {
        return [
            'type' => $type, 'f' => $f, 'data' => $data, 'types' => ReportService::TYPES,
            'classes' => SchoolClass::orderBy('name')->pluck('name', 'id'), 'subjects' => Subject::orderBy('name')->pluck('name', 'id'),
            'semesters' => Semester::with('academicYear')->orderByDesc('start_date')->get()->mapWithKeys(fn ($s) => [$s->id => $s->label]),
            'years' => AcademicYear::orderByDesc('start_date')->pluck('name', 'id'),
        ];
    }
}

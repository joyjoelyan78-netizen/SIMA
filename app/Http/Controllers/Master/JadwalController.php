<?php

namespace App\Http\Controllers\Master;

use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingSchedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class JadwalController extends MasterController
{
    protected function model(): string { return TeachingSchedule::class; }

    protected function cfg(): array
    {
        $sem = fn () => Semester::with('academicYear')->orderByDesc('start_date')->get()->mapWithKeys(fn ($s) => [$s->id => $s->label])->all();

        return [
            'title' => 'Jadwal Mengajar', 'slug' => 'jadwal', 'with' => ['teacher', 'subject', 'schoolClass', 'semester.academicYear'],
            'columns' => [
                'Hari' => fn ($r) => $r->day_name, 'Jam' => fn ($r) => substr($r->start_time, 0, 5).' – '.substr($r->end_time, 0, 5),
                'Kelas' => 'schoolClass.name', 'Mapel' => 'subject.name', 'Guru' => 'teacher.name', 'Semester' => fn ($r) => $r->semester->label,
            ],
            'fields' => [
                ['name' => 'semester_id', 'label' => 'Semester', 'type' => 'select', 'required' => true, 'options' => $sem, 'default' => Semester::active()?->id],
                ['name' => 'class_id', 'label' => 'Kelas', 'type' => 'select', 'required' => true, 'options' => fn () => SchoolClass::orderBy('name')->pluck('name', 'id')->all()],
                ['name' => 'subject_id', 'label' => 'Mata Pelajaran', 'type' => 'select', 'required' => true, 'options' => fn () => Subject::orderBy('name')->pluck('name', 'id')->all()],
                ['name' => 'teacher_id', 'label' => 'Guru Pengajar', 'type' => 'select', 'required' => true, 'options' => fn () => Teacher::where('is_bk', false)->orderBy('name')->pluck('name', 'id')->all()],
                ['name' => 'day_of_week', 'label' => 'Hari', 'type' => 'select', 'required' => true, 'options' => TeachingSchedule::DAYS],
                ['name' => 'start_time', 'label' => 'Jam Mulai', 'type' => 'time', 'required' => true],
                ['name' => 'end_time', 'label' => 'Jam Selesai', 'type' => 'time', 'required' => true],
                ['name' => 'room', 'label' => 'Ruang'],
            ],
            'search_rel' => ['teacher' => ['name'], 'subject' => ['name'], 'schoolClass' => ['name']],
            'order' => [['day_of_week', 'asc'], ['start_time', 'asc']],
            'filters' => [
                'semester_id' => ['label' => 'Semester', 'options' => $sem],
                'class_id' => ['label' => 'Kelas', 'options' => fn () => SchoolClass::orderBy('name')->pluck('name', 'id')->all()],
                'teacher_id' => ['label' => 'Guru', 'options' => fn () => Teacher::where('is_bk', false)->orderBy('name')->pluck('name', 'id')->all()],
                'day_of_week' => ['label' => 'Hari', 'options' => TeachingSchedule::DAYS],
            ],
            'guards' => ['teacherAttendances' => 'absensi guru', 'studentAttendances' => 'absensi siswa', 'confirmations' => 'konfirmasi mengajar'],
        ];
    }

    protected function rules(?Model $item): array
    {
        return [
            'semester_id' => ['required', 'exists:semesters,id'],
            'class_id' => ['required', 'exists:classes,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'teacher_id' => ['required', 'exists:teachers,id'],
            'day_of_week' => ['required', 'integer', 'between:1,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:30'],
        ];
    }

    /** Cegah bentrok jadwal guru dan kelas pada hari & rentang jam yang beririsan. */
    protected function extraValidate(array $data, ?Model $item): void
    {
        foreach (['teacher_id' => 'Guru', 'class_id' => 'Kelas'] as $col => $label) {
            $clash = TeachingSchedule::where('semester_id', $data['semester_id'])->where('day_of_week', $data['day_of_week'])
                ->where($col, $data[$col])->when($item, fn ($q) => $q->where('id', '!=', $item->id))
                ->where('start_time', '<', $data['end_time'].':00')->where('end_time', '>', $data['start_time'].':00')->exists();
            if ($clash) {
                throw ValidationException::withMessages([$col => "{$label} sudah memiliki jadwal yang bentrok pada hari dan jam tersebut."]);
            }
        }
    }

    protected function describe(Model $item): string
    {
        return ($item->schoolClass->name ?? '-').' / '.($item->subject->name ?? '-');
    }
}

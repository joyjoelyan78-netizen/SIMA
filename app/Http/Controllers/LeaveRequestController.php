<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeaveRequestController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->canTeach(), 403);
        $q = LeaveRequest::with(['teacher', 'reviewer'])->orderByDesc('created_at');
        if (! $user->isAdmin()) {
            $q->where('teacher_id', $user->teacher->id);
        }
        if ($request->filled('status') && in_array($request->status, ['pending', 'approved', 'rejected'], true)) {
            $q->where('status', $request->status);
        }

        return view('absensi.izin-index', ['items' => $q->paginate(15)->withQueryString()]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->canTeach(), 403);

        return view('absensi.izin-create');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canTeach(), 403);
        $data = $request->validate([
            'type' => ['required', 'in:izin,sakit'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);
        $path = $request->hasFile('attachment') ? $request->file('attachment')->store('leave-attachments', 'local') : null;

        $leave = LeaveRequest::create([
            'teacher_id' => $request->user()->teacher->id, 'type' => $data['type'], 'start_date' => $data['start_date'],
            'end_date' => $data['end_date'], 'reason' => $data['reason'], 'attachment_path' => $path, 'status' => 'pending',
        ]);
        ActivityLogger::log('ajukan', 'izin', 'Pengajuan '.$data['type'].' guru', $leave);

        return redirect()->route('izin.index')->with('success', 'Pengajuan berhasil dikirim dan menunggu persetujuan admin.');
    }

    public function destroy(LeaveRequest $leave): RedirectResponse
    {
        $this->authorize('delete', $leave);
        if ($leave->attachment_path) {
            Storage::disk('local')->delete($leave->attachment_path);
        }
        $leave->delete();
        ActivityLogger::log('hapus', 'izin', 'Membatalkan pengajuan izin');

        return back()->with('success', 'Pengajuan dibatalkan.');
    }

    public function review(Request $request, LeaveRequest $leave): RedirectResponse
    {
        $this->authorize('review', $leave);
        $data = $request->validate(['decision' => ['required', 'in:approved,rejected'], 'review_note' => ['nullable', 'string', 'max:500']]);
        if ($leave->status !== 'pending') {
            return back()->with('error', 'Pengajuan ini sudah diproses.');
        }
        $leave->update(['status' => $data['decision'], 'review_note' => $data['review_note'] ?? null, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        ActivityLogger::log($data['decision'] === 'approved' ? 'setujui' : 'tolak', 'izin', 'Pengajuan '.$leave->type.' guru '.$data['decision'], $leave);

        return back()->with('success', 'Pengajuan telah '.($data['decision'] === 'approved' ? 'disetujui' : 'ditolak').'.');
    }

    public function lampiran(Request $request, LeaveRequest $leave): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->teacher?->id === $leave->teacher_id, 403);
        abort_unless($leave->attachment_path && Storage::disk('local')->exists($leave->attachment_path), 404);

        return Storage::disk('local')->response($leave->attachment_path);
    }
}

<div class="row g-3 mb-3">
    <div class="col-lg-8"><div class="card h-100"><div class="card-header">Jadwal Hari Ini — {{ $today->translatedFormat('l, d F Y') }}</div><div class="card-body">
        <div class="table-responsive"><table class="table align-middle mb-0">
            <thead><tr><th>Jam</th><th>Kelas</th><th>Mapel</th><th>Absen Datang</th><th>Absensi Siswa</th><th></th></tr></thead><tbody>
            @forelse($todays as $s)
                @php($a = $att->get($s->id))
                <tr><td>{{ substr($s->start_time,0,5) }}–{{ substr($s->end_time,0,5) }}</td><td>{{ $s->schoolClass->name }}</td><td>{{ $s->subject->name }}</td>
                    <td>@if($a)@include('partials.status-badge', ['s' => $a->status])@else<span class="badge bg-secondary">Belum</span>@endif</td>
                    <td>@if(in_array($s->id, $filled))<span class="badge bg-success">Sudah</span>@else<span class="badge bg-danger">Belum diisi</span>@endif</td>
                    <td class="text-end"><a href="{{ route('absensi-guru.index') }}" class="btn btn-sm btn-outline-primary">Buka</a></td></tr>
            @empty<tr><td colspan="6" class="text-center text-muted py-3">Tidak ada jadwal hari ini.</td></tr>@endforelse
            </tbody></table></div>
    </div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Kelas yang Saya Ajar & Rata-rata Nilai</div><ul class="list-group list-group-flush">
        @foreach($combos as $c)<li class="list-group-item d-flex justify-content-between small">{{ $c->schoolClass->name }} — {{ $c->subject->name }}<span class="badge bg-primary">{{ $avg[$c->class_id.'-'.$c->subject_id] ?? '-' }}</span></li>@endforeach
        @if($combos->isEmpty())<li class="list-group-item text-muted">Belum ada jadwal.</li>@endif</ul></div></div>
</div>

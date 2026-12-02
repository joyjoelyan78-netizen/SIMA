@extends('layouts.app')
@section('title', 'Isi Absensi Siswa')
@section('content')
<h3 class="page-title mb-1">Absensi {{ $schedule->schoolClass->name }} — {{ $schedule->subject->name }}</h3>
<p class="text-muted">{{ $date->translatedFormat('l, d F Y') }}, {{ substr($schedule->start_time,0,5) }}–{{ substr($schedule->end_time,0,5) }}</p>
@if($locked)<div class="alert alert-warning">Batas waktu perubahan telah lewat. Data hanya dapat dilihat; hubungi admin untuk koreksi.</div>@endif
<form method="POST" action="{{ route('absensi-siswa.store', $schedule) }}">
    @csrf
    <input type="hidden" name="date" value="{{ $date->toDateString() }}">
    <div class="card"><div class="card-body">
        <div class="row g-2 mb-3 no-print">
            <div class="col-12 col-md-4"><input type="search" id="searchName" class="form-control" placeholder="Cari nama siswa..."></div>
            <div class="col-12 col-md-3"><select id="filterStatus" class="form-select"><option value="">Semua status</option>@foreach($statuses as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
            @unless($locked)<div class="col-12 col-md-auto"><button type="button" id="markAll" class="btn btn-outline-success"><i class="bi bi-check2-all"></i> Tandai semua hadir</button></div>@endunless
        </div>
        <div class="table-responsive"><table class="table align-middle" id="attTable">
            <thead><tr><th>#</th><th>NIS</th><th>Nama</th><th>Status</th><th>Terlambat</th><th>Catatan</th></tr></thead>
            <tbody>
            @foreach($students as $s)
                @php($row = $existing->get($s->id))
                @php($cur = old("status.$s->id", $row?->status ?? 'hadir'))
                <tr data-name="{{ strtolower($s->name) }}" data-status="{{ $cur }}">
                    <td>{{ $loop->iteration }}</td><td data-label="NIS">{{ $s->nis }}</td><td data-label="Nama">{{ $s->name }}</td>
                    <td class="text-nowrap" data-label="Status">
                        @foreach($statuses as $k => $l)
                            <div class="form-check form-check-inline">
                                <input class="form-check-input st-radio" type="radio" name="status[{{ $s->id }}]" id="s{{ $s->id }}{{ $k }}" value="{{ $k }}" @checked($cur === $k) @disabled($locked)>
                                <label class="form-check-label" for="s{{ $s->id }}{{ $k }}">{{ $l }}</label>
                            </div>
                        @endforeach
                        @if($locked)<input type="hidden" name="status[{{ $s->id }}]" value="{{ $cur }}">@endif
                    </td>
                    <td data-label="Terlambat"><input type="checkbox" class="form-check-input" name="late[{{ $s->id }}]" value="1" @checked(old("late.$s->id", $row?->is_late)) @disabled($locked)></td>
                    <td data-label="Catatan"><input type="text" name="note[{{ $s->id }}]" value="{{ old("note.$s->id", $row?->note) }}" class="form-control form-control-sm" maxlength="200" @disabled($locked)></td>
                </tr>
            @endforeach
            </tbody></table></div>
        @unless($locked)
            <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan Absensi</button>
        @endunless
        <a href="{{ route('absensi-siswa.index', ['date' => $date->toDateString()]) }}" class="btn btn-outline-secondary">Kembali</a>
    </div></div>
</form>
@endsection
@push('scripts')
<script>
(function () {
  var rows = document.querySelectorAll('#attTable tbody tr');
  function apply() {
    var q = document.getElementById('searchName').value.toLowerCase(), st = document.getElementById('filterStatus').value;
    rows.forEach(function (r) {
      var cur = r.querySelector('.st-radio:checked'); var s = cur ? cur.value : '';
      r.style.display = (r.dataset.name.indexOf(q) > -1 && (!st || s === st)) ? '' : 'none';
    });
  }
  document.getElementById('searchName').addEventListener('input', apply);
  document.getElementById('filterStatus').addEventListener('change', apply);
  document.querySelectorAll('.st-radio').forEach(function (r) { r.addEventListener('change', apply); });
  var mk = document.getElementById('markAll');
  if (mk) mk.addEventListener('click', function () {
    document.querySelectorAll('input.st-radio[value="hadir"]').forEach(function (r) { r.checked = true; }); apply();
  });
})();
</script>
@endpush

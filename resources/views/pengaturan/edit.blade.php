@extends('layouts.app')
@section('title', 'Pengaturan Sekolah')
@section('content')
<h3 class="page-title mb-3">Pengaturan Sekolah</h3>
<form method="POST" action="{{ route('pengaturan.update') }}">@csrf @method('PUT')
<div class="row g-3">
    <div class="col-lg-7"><div class="card h-100"><div class="card-header">Identitas & Absensi GPS</div><div class="card-body row g-3">
        <div class="col-md-8"><label class="form-label">Nama Sekolah *</label><input name="school_name" value="{{ old('school_name', $setting->school_name) }}" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label">NPSN</label><input name="npsn" value="{{ old('npsn', $setting->npsn) }}" class="form-control"></div>
        <div class="col-md-8"><label class="form-label">Alamat</label><input name="address" value="{{ old('address', $setting->address) }}" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Telepon</label><input name="phone" value="{{ old('phone', $setting->phone) }}" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Latitude *</label><input name="latitude" value="{{ old('latitude', $setting->latitude) }}" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Longitude *</label><input name="longitude" value="{{ old('longitude', $setting->longitude) }}" class="form-control" required></div>
        <div class="col-12"><button type="button" id="useMyLoc" class="btn btn-sm btn-outline-primary"><i class="bi bi-crosshair"></i> Pakai lokasi saya sekarang</button> <span class="small text-muted">(butuh HTTPS/localhost)</span></div>
        <div class="col-md-6"><label class="form-label">Radius Absensi (meter) *</label><input type="number" name="attendance_radius_m" value="{{ old('attendance_radius_m', $setting->attendance_radius_m) }}" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Akurasi GPS Maksimum (meter) *</label><input type="number" name="max_gps_accuracy_m" value="{{ old('max_gps_accuracy_m', $setting->max_gps_accuracy_m) }}" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Toleransi Keterlambatan Guru (menit) *</label><input type="number" name="late_tolerance_min" value="{{ old('late_tolerance_min', $setting->late_tolerance_min) }}" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Batas Edit Absensi Siswa oleh Guru (jam) *</label><input type="number" name="student_edit_window_hours" value="{{ old('student_edit_window_hours', $setting->student_edit_window_hours) }}" class="form-control" required></div>
    </div></div></div>
    <div class="col-lg-5"><div class="card h-100"><div class="card-header">Bobot Penilaian (total 100%)</div><div class="card-body">
        @foreach($types as $k => $l)
            <div class="mb-2 row"><label class="col-6 col-form-label">{{ $l }}</label><div class="col-6"><div class="input-group"><input type="number" step="0.01" min="0" max="100" name="weights[{{ $k }}]" value="{{ old("weights.$k", $weights[$k]) }}" class="form-control wbobot" required><span class="input-group-text">%</span></div></div></div>
        @endforeach
        <div class="fw-semibold">Total: <span id="wsum">0</span>%</div>
        <div class="form-text">Nilai akhir = rata-rata tiap jenis × bobot. Jenis komponen yang belum ada nilainya tidak dihitung 0.</div>
    </div></div></div>
</div>
<button class="btn btn-primary mt-3"><i class="bi bi-save"></i> Simpan Pengaturan</button>
</form>
@endsection
@push('scripts')
<script>
(function(){
  var f=function(){var s=0;document.querySelectorAll('.wbobot').forEach(function(i){s+=parseFloat(i.value)||0});var e=document.getElementById('wsum');e.textContent=s.toFixed(2);e.className=Math.abs(s-100)<0.01?'text-success':'text-danger';};
  document.querySelectorAll('.wbobot').forEach(function(i){i.addEventListener('input',f)});f();
  document.getElementById('useMyLoc').addEventListener('click',function(){
    if(!navigator.geolocation||!window.isSecureContext){alert('GPS butuh HTTPS atau localhost.');return;}
    navigator.geolocation.getCurrentPosition(function(p){document.querySelector('[name=latitude]').value=p.coords.latitude.toFixed(7);document.querySelector('[name=longitude]').value=p.coords.longitude.toFixed(7);},function(){alert('Gagal mengambil lokasi.');},{enableHighAccuracy:true});
  });
})();
</script>
@endpush

@extends('layouts.app')
@section('title', 'Absen Datang')
@section('content')
<h3 class="page-title mb-3">Absen Datang</h3>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card"><div class="card-body">
            <dl class="row mb-0 small">
                <dt class="col-4">Kelas</dt><dd class="col-8">{{ $schedule->schoolClass->name }}</dd>
                <dt class="col-4">Mapel</dt><dd class="col-8">{{ $schedule->subject->name }}</dd>
                <dt class="col-4">Jam</dt>
                <dd class="col-8">
                    {{ substr($schedule->start_time,0,5) }}–{{ substr($schedule->end_time,0,5) }}
                </dd>

                <dt class="col-4">Toleransi</dt>
                <dd class="col-8">{{ $settings->late_tolerance_min }} menit</dd>

                <dt class="col-4">Batas Absen</dt>
                <dd class="col-8">
                    <strong>{{ $attendanceDeadline->copy()->subMinute()->format('H:i') }}</strong>
                </dd>
                <dt class="col-4">Radius</dt><dd class="col-8">{{ $settings->attendance_radius_m }} m dari sekolah</dd>
            </dl>
            <hr>
            <div id="gpsStatus" class="alert alert-secondary py-2 small mb-2"><i class="bi bi-hourglass-split"></i> Mengambil lokasi...</div>
            <button type="button" id="btnGps" class="btn btn-outline-primary btn-sm"><i class="bi bi-crosshair"></i> Ambil ulang lokasi</button>
            <div class="small text-muted mt-3">GPS dan kamera hanya dapat dipakai lewat <strong>HTTPS</strong> atau <strong>localhost</strong>. Foto harus diambil langsung dari kamera, bukan dari galeri.</div>
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card"><div class="card-body camera-box">
            <video id="video" autoplay playsinline muted></video>
            <canvas id="canvas" class="d-none"></canvas>
            <img id="preview" class="d-none" alt="Pratinjau foto">
            <div class="mt-3 d-flex gap-2 flex-wrap">
                <button type="button" id="btnCam" class="btn btn-outline-primary"><i class="bi bi-camera-video"></i> Aktifkan Kamera</button>
                <button type="button" id="btnShot" class="btn btn-primary" disabled><i class="bi bi-camera"></i> Ambil Foto</button>
                <button type="button" id="btnRetake" class="btn btn-outline-secondary d-none"><i class="bi bi-arrow-repeat"></i> Ulangi</button>
            </div>
            <form method="POST" action="{{ route('absensi-guru.store', $schedule) }}" id="attForm" class="mt-3">
                @csrf
                <input type="hidden" name="latitude" id="lat"><input type="hidden" name="longitude" id="lng">
                <input type="hidden" name="accuracy" id="acc"><input type="hidden" name="photo" id="photo">
                <button type="submit" id="btnSend" class="btn btn-success" disabled><i class="bi bi-send"></i> Kirim Absensi</button>
                <a href="{{ route('absensi-guru.index') }}" class="btn btn-outline-secondary">Batal</a>
            </form>
        </div></div>
    </div>
</div>
@endsection
@push('scripts')
<script>
(function () {
  var maxAcc = {{ (int) $settings->max_gps_accuracy_m }};
  var st = document.getElementById('gpsStatus'), gpsOk = false, photoOk = false, stream = null;
  var $ = function (id) { return document.getElementById(id); };
  function refresh() { $('btnSend').disabled = !(gpsOk && photoOk); }
  function setStatus(cls, html) { st.className = 'alert alert-' + cls + ' py-2 small mb-2'; st.innerHTML = html; }

  function getLocation() {
    gpsOk = false; refresh();
    if (!window.isSecureContext) { setStatus('danger', 'Halaman harus dibuka lewat HTTPS atau localhost agar GPS/kamera dapat dipakai.'); return; }
    if (!navigator.geolocation) { setStatus('danger', 'Browser tidak mendukung GPS.'); return; }
    setStatus('secondary', 'Mengambil lokasi...');
    navigator.geolocation.getCurrentPosition(function (p) {
      $('lat').value = p.coords.latitude; $('lng').value = p.coords.longitude; $('acc').value = p.coords.accuracy;
      if (p.coords.accuracy > maxAcc) {
        setStatus('warning', 'Akurasi GPS terlalu buruk (' + Math.round(p.coords.accuracy) + ' m, maks ' + maxAcc + ' m). Pindah ke tempat terbuka lalu ambil ulang.');
        return;
      }
      gpsOk = true; refresh();
      setStatus('success', 'Lokasi didapat. Akurasi ±' + Math.round(p.coords.accuracy) + ' m. Jarak akan diverifikasi server.');
    }, function (e) {
      var m = {1: 'Izin lokasi ditolak. Aktifkan izin lokasi pada browser.', 2: 'Lokasi tidak tersedia. Pastikan GPS aktif.', 3: 'Waktu pengambilan lokasi habis. Coba lagi.'};
      setStatus('danger', m[e.code] || 'Gagal mengambil lokasi.');
    }, {enableHighAccuracy: true, timeout: 20000, maximumAge: 0});
  }
  $('btnGps').addEventListener('click', getLocation);
  getLocation();

  $('btnCam').addEventListener('click', function () {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { alert('Kamera tidak tersedia (butuh HTTPS atau localhost).'); return; }
    navigator.mediaDevices.getUserMedia({video: {facingMode: 'user'}, audio: false}).then(function (s) {
      stream = s; $('video').srcObject = s; $('btnShot').disabled = false;
    }).catch(function () { alert('Tidak dapat mengakses kamera. Periksa izin kamera.'); });
  });
  $('btnShot').addEventListener('click', function () {
    var v = $('video'), c = $('canvas');
    if (!v.videoWidth) return;
    var w = Math.min(v.videoWidth, 960), h = Math.round(v.videoHeight * w / v.videoWidth);
    c.width = w; c.height = h; c.getContext('2d').drawImage(v, 0, 0, w, h);
    var data = c.toDataURL('image/jpeg', 0.8);
    $('photo').value = data; $('preview').src = data;
    $('preview').classList.remove('d-none'); v.classList.add('d-none');
    $('btnRetake').classList.remove('d-none'); $('btnShot').classList.add('d-none');
    if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
    photoOk = true; refresh();
  });
  $('btnRetake').addEventListener('click', function () {
    $('preview').classList.add('d-none'); $('video').classList.remove('d-none');
    $('btnRetake').classList.add('d-none'); $('btnShot').classList.remove('d-none'); $('btnShot').disabled = true;
    $('photo').value = ''; photoOk = false; refresh(); $('btnCam').click();
  });
})();
</script>
@endpush

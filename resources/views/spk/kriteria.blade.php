@extends('layouts.app')
@section('title', 'Bobot Kriteria')
@section('content')
<h3 class="page-title mb-3">Bobot Kriteria — {{ $scheme->name }}</h3>
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('spk.kriteria.update', $scheme) }}">@csrf @method('PUT')
        <table class="table align-middle table-narrow-720"><thead><tr><th>Kriteria</th><th>Tipe</th><th class="col-weight">Bobot (%)</th></tr></thead><tbody>
        @foreach($criteria as $c)
            <tr><td>{{ $c->name }}<br><small class="text-muted">{{ $c->formula_note }}</small></td><td>{{ $c->type }}</td>
                <td><input type="number" step="0.01" min="0" max="100" name="weight[{{ $c->id }}]" value="{{ old("weight.$c->id", $c->weight * 100) }}" class="form-control weight" required></td></tr>
        @endforeach
        </tbody><tfoot><tr><th colspan="2">Total</th><th><span id="sum">0</span>%</th></tr></tfoot></table>
        <div class="form-text mb-3">Total bobot harus tepat 100%.</div>
        <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button> <a href="{{ route('spk.index') }}" class="btn btn-outline-secondary">Batal</a>
    </form>
</div></div>
@endsection
@push('scripts')
<script>(function(){var f=function(){var s=0;document.querySelectorAll('.weight').forEach(function(i){s+=parseFloat(i.value)||0});var e=document.getElementById('sum');e.textContent=s.toFixed(2);e.className=Math.abs(s-100)<0.01?'text-success':'text-danger';};document.querySelectorAll('.weight').forEach(function(i){i.addEventListener('input',f)});f();})();</script>
@endpush

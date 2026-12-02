<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>{{ $data['title'] }}</title>
<style>
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color:#111; }
  h2,h4 { margin:0; text-align:center; } .sub { text-align:center; color:#555; margin-bottom:12px; }
  table { width:100%; border-collapse:collapse; } th,td { border:1px solid #888; padding:4px 6px; text-align:left; } th { background:#e8eefb; }
  @media print { .noprint { display:none; } }
</style></head>
<body>
<h2>{{ $school->school_name }}</h2>
<div class="sub">{{ $school->address }}</div>
<h4>{{ $data['title'] }}</h4>
<div class="sub">Dicetak {{ now()->format('d/m/Y H:i') }}</div>
<table><thead><tr><th>No</th>@foreach($data['headings'] as $h)<th>{{ $h }}</th>@endforeach</tr></thead><tbody>
@foreach($data['rows'] as $row)<tr><td>{{ $loop->iteration }}</td>@foreach($row as $c)<td>{{ $c }}</td>@endforeach</tr>@endforeach
</tbody></table>
@if($autoprint)<script>window.onload = function () { window.print(); };</script>@endif
</body></html>

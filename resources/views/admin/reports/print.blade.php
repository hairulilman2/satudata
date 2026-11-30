@extends('layouts.app')

@section('title', $title . ' — Satu Data Sulteng')

@section('styles')
<style>
*{box-sizing:border-box;}
body{margin:0;background:#f3f4f6;color:#172235;font-family:Arial,sans-serif;}
#content{opacity:1!important;}
#loader{display:none!important;}
.print-report{width:min(100% - 40px,1200px);margin:30px auto;padding:32px;background:#fff;}
.print-report-header{margin-bottom:24px;text-align:center;}
.print-report-header h1{margin:0;font-size:20px;text-transform:uppercase;}
.print-report-header p{margin:8px 0 0;color:#64748b;font-size:12px;}
.print-report-meta{margin:18px 0;color:#475569;font-size:11px;}
.print-report-table{width:100%;border-collapse:collapse;font-size:11px;}
.print-report-table th,.print-report-table td{padding:9px 10px;border:1px solid #cbd5e1;text-align:left;vertical-align:top;}
.print-report-table th{background:#eff4fa;font-weight:700;}
.print-report-empty{text-align:center!important;color:#64748b;}
.print-report-toolbar{width:min(100% - 40px,1200px);margin:20px auto 0;display:flex;justify-content:flex-end;}
.print-report-toolbar button{padding:9px 14px;border:0;border-radius:6px;background:#1d4ed8;color:#fff;font:inherit;cursor:pointer;}
@page{size:A4 landscape;margin:12mm}
@media print{body{background:#fff}#content{opacity:1!important}#loader{display:none!important}.print-report{width:100%;margin:0;padding:0}.print-report-toolbar{display:none}.print-report-table{font-size:9pt}.print-report-table thead{display:table-header-group}.print-report-table tr{break-inside:avoid}}
@media(max-width:700px){.print-report{overflow-x:auto;padding:18px}.print-report-table{min-width:680px}}
</style>
@endsection

@section('content')
<div class="print-report-toolbar">
  <button id="print-report-button" type="button">Cetak / Simpan PDF</button>
</div>
<main class="print-report">
  <header class="print-report-header">
    <h1>{{ $title }}</h1>
    <p>SATU DATA PROVINSI SULAWESI TENGAH</p>
  </header>
  <p class="print-report-meta">Dicetak pada {{ now()->format('d/m/Y H:i') }} · {{ count($rows) }} data</p>
  @if (! empty($note))
    <p class="print-report-meta">{{ $note }}</p>
  @endif
  <table class="print-report-table">
    <thead>
      <tr>@foreach ($headers as $header)<th>{{ $header }}</th>@endforeach</tr>
    </thead>
    <tbody>
      @forelse ($rows as $row)
        <tr>@foreach ($row as $value)<td>{{ $value }}</td>@endforeach</tr>
      @empty
        <tr><td class="print-report-empty" colspan="{{ count($headers) }}">Belum ada data untuk ditampilkan.</td></tr>
      @endforelse
    </tbody>
  </table>
</main>
<script nonce="{{ $cspNonce }}">
document.getElementById('print-report-button').addEventListener('click', () => window.print());
window.addEventListener('load', () => window.setTimeout(() => window.print(), 300));
</script>
@endsection

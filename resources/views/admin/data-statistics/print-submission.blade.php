@extends('layouts.app')

@section('title', $title . ' — Data Statistik')

@section('styles')
<style>
*{box-sizing:border-box;}
body{margin:0;background:#f3f4f6;color:#172235;font-family:Arial,sans-serif;}
.submission-print{width:min(100% - 40px,1200px);margin:30px auto;padding:32px;background:#fff;}
.submission-print-header{margin-bottom:24px;text-align:center;}
.submission-print-header h1{margin:0;font-size:20px;text-transform:uppercase;}
.submission-print-header p{margin:8px 0 0;color:#64748b;font-size:12px;}
.submission-print-meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px 18px;margin:18px 0;color:#475569;font-size:11px;}
.submission-print-table{width:100%;border-collapse:collapse;font-size:11px;}
.submission-print-table th,.submission-print-table td{padding:9px 10px;border:1px solid #cbd5e1;text-align:left;vertical-align:top;}
.submission-print-table th{background:#eff4fa;font-weight:700;}
.submission-print-toolbar{width:min(100% - 40px,1200px);margin:20px auto 0;display:flex;justify-content:flex-end;}
.submission-print-toolbar button{padding:9px 14px;border:0;border-radius:6px;background:#1d4ed8;color:#fff;font:inherit;cursor:pointer;}
@media print{body{background:#fff}.submission-print{width:100%;margin:0;padding:0}.submission-print-toolbar{display:none}.submission-print-table{font-size:9pt}}
@media(max-width:700px){.submission-print{overflow-x:auto;padding:18px}.submission-print-meta{grid-template-columns:1fr}.submission-print-table{min-width:680px}}
</style>
@endsection

@section('content')
<div class="submission-print-toolbar">
  <button id="submission-print-button" type="button">Cetak / Simpan PDF</button>
</div>
<main class="submission-print">
  <header class="submission-print-header">
    <h1>{{ $title }}</h1>
    <p>SATU DATA PROVINSI SULAWESI TENGAH</p>
  </header>
  <div class="submission-print-meta">
    <div><strong>Kode Data:</strong> {{ $code ?: '—' }}</div>
    <div><strong>Perangkat Daerah:</strong> {{ $organization }}</div>
    <div><strong>Periode:</strong> {{ $period }}</div>
    <div><strong>Dikirim:</strong> {{ $submittedAt }} oleh {{ $submitter }}</div>
    @if ($filename)
      <div><strong>Berkas:</strong> {{ $filename }}</div>
    @endif
    @foreach (['definition' => 'Definisi', 'producer' => 'Produsen Data', 'unit' => 'Satuan', 'proposal' => 'Usulan metadata'] as $key => $label)
      @if (!empty($metadata[$key]))
        <div><strong>{{ $label }}:</strong> {{ $metadata[$key] }}</div>
      @endif
    @endforeach
  </div>
  <table class="submission-print-table">
    <thead><tr>@foreach ($headers as $header)<th>{{ $header }}</th>@endforeach</tr></thead>
    <tbody>
      @forelse ($rows as $row)
        <tr>@foreach ($row as $value)<td>{{ $value }}</td>@endforeach</tr>
      @empty
        <tr><td colspan="{{ count($headers) }}">Belum ada data untuk ditampilkan.</td></tr>
      @endforelse
    </tbody>
  </table>
</main>
<script nonce="{{ $cspNonce }}">
document.getElementById('submission-print-button').addEventListener('click', () => window.print());
window.addEventListener('load', () => window.setTimeout(() => window.print(), 300));
</script>
@endsection

@extends('layouts.app')

@section('title', $title . ' — Satu Data Sulteng')

@section('styles')
@include('admin.partials.styles')
<style>
.report-center{width:min(100% - 48px,1280px);margin:28px auto;}
.report-center-heading{padding:20px 22px;border-radius:12px;background:#fff;}
.report-center-heading h1{margin:0;color:#202a39;font-size:17px;font-weight:700;text-transform:uppercase;}
.report-center-heading p{margin:5px 0 0;color:#8290a0;font-size:11px;}
.report-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-top:20px;}
.report-card{min-width:0;min-height:96px;padding:16px 14px;border-radius:18px;background:#fff;display:flex;align-items:center;gap:12px;}
.report-card-icon{width:34px;height:34px;flex:none;border-radius:9px;display:grid;place-items:center;}
.report-card-icon svg{width:19px;height:19px;}
.report-card-copy{min-width:0;flex:1;}
.report-card-copy h2{margin:0;color:#252d38;font-size:11px;font-weight:700;text-transform:uppercase;}
.report-card-copy p{margin:4px 0 0;color:#8993a0;font-size:10px;line-height:1.4;}
.report-card-actions{display:flex;flex:none;gap:6px;}
.report-action{min-height:30px;padding:0 9px;border:1px solid transparent;border-radius:7px;display:inline-flex;align-items:center;gap:4px;font:inherit;font-size:9px;font-weight:700;text-decoration:none;white-space:nowrap;}
.report-action svg{width:12px;height:12px;}
.report-action-primary{color:#fff;}
.report-action-secondary{background:#fff;}
.report-card--red .report-card-icon{background:#ffe8e8;color:#ef4444;}.report-card--red .report-action-primary{background:#df2028;}.report-card--red .report-action-secondary{border-color:#df2028;color:#df2028;}
.report-card--blue .report-card-icon{background:#e8efff;color:#4169e1;}.report-card--blue .report-action-primary{background:#4169e1;}.report-card--blue .report-action-secondary{border-color:#4169e1;color:#4169e1;}
.report-card--yellow .report-card-icon{background:#fff7dd;color:#e5ad00;}.report-card--yellow .report-action-primary{background:#f4bd00;}.report-card--yellow .report-action-secondary{border-color:#e5ad00;color:#c49300;}
.report-card--green .report-card-icon{background:#e6f8e9;color:#38b956;}.report-card--green .report-action-primary{background:#2fbd59;}.report-card--green .report-action-secondary{border-color:#2fbd59;color:#2fbd59;}
.report-card-actions--filter{align-items:center;flex-wrap:wrap;justify-content:flex-end;}
.report-year{min-height:30px;padding:0 8px;border:1px solid #cfd6e4;border-radius:7px;background:#fff;color:#252d38;font:inherit;font-size:10px;font-weight:700;}
button.report-action{cursor:pointer;}
.report-action:hover{filter:brightness(.95);}
.report-action:focus-visible{outline:3px solid #7db5ff;outline-offset:2px;}
@media(max-width:760px){.report-center{width:calc(100% - 24px);margin:18px auto;}.report-grid{grid-template-columns:1fr;gap:12px;}.report-card{min-height:88px;}}
@media(max-width:420px){.report-card{flex-wrap:wrap;}.report-card-copy{min-width:calc(100% - 52px);}.report-card-actions{margin-left:46px;}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('admin.partials.navigation', ['activePage' => $activePage])
  <div class="admin-main">
    @include('admin.partials.topbar', ['title' => $title])
    <main class="report-center" aria-label="Pusat laporan administrator">
      <div class="report-center-heading">
        <h1>Pusat Laporan</h1>
        <p>SATUDATA - Sulawesi Tengah</p>
      </div>
      <div class="report-grid">
        @foreach ($reports as $slug => $report)
          <article class="report-card report-card--{{ $report['theme'] }}">
            <div class="report-card-icon" aria-hidden="true">
              @if ($report['icon'] === 'users')
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm0 2c-4.42 0-8 2.24-8 5v1h16v-1c0-2.76-3.58-5-8-5Z"/></svg>
              @elseif ($report['icon'] === 'building')
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 21h18v-2H3v2Zm2-4h3V9H5v8Zm5 0h4V3h-4v14Zm6 0h5v-9h-5v9Z"/></svg>
              @elseif ($report['icon'] === 'chart')
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 19h18v2H3v-2Zm2-2V9h3v8H5Zm5 0V4h3v13h-3Zm5 0v-6h3v6h-3Z"/></svg>
              @elseif ($report['icon'] === 'map')
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6a2.5 2.5 0 0 1 0 5.5Z"/></svg>
              @elseif ($report['icon'] === 'trend')
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></svg>
              @else
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h3"/></svg>
              @endif
            </div>
            <div class="report-card-copy">
              <h2>{{ $report['title'] }}</h2>
              <p>{{ $report['description'] }}</p>
            </div>
            @if (isset($reportYears[$slug]))
              <form class="report-card-actions report-card-actions--filter" method="get" action="{{ route('admin.reports.export', [$slug, 'csv']) }}">
                <select class="report-year" name="tahun" aria-label="Tahun laporan {{ $report['title'] }}">
                  @foreach ($reportYears[$slug] as $year)
                    <option value="{{ $year }}">{{ $year }}</option>
                  @endforeach
                </select>
                <button class="report-action report-action-primary" type="submit" formaction="{{ route('admin.reports.export', [$slug, 'pdf']) }}" formtarget="_blank" aria-label="Cetak {{ $report['title'] }} sebagai PDF">PDF</button>
                <button class="report-action report-action-secondary" type="submit" aria-label="Unduh {{ $report['title'] }} sebagai CSV yang kompatibel dengan Excel">CSV</button>
              </form>
            @else
              <div class="report-card-actions">
              <a class="report-action report-action-primary" href="{{ route('admin.reports.export', [$slug, 'pdf']) }}" target="_blank" rel="noopener" aria-label="Cetak {{ $report['title'] }} sebagai PDF">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/></svg>
                PDF
              </a>
              <a class="report-action report-action-secondary" href="{{ route('admin.reports.export', [$slug, 'csv']) }}" aria-label="Unduh {{ $report['title'] }} sebagai CSV yang kompatibel dengan Excel">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/></svg>
                CSV
              </a>
            </div>
            @endif
          </article>
        @endforeach
      </div>
    </main>
  </div>
</div>
@endsection

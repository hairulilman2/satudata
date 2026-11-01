@extends('layouts.app')

@section('title', ($indicator['name'] ?? 'Dataset').' — Dataset Satu Data Sulteng')

@section('styles')
<style>
    .dataset-detail {
        --blue: #0758c9;
        --blue-dark: #0646a8;
        --blue-light: #a9caff;
        --text: #243247;
        --muted: #68778d;
        --line: #dce5f0;
        background: #f4f7fb;
        color: var(--text);
        min-height: 100vh;
        font-family: Inter, "Segoe UI", Arial, sans-serif;
        overflow-x: clip;
        position: relative;
    }
    .dataset-detail, .dataset-detail * { box-sizing: border-box; }
    body:has(.dataset-detail) { margin: 0; background: #f4f7fb !important; background-image: none !important; }
    body:has(.dataset-detail)::before,
    body:has(.dataset-detail)::after { content: none !important; display: none !important; }
    .dataset-detail a { text-decoration: none; }
    .sd-container { width: min(1180px, calc(100% - 32px)); margin-inline: auto; }
    /* Gaya dasar navbar (komponen components.landing.navigation hanya berisi override,
       gaya dasarnya sebelumnya ada di CSS halaman lain sehingga logo membesar di halaman ini) */
    .wrap { max-width: 1240px; margin: 0 auto; padding: 0 24px; }
    .site-header { position: sticky; top: 0; z-index: 50; background: #fff; border-bottom: 1px solid #e5e7eb; box-shadow: 0 1px 2px rgba(0,0,0,.02); }
    .site-header .wrap { display: flex; align-items: center; justify-content: space-between; gap: 20px; height: 68px; }
    .site-header img { max-width: 100%; display: block; }
    .brand { display: flex; align-items: center; gap: 12px; flex-shrink: 0; }
    .brand .logo-mark-wrap { width: 40px; height: 40px; flex-shrink: 0; }
    .brand .logo-mark-wrap img { width: 100%; height: 100%; object-fit: contain; border-radius: 8px; }
    .brand .brand-text { line-height: 1.15; }
    .brand .brand-text b { display: block; font-size: 14px; color: #2563eb; font-weight: 800; margin: 0; }
    .brand .brand-text span { display: block; font-size: 10px; color: #64748b; letter-spacing: .02em; font-weight: 500; }
    .main-nav { display: flex; align-items: center; gap: 4px; flex: 0 0 auto; }
    .main-nav a { display: flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px; font-size: 13.5px; font-weight: 600; color: #475569; transition: all .2s cubic-bezier(.4,0,.2,1); white-space: nowrap; }
    .main-nav a:hover { background: #eff6ff; color: #2563eb; }
    .main-nav a.active { background: #2563eb; color: #fff; box-shadow: 0 2px 8px rgba(37,99,235,.3); }
    .main-nav a.active:hover { background: #1d4ed8; }
    .main-nav svg { width: 15px; height: 15px; flex-shrink: 0; }
    .header-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
    .header-actions form { margin: 0; }
    .sd-hero {
        position: relative; display: flex; align-items: center; min-height: 168px;
        margin-top: 12px; overflow: hidden; border: 1px solid #cfe0fb;
        border-radius: 10px; background: linear-gradient(110deg, #eaf2ff, #d6e7ff);
    }
    .sd-hero-copy { position: relative; z-index: 2; width: 60%; padding: 24px 28px; }
    .sd-hero h1 { margin: 0 0 8px; color: #08377e; font-size: 25px; font-weight: 800; }
    .sd-hero p { max-width: 470px; margin: 0; color: #344054; font-size: 13px; line-height: 1.55; }
    .sd-hero-photo {
        position: absolute; inset: 0 0 0 auto; width: 48%; overflow: hidden;
        clip-path: polygon(17% 0, 100% 0, 100% 100%, 0 100%);
    }
    .sd-hero-photo img { display: block; width: 100%; height: 100%; object-fit: cover; }
    .sd-titlebar {
        display: flex; align-items: center; justify-content: space-between; gap: 12px;
        margin-top: 8px; padding: 12px 16px; background: var(--blue-light); color: #0b3b8b;
    }
    .sd-titlebar h2 { margin: 0; font-size: 15px; font-weight: 800; }
    .sd-breadcrumb { display: flex; flex-wrap: wrap; gap: 6px; color: #24549c; font-size: 12px; }
    .sd-breadcrumb span:last-child { color: #344054; }
    .sd-back-link {
        position: absolute; top: 94px; left: max(16px, calc((100% - 1180px) / 2));
        z-index: 20; display: inline-flex; align-items: center; gap: 7px;
        color: var(--blue); font-size: 12px; font-weight: 700;
        transition: color .2s ease;
    }
    .sd-back-link:hover { color: var(--blue-dark); }
    .sd-back-link:focus-visible { outline: 3px solid #a9caff; outline-offset: 3px; }
    .sd-back-link svg { width: 21px; height: 21px; }
    .sd-main { padding: 10px 0 26px; }
    .sd-summary {
        display: flex; align-items: center; justify-content: space-between; gap: 12px;
        padding: 10px 14px; border: 1px solid var(--line); border-radius: 7px 7px 0 0; background: #fff;
    }
    .sd-owner { display: flex; align-items: center; gap: 9px; font-size: 13px; font-weight: 750; }
    .sd-owner img { width: 28px; height: 28px; object-fit: contain; }
    .sd-actions { display: flex; align-items: center; flex-wrap: wrap; gap: 7px; }
    .sd-badge { display: inline-flex; align-items: center; gap: 6px; padding: 7px 9px; border: 1px solid var(--line); border-radius: 5px; background: #fff; color: #344054; font-size: 11px; font-weight: 650; }
    .sd-category { padding: 8px 14px; border: 1px solid var(--line); border-top: 0; background: #fff; }
    .sd-category span { display: inline-flex; padding: 5px 8px; border: 1px solid #d9e0e9; border-radius: 4px; color: #344054; font-size: 11px; }
    .sd-card { overflow: hidden; border: 1px solid var(--line); border-top: 0; border-radius: 0 0 7px 7px; background: #fff; }
    .sd-tabs { display: flex; gap: 8px; padding: 0 12px; border-bottom: 1px solid var(--line); background: #fbfcfe; }
    .sd-tab { display: inline-flex; align-items: center; gap: 6px; padding: 11px 8px; border: 0; border-bottom: 2px solid transparent; background: transparent; color: #59677c; font-size: 11px; font-weight: 700; cursor: pointer; }
    .sd-tab[aria-selected="true"] { border-bottom-color: var(--blue); color: var(--blue); }
    .sd-panel { padding: 14px; }
    .sd-panel[hidden] { display: none !important; }
    .sd-panel h3 { margin: 0 0 9px; font-size: 13px; }
    .sd-description { margin: 0 0 12px; color: var(--muted); font-size: 11px; line-height: 1.55; }
    .sd-panel-heading { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 10px; }
    .sd-search { width: min(260px, 100%); padding: 8px 10px; border: 1px solid #d8e0ea; border-radius: 5px; font: inherit; font-size: 11px; }
    .sd-table-wrap { overflow: auto; border: 1px solid var(--line); border-radius: 5px; }
    .sd-table { width: 100%; min-width: 520px; border-collapse: collapse; font-size: 11px; }
    .sd-table th, .sd-table td { padding: 9px 10px; border-bottom: 1px solid #edf1f6; text-align: left; vertical-align: top; }
    .sd-table th { background: #f0f5ff; color: #344054; font-size: 10px; font-weight: 800; }
    .sd-table tr:last-child td { border-bottom: 0; }
    .sd-table tbody tr:hover { background: #f8fbff; }
    .sd-row-number { width: 42px; color: #8492a6; }
    .sd-empty { padding: 24px !important; text-align: center !important; color: var(--muted); }
    .sd-table-controls { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 9px; color: var(--muted); font-size: 11px; }
    .sd-downloads { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
    .sd-downloads a { display: inline-flex; align-items: center; gap: 6px; padding: 8px 10px; border-radius: 5px; background: var(--blue); color: #fff; font-size: 11px; font-weight: 700; }
    .sd-chart-layout { display: grid; grid-template-columns: minmax(0, 1fr) 220px; align-items: start; gap: 12px; }
    .sd-chart-box, .sd-filters { min-width: 0; border: 1px solid var(--line); border-radius: 6px; background: #fff; }
    .sd-chart-box { padding: 12px; }
    .sd-chart-box h3, .sd-filters h3 { margin: 0 0 10px; font-size: 12px; font-weight: 800; }
    .sd-chart { width: 100%; height: 270px; }
    .sd-chart svg { display: block; width: 100%; height: 100%; }
    .sd-filters { align-self: start; padding: 12px; }
    .sd-filter-field { display: grid; gap: 5px; margin-top: 10px; }
    .sd-filter-field label { color: #59677c; font-size: 10px; font-weight: 700; }
    .sd-filter-field select { width: 100%; min-width: 0; padding: 8px; border: 1px solid #d8e0ea; border-radius: 5px; background: #fff; color: #344054; font: inherit; font-size: 11px; }
    .sd-chart-types { display: grid; grid-template-columns: repeat(3, 1fr); gap: 5px; margin-top: 12px; }
    .sd-chart-type { padding: 8px 4px; border: 1px solid #d7e1ed; border-radius: 5px; background: #fff; color: #44546a; font-size: 10px; font-weight: 700; cursor: pointer; }
    .sd-chart-type[aria-pressed="true"] { border-color: var(--blue); background: #edf4ff; color: var(--blue); }
    .sd-legend { display: flex; flex-wrap: wrap; gap: 8px 12px; margin: 10px 0 0; padding: 0; list-style: none; }
    .sd-legend li { display: flex; align-items: center; gap: 5px; color: #56657a; font-size: 10px; }
    .sd-legend i { width: 8px; height: 8px; flex: 0 0 8px; border-radius: 50%; }
    .sd-dictionary { margin-top: 16px; }
    .sd-dictionary h3 { margin-bottom: 9px; }
    .sd-metadata { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px; margin: 0; }
    .sd-meta-item { padding: 11px; border: 1px solid var(--line); border-radius: 5px; }
    .sd-meta-item dt { margin-bottom: 5px; color: var(--muted); font-size: 10px; font-weight: 700; text-transform: uppercase; }
    .sd-meta-item dd { margin: 0; font-size: 11px; line-height: 1.5; overflow-wrap: anywhere; }
    .sd-footer { padding: 22px 0 12px; background: #0847a8; color: #eaf2ff; }
    .sd-footer-grid { display: grid; grid-template-columns: 1.3fr 1fr 1fr 1fr; gap: 20px; }
    .sd-footer-brand { display: flex; align-items: center; gap: 8px; }
    .sd-footer-brand img { width: 34px; height: 34px; object-fit: contain; }
    .sd-footer-brand strong { display: block; font-size: 11px; }
    .sd-footer-brand span { display: block; margin-top: 3px; font-size: 9px; }
    .sd-footer-description { max-width: 260px; margin: 9px 0 0; color: #d9e7ff; font-size: 10px; line-height: 1.6; }
    .sd-footer-column h2 { margin: 0 0 9px; font-size: 11px; }
    .sd-footer-column p, .sd-footer-column a { display: block; margin: 5px 0; color: #d9e7ff; font-size: 10px; line-height: 1.5; overflow-wrap: anywhere; }
    .sd-footer-bottom { display: flex; justify-content: space-between; gap: 12px; margin-top: 18px; padding-top: 11px; border-top: 1px solid #ffffff3b; color: #d9e7ff; font-size: 9px; }
    body.dark .dataset-detail { background: #0b1220; color: #e7ecf5; }
    body.dark .sd-summary, body.dark .sd-category, body.dark .sd-card, body.dark .sd-chart-box, body.dark .sd-filters, body.dark .sd-meta-item { background: #111c2c; border-color: #26354b; color: #e7ecf5; }
    body.dark .sd-tabs { background: #0f1929; border-color: #26354b; }
    body.dark .sd-tab { color: #aab6cc; }
    body.dark .sd-tab[aria-selected="true"] { color: #9bc8ff; }
    body.dark .sd-table th { background: #19263a; color: #d8e2f0; }
    body.dark .sd-table td, body.dark .sd-table th { border-color: #26354b; }
    body.dark .sd-search, body.dark .sd-filter-field select, body.dark .sd-chart-type, body.dark .sd-badge { background: #111c2c; border-color: #35445a; color: #e7ecf5; }
    body.dark .sd-chart-type[aria-pressed="true"] { background: #17345a; color: #9bc8ff; }
    @media (max-width: 760px) {
        .sd-container { width: calc(100% - 24px); }
        .sd-hero { min-height: 150px; }
        .sd-hero-copy { width: 70%; padding: 18px; }
        .sd-hero h1 { font-size: 22px; }
        .sd-hero p { font-size: 11px; }
        .sd-hero-photo { width: 44%; }
        .sd-titlebar { align-items: flex-start; flex-direction: column; }
        .sd-chart-layout { grid-template-columns: minmax(0, 1fr); }
        .sd-filters { order: -1; }
        .sd-filter-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .sd-footer-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 460px) {
        .sd-container { width: calc(100% - 18px); }
        .sd-hero { min-height: 138px; }
        .sd-hero-copy { width: 76%; padding: 13px; }
        .sd-hero h1 { font-size: 19px; }
        .sd-hero p { font-size: 10px; }
        .sd-hero-photo { width: 40%; }
        .sd-summary { align-items: flex-start; flex-direction: column; }
        .sd-tabs { gap: 3px; padding-inline: 6px; }
        .sd-tab { padding: 10px 5px; font-size: 10px; }
        .sd-panel { padding: 9px; }
        .sd-chart { height: 230px; }
        .sd-metadata { grid-template-columns: 1fr; }
        .sd-footer-grid { gap: 14px; }
        .sd-footer-bottom { flex-direction: column; }
    }
</style>
@endsection

@section('content')
<div class="dataset-detail">
    @include('components.landing.navigation')

    <div class="sd-container">
        <section class="sd-hero" aria-labelledby="sd-hero-title">
            <div class="sd-hero-copy">
                <h1 id="sd-hero-title">Dataset</h1>
                <p>Akses data pemerintah menjadi lebih mudah. Cari informasi spesifik, filter berdasarkan topik yang relevan, dan unduh dataset terverifikasi.</p>
            </div>
            <div class="sd-hero-photo">
                <img src="{{ asset('image/kantor gubernur.jpeg') }}" alt="Kantor Gubernur Sulawesi Tengah">
            </div>
        </section>
    </div>

    <div class="sd-container">
        <a class="sd-back-link" href="{{ route('dataset') }}" title="Kembali ke Daftar Dataset">
            Kembali ke Daftar Dataset
        </a>
    </div>

    <div class="sd-titlebar sd-container">
        <h2>{{ $indicator['name'] }}</h2>
        <nav class="sd-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('dashboard') }}">Home</a><span>/</span>
            <a href="{{ route('dataset') }}">Dataset</a><span>/</span><span>Detail</span>
        </nav>
    </div>

    <main class="sd-main sd-container">
        <section aria-label="Informasi dataset">
            <div class="sd-summary">
                <div class="sd-owner">
                    <img src="{{ asset('image/logo-sulteng.png') }}" alt="">
                    <span>{{ $indicator['organization'] }}</span>
                </div>
                <div class="sd-actions">
                    <span class="sd-badge" title="Jumlah baris data">☷ {{ count($indicator['table_rows'] ?? []) }}</span>
                    <span class="sd-badge">▣ {{ $indicator['period'] }}</span>
                </div>
            </div>
            <div class="sd-category"><span>{{ $indicator['category'] ?: 'Bidang '.$indicator['name'] }}</span></div>
        </section>

        <section class="sd-card" aria-label="Konten dataset">
            <div class="sd-tabs" role="tablist" aria-label="Bagian dataset">
                <button class="sd-tab" type="button" role="tab" id="sd-tab-table" aria-controls="sd-panel-table" aria-selected="false">▦ Tabel</button>
                <button class="sd-tab" type="button" role="tab" id="sd-tab-chart" aria-controls="sd-panel-chart" aria-selected="true">▥ Grafik</button>
                <button class="sd-tab" type="button" role="tab" id="sd-tab-metadata" aria-controls="sd-panel-metadata" aria-selected="false">ⓘ Metadata</button>
            </div>

            <section class="sd-panel" role="tabpanel" id="sd-panel-table" aria-labelledby="sd-tab-table" hidden>
                <div class="sd-panel-heading">
                    <h3>Data {{ $indicator['name'] }}</h3>
                    <input class="sd-search" type="search" id="sd-table-search" placeholder="Cari di dalam tabel..." aria-label="Cari data tabel">
                </div>
                <div class="sd-table-controls">
                    <label for="sd-page-size">Tampilkan
                        <select id="sd-page-size" style="padding:4px;border:1px solid #d8e0ea;border-radius:4px">
                            <option value="5">5</option><option value="10">10</option><option value="25">25</option><option value="all">Semua</option>
                        </select> data
                    </label>
                    <span id="sd-table-count">{{ count($indicator['table_rows'] ?? []) }} baris data</span>
                </div>
                <div class="sd-table-wrap">
                    <table class="sd-table">
                        <thead><tr><th class="sd-row-number">No.</th>@foreach ($indicator['table_columns'] as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
                        <tbody id="sd-table-body">
                        @forelse ($indicator['table_rows'] as $rowIndex => $row)
                            <tr data-sd-row>
                                <td class="sd-row-number">{{ $rowIndex + 1 }}</td>
                                @foreach ($indicator['table_columns'] as $columnIndex => $column)
                                    <td>{{ is_scalar($row[$columnIndex] ?? null) ? ($row[$columnIndex] ?? '—') : '—' }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td class="sd-empty" colspan="{{ count($indicator['table_columns']) + 1 }}">Belum ada baris data pada dataset ini.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="sd-table-controls" style="margin-top:9px;margin-bottom:0">
                    <span id="sd-pagination-info">Menampilkan data</span>
                    <span>Data terbaru yang dipublikasikan</span>
                </div>
                @if (($indicator['access_level'] ?? '') === 'public')
                    <div class="sd-downloads">
                        <a href="{{ route('api.datasets.download', $indicator['id']) }}">↓ Unduh CSV</a>
                        <a href="{{ route('api.datasets.show', $indicator['id']) }}" target="_blank" rel="noopener">REST API (JSON)</a>
                    </div>
                @endif
            </section>

            <section class="sd-panel" role="tabpanel" id="sd-panel-chart" aria-labelledby="sd-tab-chart">
                <h3>Deskripsi Dataset</h3>
                <p class="sd-description">{{ $indicator['description'] ?: 'Dataset ini berisi informasi '.$indicator['name'].' untuk periode '.$indicator['period'].'.' }}</p>

                <div class="sd-chart-layout">
                    <div class="sd-chart-box">
                        <h3>Tampilan Grafik</h3>
                        <div class="sd-chart">
                            <svg id="sd-chart" viewBox="0 0 900 300" role="img" aria-label="Grafik {{ $indicator['name'] }}" preserveAspectRatio="xMidYMid meet"></svg>
                        </div>
                        <ul class="sd-legend" id="sd-chart-legend" aria-label="Keterangan grafik"></ul>
                    </div>

                    <aside class="sd-filters" aria-label="Filter grafik">
                        <h3>Filter</h3>
                        <div class="sd-filter-row">
                            <div class="sd-filter-field">
                                <label for="sd-label-column">Label</label>
                                <select id="sd-label-column">
                                    <option value="region">Wilayah / Label</option>
                                    @foreach ($indicator['table_columns'] as $columnIndex => $column)
                                        <option value="{{ $columnIndex }}">{{ $column }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sd-filter-field">
                                <label for="sd-value-column">Nilai</label>
                                <select id="sd-value-column">
                                    @php $hasNumericColumn = false; @endphp
                                    @foreach (($indicator['dictionary'] ?? []) as $columnIndex => $entry)
                                        @if (($entry['type'] ?? '') === 'numeric')
                                            @php $hasNumericColumn = true; @endphp
                                            <option value="{{ $columnIndex }}">{{ $entry['column'] }}</option>
                                        @endif
                                    @endforeach
                                    @if (!$hasNumericColumn)
                                        @foreach ($indicator['table_columns'] as $columnIndex => $column)
                                            <option value="{{ $columnIndex }}">{{ $column }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>
                        <div class="sd-chart-types" role="group" aria-label="Pilih jenis grafik">
                            <button type="button" class="sd-chart-type" data-sd-chart="bar" aria-pressed="true">Batang</button>
                            <button type="button" class="sd-chart-type" data-sd-chart="line" aria-pressed="false">Garis</button>
                            <button type="button" class="sd-chart-type" data-sd-chart="donut" aria-pressed="false">Donat</button>
                        </div>
                    </aside>
                </div>

                <div class="sd-dictionary">
                    <h3>Data Dictionary (Kamus Data)</h3>
                    <div class="sd-table-wrap">
                        <table class="sd-table">
                            <thead><tr><th>Kolom</th><th>Tipe</th><th>Keterangan</th></tr></thead>
                            <tbody>
                            @forelse (($indicator['dictionary'] ?? []) as $entry)
                                <tr>
                                    <td>{{ $entry['column'] ?? '—' }}</td>
                                    <td>{{ ($entry['type'] ?? '') === 'numeric' ? 'numeric' : 'text' }}</td>
                                    <td>{{ ($entry['type'] ?? '') === 'numeric' ? 'Nilai data '.($entry['column'] ?? '') : 'Label atau keterangan '.($entry['column'] ?? '') }}</td>
                                </tr>
                            @empty
                                <tr><td class="sd-empty" colspan="3">Kamus data belum tersedia.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="sd-panel" role="tabpanel" id="sd-panel-metadata" aria-labelledby="sd-tab-metadata" hidden>
                <h3>Metadata Dataset</h3>
                <dl class="sd-metadata">
                    <div class="sd-meta-item"><dt>Nama Dataset</dt><dd>{{ $indicator['name'] }}</dd></div>
                    <div class="sd-meta-item"><dt>Organisasi</dt><dd>{{ $indicator['organization'] }}</dd></div>
                    <div class="sd-meta-item"><dt>Periode Data</dt><dd>{{ $indicator['period'] }}</dd></div>
                    <div class="sd-meta-item"><dt>Tahun</dt><dd>{{ $indicator['year'] }}</dd></div>
                    @foreach (($indicator['metadata'] ?? []) as $key => $value)
                        @if (is_scalar($value) && trim((string) $value) !== '')
                            <div class="sd-meta-item">
                                <dt>{{ ucwords(str_replace(['_', '-'], ' ', $key)) }}</dt>
                                <dd>{{ $value }}</dd>
                            </div>
                        @endif
                    @endforeach
                </dl>
                @if (($indicator['access_level'] ?? '') === 'public')
                    <div class="sd-downloads">
                        <a href="{{ route('api.datasets.download', $indicator['id']) }}">↓ Unduh CSV</a>
                        <a href="{{ route('api.datasets.show', $indicator['id']) }}" target="_blank" rel="noopener">REST API (JSON)</a>
                    </div>
                @endif
            </section>
        </section>
    </main>

    <footer class="sd-footer">
        <div class="sd-container">
            <div class="sd-footer-grid">
                <div>
                    <div class="sd-footer-brand">
                        <img src="{{ asset('image/logo-sulteng.png') }}" alt="">
                        <div><strong>SATU DATA</strong><span>PROVINSI SULAWESI TENGAH</span></div>
                    </div>
                    <p class="sd-footer-description">Mewujudkan data yang akurat, mutakhir, terpadu, dapat dipertanggungjawabkan, serta mudah diakses.</p>
                </div>
                <div class="sd-footer-column">
                    <h2>Kontak Kami</h2>
                    <p>Jl. R.A. Kartini No. 106 94117</p>
                    <a href="mailto:dinsa@diskominfo.sultengprov.go.id">dinsa@diskominfo.sultengprov.go.id</a>
                </div>
                <div class="sd-footer-column">
                    <h2>Link Cepat</h2>
                    <a href="{{ route('dataset') }}">Dataset</a>
                    <a href="{{ route('organisasi') }}">Organisasi</a>
                    <a href="{{ route('dashboard') }}">Portal Satu Data</a>
                </div>
                <div class="sd-footer-column">
                    <h2>Informasi</h2>
                    <a href="#">Kebijakan Privasi</a>
                    <a href="#">Syarat dan Ketentuan</a>
                    <a href="https://www.kominfo.sultengprov.go.id" target="_blank" rel="noopener">Diskominfo Sulteng</a>
                </div>
            </div>
            <div class="sd-footer-bottom">
                <span>PEMERINTAH PROVINSI SULAWESI TENGAH · DINAS KOMUNIKASI, INFORMATIKA, PERSANDIAN DAN STATISTIK</span>
                <span>© 2026 Satu Data Sulawesi Tengah</span>
            </div>
        </div>
    </footer>
</div>
@endsection

@section('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(() => {
    const root = document.querySelector('.dataset-detail');
    if (!root) return;

    const backLink = root.querySelector('.sd-back-link');
    backLink?.addEventListener('click', event => {
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        window.showPageLoader();
        window.setTimeout(() => window.location.assign(backLink.href), 180);
    });

    const tabs = [...root.querySelectorAll('.sd-tab')];
    const panels = [...root.querySelectorAll('.sd-panel')];
    tabs.forEach(tab => tab.addEventListener('click', () => {
        tabs.forEach(item => item.setAttribute('aria-selected', String(item === tab)));
        panels.forEach(panel => { panel.hidden = panel.id !== tab.getAttribute('aria-controls'); });
        if (tab.id === 'sd-tab-chart') drawChart();
    }));

    // Search and simple pagination for the table.
    const search = root.querySelector('#sd-table-search');
    const pageSize = root.querySelector('#sd-page-size');
    const tableRows = [...root.querySelectorAll('[data-sd-row]')];
    const countLabel = root.querySelector('#sd-table-count');
    const paginationInfo = root.querySelector('#sd-pagination-info');

    function updateTable() {
        const query = (search?.value || '').trim().toLocaleLowerCase('id-ID');
        const matching = tableRows.filter(row => row.textContent.toLocaleLowerCase('id-ID').includes(query));
        const size = pageSize?.value === 'all' ? matching.length : Number(pageSize?.value || 5);
        tableRows.forEach(row => { row.hidden = true; });
        matching.slice(0, size).forEach(row => { row.hidden = false; });
        if (countLabel) countLabel.textContent = `${matching.length} baris cocok`;
        if (paginationInfo) paginationInfo.textContent = matching.length
            ? `Menampilkan 1–${Math.min(size, matching.length)} dari ${matching.length} baris`
            : 'Tidak ada data yang cocok';
    }
    search?.addEventListener('input', updateTable);
    pageSize?.addEventListener('change', updateTable);
    updateTable();

    const columns = @json($indicator['table_columns'] ?? []);
    const rows = @json($indicator['table_rows'] ?? []);
    const fallbackPoints = @json($indicator['chart_points'] ?? []);
    const savedVisualization = @json($indicator['visualization'] ?? []);
    const colors = ['#1769d2', '#f59e0b', '#10a37f', '#e34b6f', '#8158c9', '#19a7ce', '#8b9b1e', '#e47728'];
    let chartType = @json($indicator['chart_type'] ?? 'bar');
    if (!['bar', 'line', 'donut'].includes(chartType)) chartType = 'bar';

    const labelSelect = root.querySelector('#sd-label-column');
    const valueSelect = root.querySelector('#sd-value-column');
    const svg = root.querySelector('#sd-chart');
    const legend = root.querySelector('#sd-chart-legend');
    const namespace = 'http://www.w3.org/2000/svg';

    function svgNode(name, attributes = {}) {
        const element = document.createElementNS(namespace, name);
        Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, value));
        return element;
    }

    function numberValue(value) {
        if (typeof value !== 'string' && typeof value !== 'number') return null;
        let raw = String(value).trim().replace(/\s/g, '');
        if (!raw) return null;
        const comma = raw.lastIndexOf(',');
        const period = raw.lastIndexOf('.');
        if (comma !== -1 && period !== -1) {
            raw = comma > period ? raw.replace(/\./g, '').replace(',', '.') : raw.replace(/,/g, '');
        } else if (comma !== -1) {
            raw = raw.replace(',', '.');
        } else if (/^-?\d{1,3}(?:\.\d{3})+$/.test(raw)) {
            raw = raw.replace(/\./g, '');
        }
        const number = Number(raw);
        return Number.isFinite(number) ? number : null;
    }

    function chartPoints() {
        const valueIndex = Number(valueSelect?.value);
        if (!Number.isInteger(valueIndex)) {
            return (fallbackPoints || []).map(point => ({
                label: String(point.label ?? 'Data'),
                value: numberValue(point.value)
            })).filter(point => point.value !== null);
        }
        const labelIndex = labelSelect?.value ?? 'region';
        const regionColumn = columns.findIndex(column => ['wilayah', 'daerah', 'kabupaten', 'kota', 'nama'].includes(String(column).trim().toLocaleLowerCase('id-ID')));
        return rows.flatMap((row, index) => {
            const value = numberValue(row[valueIndex]);
            if (value === null) return [];
            const label = labelIndex === 'region'
                ? ((regionColumn >= 0 ? row[regionColumn] : fallbackPoints[index]?.label) || `Baris ${index + 1}`)
                : (row[Number(labelIndex)] ?? `Baris ${index + 1}`);
            return [{ label: String(label), value }];
        });
    }

    function addLegend(point, index, color) {
        const item = document.createElement('li');
        const swatch = document.createElement('i');
        swatch.style.backgroundColor = color || colors[index % colors.length];
        const label = document.createElement('span');
        label.textContent = `${point.label}: ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(point.value)}`;
        item.append(swatch, label);
        legend.append(item);
    }

    function drawChart() {
        if (!svg || !legend) return;
        root.querySelectorAll('[data-sd-chart]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.sdChart === chartType));
        });
        svg.replaceChildren();
        legend.replaceChildren();
        const points = chartPoints();

        if (!points.length) {
            const empty = svgNode('text', { x: 450, y: 150, 'text-anchor': 'middle', fill: '#68778d', 'font-size': 15 });
            empty.textContent = 'Tidak ada nilai numerik untuk divisualisasikan.';
            svg.append(empty);
            return;
        }

        // Donut chart
        if (chartType === 'donut') {
            const positivePoints = points.filter(point => point.value > 0);
            const total = positivePoints.reduce((sum, point) => sum + point.value, 0);
            if (total <= 0) {
                const empty = svgNode('text', { x: 450, y: 150, 'text-anchor': 'middle', fill: '#68778d', 'font-size': 15 });
                empty.textContent = 'Grafik donat memerlukan nilai positif.';
                svg.append(empty);
                return;
            }
            const cx = 450, cy = 140, radius = 94, innerRadius = 53;
            let angle = -Math.PI / 2;
            positivePoints.forEach((point, index) => {
                const end = angle + (point.value / total) * Math.PI * 2;
                const x1 = cx + radius * Math.cos(angle), y1 = cy + radius * Math.sin(angle);
                const x2 = cx + radius * Math.cos(end), y2 = cy + radius * Math.sin(end);
                const ix2 = cx + innerRadius * Math.cos(end), iy2 = cy + innerRadius * Math.sin(end);
                const ix1 = cx + innerRadius * Math.cos(angle), iy1 = cy + innerRadius * Math.sin(angle);
                const large = end - angle > Math.PI ? 1 : 0;
                const path = svgNode('path', {
                    d: `M ${x1} ${y1} A ${radius} ${radius} 0 ${large} 1 ${x2} ${y2} L ${ix2} ${iy2} A ${innerRadius} ${innerRadius} 0 ${large} 0 ${ix1} ${iy1} Z`,
                    fill: colors[index % colors.length], stroke: '#fff', 'stroke-width': 2
                });
                const title = svgNode('title');
                title.textContent = `${point.label}: ${point.value}`;
                path.append(title);
                svg.append(path);
                addLegend(point, index, colors[index % colors.length]);
                angle = end;
            });
            const totalText = svgNode('text', { x: cx, y: cy - 2, 'text-anchor': 'middle', fill: '#172b4d', 'font-size': 18, 'font-weight': 700 });
            totalText.textContent = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 }).format(total);
            svg.append(totalText);
            const totalLabel = svgNode('text', { x: cx, y: cy + 17, 'text-anchor': 'middle', fill: '#68778d', 'font-size': 11 });
            totalLabel.textContent = 'Total';
            svg.append(totalLabel);
            return;
        }

        // Bar and line charts
        const width = 900, height = 300, left = 58, right = 18, top = 18, bottom = 48;
        const max = Math.max(1, ...points.map(point => point.value));
        const min = Math.min(0, ...points.map(point => point.value));
        const range = Math.max(1, max - min);
        for (let tick = 0; tick <= 4; tick++) {
            const value = max - range * tick / 4;
            const y = top + (height - top - bottom) * tick / 4;
            svg.append(svgNode('line', { x1: left, y1: y, x2: width - right, y2: y, stroke: '#e5ebf2' }));
            const tickLabel = svgNode('text', { x: left - 8, y: y + 4, 'text-anchor': 'end', fill: '#68778d', 'font-size': 10 });
            tickLabel.textContent = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(value);
            svg.append(tickLabel);
        }
        const plotWidth = width - left - right;
        const plotHeight = height - top - bottom;
        const step = plotWidth / points.length;
        const zeroY = top + (max / range) * plotHeight;
        const coordinates = points.map((point, index) => ({
            x: left + step * (index + 0.5),
            y: top + ((max - point.value) / range) * plotHeight,
            point, index
        }));
        if (chartType === 'line' && coordinates.length > 1) {
            svg.append(svgNode('polyline', {
                points: coordinates.map(({ x, y }) => `${x},${y}`).join(' '),
                fill: 'none', stroke: colors[0], 'stroke-width': 3,
                'stroke-linecap': 'round', 'stroke-linejoin': 'round'
            }));
        }
        coordinates.forEach(({ x, y, point, index }) => {
            if (chartType === 'bar') {
                const rectY = Math.min(y, zeroY);
                const rectHeight = Math.max(1, Math.abs(zeroY - y));
                svg.append(svgNode('rect', {
                    x: x - Math.min(step * 0.3, 24), y: rectY,
                    width: Math.min(step * 0.6, 48), height: rectHeight,
                    rx: 3, fill: colors[0]
                }));
            } else {
                svg.append(svgNode('circle', { cx: x, cy: y, r: 4, fill: colors[0] }));
            }
            const xLabel = svgNode('text', { x, y: height - 20, 'text-anchor': 'middle', fill: '#68778d', 'font-size': 10 });
            xLabel.textContent = point.label.length > 13 ? `${point.label.slice(0, 12)}…` : point.label;
            const title = svgNode('title');
            title.textContent = `${point.label}: ${point.value}`;
            xLabel.append(title);
            svg.append(xLabel);
            addLegend(point, index, colors[0]);
        });
    }

    root.querySelectorAll('[data-sd-chart]').forEach(button => button.addEventListener('click', () => {
        chartType = button.dataset.sdChart;
        drawChart();
    }));
    labelSelect?.addEventListener('change', drawChart);
    valueSelect?.addEventListener('change', drawChart);

    if (savedVisualization && savedVisualization.value_column !== undefined &&
        valueSelect?.querySelector(`option[value="${savedVisualization.value_column}"]`)) {
        valueSelect.value = String(savedVisualization.value_column);
    } else if (fallbackPoints.length && valueSelect?.querySelector(`option[value="${fallbackPoints[0].valueColumn ?? 1}"]`)) {
        valueSelect.value = String(fallbackPoints[0].valueColumn ?? 1);
    }
    if (savedVisualization && savedVisualization.label_column !== undefined &&
        labelSelect?.querySelector(`option[value="${savedVisualization.label_column}"]`)) {
        labelSelect.value = String(savedVisualization.label_column);
    }
    drawChart();
})();
</script>
@vite('resources/js/app.js')
@endsection
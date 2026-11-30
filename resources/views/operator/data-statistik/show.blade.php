@extends('layouts.app')

@section('title', 'Isi Data Statistik — Satu Data Sulteng')

@section('styles')
@include('admin.partials.styles')
<style>
.entry-page{width:min(100% - 48px,1120px);margin:28px auto;}
.entry-heading{padding:8px 0 18px;}
.entry-heading h1{margin:0;color:#1f2937;font-size:19px;}
.entry-heading p{margin:6px 0 0;color:#718096;font-size:12px;}
.entry-heading a{color:#2864e8;font-size:13px;font-weight:600;text-decoration:none;}
.entry-heading a:hover{text-decoration:underline;}
.entry-content{display:grid;gap:18px;padding:0;}
.entry-summary{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;padding:15px;border:1px solid #e3eaf2;border-radius:8px;background:#f8fafc;}
.entry-summary span,.entry-summary strong{display:block;}
.entry-summary span{margin-bottom:5px;color:#718096;font-size:10px;}
.entry-summary strong{color:#344256;font-size:12px;}
.entry-status{display:inline-block;padding:5px 10px;border-radius:999px;background:#fff4d6;color:#966800;font-size:10px;font-weight:700;}
.entry-section{display:grid;gap:12px;padding:16px;border:1px solid #e3eaf2;border-radius:8px;background:#fff;}
.entry-section h2{margin:0;color:#344256;font-size:13px;}
.entry-mode-switch{display:flex;flex-wrap:wrap;gap:4px;}
.entry-mode-switch label{position:relative;display:flex;align-items:center;padding:6px 10px;border:1px solid #e3eaf2;border-radius:6px;background:#fff;color:#657184;font-size:11px;cursor:pointer;}
.entry-mode-switch input{position:absolute;width:1px;height:1px;opacity:0;}
.entry-mode-switch label:has(input:checked){border-color:transparent;background:#e8f0ff;color:#2864e8;}
.entry-mode-switch label:focus-within{outline:2px solid #8fb0ff;outline-offset:2px;}
.entry-grid-wrap{overflow-x:auto;border:1px solid #e3eaf2;border-radius:7px;}
.entry-grid{width:100%;border-collapse:collapse;}
.entry-grid th{padding:10px 12px;background:#eff4fa;color:#536072;font-size:11px;text-align:left;}
.entry-grid td{padding:8px 12px;border-top:1px solid #e3eaf2;color:#526075;font-size:12px;}
.entry-grid input{width:100%;min-width:160px;height:34px;padding:0 9px;border:1px solid #dfe7ef;border-radius:6px;font:inherit;font-size:12px;}
.entry-grid input[readonly]{border:0;background:#f0f1f3;color:#7b8491;text-align:right;}
.entry-row-number{width:48px;text-align:center;font-weight:600;}
.entry-row-action{width:56px;text-align:center;}
.entry-row-remove{width:30px;height:30px;border:0;border-radius:5px;background:transparent;color:#dc2626;font-size:19px;cursor:pointer;}
.entry-row-remove:hover{background:#fff0f0;}
.entry-add-row{width:max-content;}
.entry-template-link{width:max-content;color:#1268ee;font-size:11px;font-weight:600;text-decoration:none;}
.entry-template-link:hover{text-decoration:underline;}
.entry-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));align-items:start;gap:14px;}
.entry-field{display:grid;align-content:start;gap:6px;min-width:0;}
.entry-field label{color:#344256;font-size:11px;font-weight:600;}
.entry-field input,.entry-field select,.entry-field textarea{width:100%;min-height:38px;padding:9px 11px;border:1px solid #dfe7ef;border-radius:7px;background:#fff;color:#475569;font:inherit;font-size:12px;}
.entry-field input[readonly]{background:#f0f1f3;color:#7b8491;}
.entry-field textarea{min-height:84px;resize:vertical;}
.entry-panel .entry-metadata-fields,.entry-section .entry-metadata-fields{display:grid;grid-template-columns:minmax(0,1fr);align-items:start;gap:12px;}
.entry-panel .entry-metadata-fields .entry-field input,.entry-panel .entry-metadata-fields .entry-field select,.entry-panel .entry-metadata-fields .entry-field textarea,.entry-section .entry-metadata-fields .entry-field input,.entry-section .entry-metadata-fields .entry-field select,.entry-section .entry-metadata-fields .entry-field textarea,.entry-metadata-title{min-height:35px;padding:8px 10px;border-color:#e4e6e9;border-radius:6px;background:#ededed;color:#475569;}
.entry-panel .entry-metadata-fields textarea,.entry-section .entry-metadata-fields textarea{min-height:48px;}
.entry-metadata-hint{margin:0;color:#718096;font-size:10px;line-height:1.45;}
.entry-metadata-title{width:100%;min-height:35px;padding:8px 10px;border:1px solid #e4e6e9;border-radius:6px;background:#ededed;color:#475569;font:inherit;font-size:12px;}
.entry-required{color:#c2410c;}
.entry-note{margin:0;color:#718096;font-size:11px;line-height:1.5;}
.entry-error{color:#b42318;font-size:11px;}
.entry-success{margin:0;color:#067647;font-size:11px;}
.entry-actions{display:flex;align-items:center;justify-content:space-between;gap:10px;}
.entry-button{display:inline-flex;align-items:center;justify-content:center;min-height:38px;padding:0 15px;border:0;border-radius:7px;background:#1268ee;color:#fff;font:inherit;font-size:12px;font-weight:600;text-decoration:none;cursor:pointer;}
.entry-button:hover{background:#0758d7;}
.entry-button.secondary{border:1px solid #dfe7ef;background:#fff;color:#526075;}
.entry-button:disabled{background:#a9bce0;cursor:not-allowed;}
.entry-result{padding:16px;border:1px solid #b7e4c7;border-radius:8px;background:#f0fbf3;color:#246b3d;font-size:12px;}
.entry-result h2{margin:0 0 10px;font-size:14px;}
.entry-result p{margin:6px 0;}
.entry-locked{padding:16px;border:1px solid #ffc4bc;border-radius:8px;background:#fff4f2;color:#8d2d22;font-size:12px;}
.entry-locked h2{margin:0 0 8px;font-size:14px;}
.entry-locked p{margin:6px 0;line-height:1.5;}
.entry-revision{padding:16px;border:1px solid #ffd9a8;border-radius:8px;background:#fff8ec;color:#8a4b08;font-size:12px;}
.entry-revision h2{margin:0 0 8px;font-size:14px;}
.entry-revision p{margin:6px 0;line-height:1.5;}
.entry-result a{color:#1268ee;font-weight:600;}
.entry-steps{display:flex;gap:8px;overflow-x:auto;margin:0 0 16px;padding-bottom:2px;}
.entry-step{flex:none;padding:7px 12px;border:0;border-radius:999px;background:#e7e7e7;color:#757575;font:inherit;font-size:11px;white-space:nowrap;}
.entry-step[aria-current=step]{background:#2055ec;color:#fff;}
.entry-review-progress{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));margin:0 0 20px;}
.entry-review-step{position:relative;display:grid;justify-items:center;gap:7px;color:#718096;font-size:11px;text-align:center;}
.entry-review-step:not(:last-child)::after{position:absolute;top:6px;left:calc(50% + 8px);width:calc(100% - 16px);height:2px;background:#d1d5db;content:"";}
.entry-review-step.is-complete:not(:last-child)::after,.entry-review-step.is-current:not(:last-child)::after{background:#2055ec;}
.entry-review-dot{z-index:1;width:12px;height:12px;border-radius:50%;background:#737373;}
.entry-review-step.is-complete .entry-review-dot,.entry-review-step.is-current .entry-review-dot{background:#2055ec;}
.entry-review-card{padding:18px;border:1px solid #e3eaf2;border-radius:9px;background:#fff;color:#344256;font-size:12px;}
.entry-review-card p{margin:12px 0;line-height:1.55;}
.entry-review-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.entry-review-status{display:inline-block;padding:5px 10px;border-radius:999px;background:#fff4d6;color:#966800;font-size:10px;font-weight:700;}
.entry-button.withdraw{min-height:34px;border:1px solid #dfe7ef;background:#fff;color:#344256;}
.entry-button.withdraw:hover{background:#f8fafc;}
.entry-flash{padding:11px 13px;border-radius:7px;background:#e7f7ed;color:#237446;font-size:12px;}
.entry-recommendation-panel[hidden]{display:none;}
.entry-panel{display:grid;gap:14px;padding:18px;border:1px solid #e3eaf2;border-radius:10px;background:#fff;}
.entry-panel[hidden]{display:none;}
.entry-callout{margin:0;padding:12px 14px;border-radius:7px;background:#eef4ff;color:#344256;font-size:12px;line-height:1.5;}
.entry-subnote{margin:0;color:#718096;font-size:11px;line-height:1.5;}
.entry-mapping-check{display:flex;align-items:flex-start;gap:8px;color:#526075;font-size:11px;line-height:1.5;}
.entry-mapping-check input{margin-top:2px;accent-color:#1268ee;}
.entry-mapping-status{display:inline-block;padding:4px 8px;border-radius:999px;font-size:10px;font-weight:600;white-space:nowrap;}
.entry-mapping-status.is-match{background:#dcf5e4;color:#20733b;}
.entry-mapping-status.is-review{background:#fff2c8;color:#8a6500;}
.entry-mapping-status.is-required{background:#ffe0e0;color:#ad2929;}
.entry-mapping-status.is-ignored{background:#eef1f5;color:#657184;}
.entry-mapping-message{margin:0;color:#b42318;font-size:11px;}
.entry-template-options{display:flex;align-items:center;gap:12px;flex-wrap:wrap;}
.entry-recommendation-upload{display:grid;gap:10px;padding:12px;border:1px solid #e3eaf2;border-radius:7px;background:#f8fafc;}
.entry-recommendation-upload[hidden]{display:none;}
.entry-recommendation-mapping{min-width:620px;}
.entry-recommendation-mapping select,.entry-recommendation-chart-select{width:100%;min-width:180px;height:34px;padding:0 9px;border:1px solid #dfe7ef;border-radius:6px;background:#fff;color:#475569;font:inherit;font-size:11px;}
.entry-recommendation-chart{display:grid;gap:12px;}
.entry-recommendation-chart svg{display:block;width:100%;min-height:240px;border:1px solid #e3eaf2;background:#fff;}
.entry-recommendation-chart svg text{fill:#526075;font-family:inherit;font-size:11px;}
.entry-recommendation-chart .chart-grid{stroke:#e8edf4;stroke-width:1;}
.entry-recommendation-chart .chart-axis{stroke:#b9c4d2;stroke-width:1;}
.entry-recommendation-chart .chart-line{fill:none;stroke:#2864e8;stroke-linecap:round;stroke-linejoin:round;stroke-width:3;}
.entry-recommendation-chart .chart-bar{fill:#3f66e8;}
.entry-recommendation-chart .chart-point{fill:#2864e8;stroke:#fff;stroke-width:2;}
.entry-recommendation-chart .chart-value{fill:#344256;font-weight:600;}
.entry-recommendation-chart-types{display:flex;flex-wrap:wrap;gap:8px;}
.entry-recommendation-chart-types button{padding:7px 11px;border:1px solid #dfe7ef;border-radius:6px;background:#fff;color:#526075;font:inherit;font-size:11px;cursor:pointer;}
.entry-recommendation-chart-types button[aria-pressed=true]{border-color:#8fb0ff;background:#f5f8ff;color:#2864e8;}
.entry-recommendation-chart-empty{margin:0;padding:18px;color:#718096;font-size:11px;text-align:center;}
.entry-recommendation-chart-legend{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:7px 12px;margin:0;padding:0;list-style:none;}
.entry-recommendation-chart-legend li{display:flex;align-items:center;gap:7px;min-width:0;color:#526075;font-size:10px;}
.entry-recommendation-chart-swatch{flex:none;width:9px;height:9px;border-radius:50%;}
.entry-mapping-table{min-width:600px;}
.entry-mapping-table select{width:100%;min-width:200px;height:30px;padding:0 8px;border:1px solid #dfe7ef;border-radius:5px;background:#fff;color:#475569;font:inherit;font-size:11px;}
.entry-import-file{max-width:100%;}
.entry-chart-options{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;}
.entry-chart-option{display:grid;gap:3px;padding:9px 11px;border:1px solid #e3eaf2;border-radius:7px;background:#fff;color:#344256;text-align:left;cursor:pointer;}
.entry-chart-option[aria-pressed=true]{border-color:#8fb0ff;background:#f5f8ff;}
.entry-chart-option strong{font-size:11px;}
.entry-chart-option span{color:#718096;font-size:10px;}
.entry-chart-frame{min-height:220px;padding:8px;border:1px solid #e3eaf2;background:#fff;}
.entry-chart-svg{display:block;width:100%;height:auto;min-height:210px;overflow:visible;}
.entry-chart-svg text{fill:#526075;font-family:inherit;font-size:12px;}
.entry-chart-svg .chart-grid{stroke:#e8edf4;stroke-width:1;}
.entry-chart-svg .chart-axis{stroke:#b9c4d2;stroke-width:1;}
.entry-chart-svg .chart-line{fill:none;stroke:#2864e8;stroke-linecap:round;stroke-linejoin:round;stroke-width:4;}
.entry-chart-svg .chart-point{fill:#2864e8;stroke:#fff;stroke-width:3;}
.entry-chart-svg .chart-bar{fill:#3f66e8;}
.entry-chart-svg .chart-value{fill:#344256;font-size:12px;font-weight:600;}
.entry-chart-legend{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:7px 12px;margin:0;padding:0;list-style:none;}
.entry-chart-legend li{display:flex;align-items:center;gap:7px;min-width:0;color:#526075;font-size:10px;}
.entry-chart-swatch{flex:none;width:9px;height:9px;border-radius:50%;}
.entry-chart-empty{margin:0;padding:20px 10px;color:#718096;font-size:11px;text-align:center;}
.entry-chart-note{margin:0;color:#718096;font-size:10px;line-height:1.5;}
.entry-wizard-actions{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:16px;}
.entry-wizard-actions .entry-actions-right{display:flex;gap:8px;margin-left:auto;}
body.dark .entry-heading h1,body.dark .entry-panel h2,body.dark .entry-summary strong{color:#e4eaf5;}
body.dark .entry-panel,body.dark .entry-summary{border-color:#1e2a47;background:#111b35;}
body.dark .entry-callout{background:#1b2d50;color:#d8e5ff;}
body.dark .entry-recommendation-upload{border-color:#263552;background:#111b35;}
body.dark .entry-recommendation-mapping select,body.dark .entry-recommendation-chart-select,body.dark .entry-recommendation-chart-types button{border-color:#34415d;background:#0b1429;color:#e4eaf5;}
body.dark .entry-recommendation-chart svg{border-color:#34415d;background:#0b1429;}
body.dark .entry-recommendation-chart svg text{fill:#c5d0e2;}
body.dark .entry-recommendation-chart .chart-grid{stroke:#263552;}
body.dark .entry-recommendation-chart .chart-axis{stroke:#52617a;}
body.dark .entry-recommendation-chart-types button[aria-pressed=true]{border-color:#5579d8;background:#15274a;}
body.dark .entry-grid th{background:#1b2d50;color:#d8e5ff;}
body.dark .entry-grid td{border-color:#263552;color:#c5d0e2;}
body.dark .entry-grid input,body.dark .entry-field input,body.dark .entry-field select,body.dark .entry-field textarea{border-color:#34415d;background:#0b1429;color:#e4eaf5;}
body.dark .entry-mapping-table select{border-color:#34415d;background:#0b1429;color:#e4eaf5;}
body.dark .entry-chart-option,body.dark .entry-chart-frame{border-color:#34415d;background:#0b1429;color:#e4eaf5;}
body.dark .entry-chart-option[aria-pressed=true]{border-color:#5579d8;background:#15274a;}
body.dark .entry-chart-svg text,body.dark .entry-chart-legend li,body.dark .entry-chart-note{fill:#c5d0e2;color:#c5d0e2;}
body.dark .entry-chart-svg .chart-grid{stroke:#263552;}
body.dark .entry-chart-svg .chart-axis{stroke:#52617a;}
body.dark .entry-chart-svg .chart-value{fill:#e4eaf5;}
@media(max-width:600px){.entry-page{width:calc(100% - 24px);margin:18px auto;}.entry-summary,.entry-fields,.entry-metadata-fields{grid-template-columns:1fr;}.entry-panel{padding:14px;}.entry-chart-options{grid-template-columns:1fr;}.entry-chart-svg{min-height:190px;}.entry-actions{align-items:stretch;}.entry-wizard-actions{flex-wrap:wrap;}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('operator.partials.navigation', ['activePage' => $activePage])
  <div class="admin-main">
    @include('operator.partials.topbar', ['title' => 'Data Statistik'])
    <main class="entry-page" aria-label="Form pengisian data statistik">
      <div class="entry-heading">
        <a href="{{ route('operator.data-statistics.index') }}">&larr; Data Statistik</a>
        <h1>{{ $task->collectionPeriod->dataMaster->name }}</h1>
        <p>{{ $task->collectionPeriod->dataMaster->code ?: 'Tanpa kode' }} · {{ $task->collectionPeriod->name }}</p>
      </div>
      <div class="entry-content">
        <div class="entry-summary">
          <div><span>Perangkat Daerah</span><strong>{{ $task->organization->name }}</strong></div>
          <div><span>Batas akhir</span><strong>{{ $task->hasExtension() ? $task->deadline()->format('d/m/Y H:i') : $task->collectionPeriod->ends_on->format('d/m/Y') }}</strong></div>
          <div><span>Jenis data</span><strong>{{ $task->collectionPeriod->dataMaster->type === 'indicator_table' ? 'Tabel indikator berulang' : 'Dataset berupa berkas' }}</strong></div>
          <div>
            <span>Status tugas</span>
            @if ($task->submission?->isPendingReview())
              <strong>Menunggu review</strong>
            @elseif (!$task->submission && $isOpen)
              <span class="entry-status">DRAF</span>
              <span class="entry-note">Tugas ini belum dikirim.</span>
            @else
              <strong>{{ $task->isLocked() ? 'Terkunci' : ($needsRevision ? 'Perlu revisi' : ($task->submission ? 'Sudah dikirim' : 'Belum dikirim')) }}</strong>
            @endif
          </div>
        </div>

        @if (session('status'))
          <p class="entry-flash" role="status">{{ session('status') }}</p>
        @endif

        @if ($needsRevision)
          <section class="entry-revision" aria-labelledby="entry-revision-title">
            <h2 id="entry-revision-title">Data perlu direvisi</h2>
            @if ($task->submission->revision_notes)
              @foreach ([
                'data' => 'Catatan File/Tabel Data',
                'metadata' => 'Catatan Metadata',
                'visualization' => 'Catatan Visualisasi Grafik',
              ] as $section => $label)
                @if (!empty($task->submission->revision_notes[$section]))
                  <p><strong>{{ $label }}:</strong> {{ $task->submission->revision_notes[$section] }}</p>
                @endif
              @endforeach
            @else
              <p><strong>Catatan Admin:</strong> {{ $task->submission->review_note }}</p>
            @endif
            <p>Batas revisi: {{ $task->deadline()->format('d/m/Y H:i') }}.</p>
            @if ($task->submission->reviewed_at)
              <p>Diminta pada {{ $task->submission->reviewed_at->format('d/m/Y H:i') }} · putaran revisi ke-{{ $task->submission->revision_count }}.</p>
            @endif
            @unless ($canRevise)
              <p>Batas revisi sudah terlewati. Hubungi Admin untuk meminta tambahan waktu.</p>
            @endunless
          </section>
        @endif

        @if ($task->submission && ! $needsRevision)
          @if ($task->submission->isPendingReview())
            <section aria-label="Status review kiriman">
              <div class="entry-review-progress" aria-label="Progres data statistik">
                <div class="entry-review-step is-complete"><span class="entry-review-dot" aria-hidden="true"></span><span>Disiapkan</span></div>
                <div class="entry-review-step is-current"><span class="entry-review-dot" aria-hidden="true"></span><span>Direview Admin</span></div>
                <div class="entry-review-step"><span class="entry-review-dot" aria-hidden="true"></span><span>Diterima</span></div>
              </div>
              <div class="entry-review-card">
                <span class="entry-review-status">MENUNGGU REVIEW</span>
                <p>Data sudah dikirim ke Admin. Selama Admin belum membuka kiriman, Anda masih bisa menariknya kembali.</p>
                @if ($canWithdrawSubmission)
                  <form class="entry-review-actions" method="POST" action="{{ route('operator.data-statistics.withdraw', $task) }}" data-confirm-withdraw>
                    @csrf
                    <button class="entry-button withdraw" type="submit">Tarik Kembali</button>
                  </form>
                @else
                  <p class="entry-note" role="status">Admin sudah membuka kiriman atau periode pengumpulan telah ditutup. Kiriman tidak dapat ditarik kembali.</p>
                @endif
              </div>
            </section>
          @endif
          <section class="entry-result" aria-label="Data yang sudah dikirim">
            <h2>Data sudah dikirim</h2>
            <p>Waktu kirim: {{ $task->submission->submitted_at->format('d/m/Y H:i') }}</p>
            @if ($task->submission->table_data)
              <p>Periode data: {{ $task->submission->table_data['period'] }}</p>
              <div class="entry-grid-wrap">
                <table class="entry-grid">
                  @if (!empty($task->submission->table_data['columns']))
                    <thead>
                      <tr>
                        @if ($editableRecommendationRows)
                          <th scope="col">No</th>
                          @if (isset($task->submission->table_data['region_mapping']))
                            <th scope="col">Wilayah</th>
                          @endif
                        @endif
                        @foreach ($task->submission->table_data['columns'] as $column)
                          <th scope="col">{{ $column }}</th>
                        @endforeach
                      </tr>
                    </thead>
                    <tbody>
                      @foreach ($task->submission->table_data['rows'] as $rowIndex => $row)
                        <tr>
                          @if ($editableRecommendationRows)
                            <td class="entry-row-number">{{ $rowIndex + 1 }}</td>
                            @if (isset($task->submission->table_data['region_mapping']))
                              <td>{{ $task->submission->table_data['region_mapping'][$rowIndex] ?? '—' }}</td>
                            @endif
                          @endif
                          @foreach ($row as $value)
                            <td>{{ $value ?? '—' }}</td>
                          @endforeach
                        </tr>
                      @endforeach
                    </tbody>
                  @else
                    <thead><tr><th scope="col">Wilayah</th><th scope="col">Nilai</th></tr></thead>
                    <tbody>
                      @foreach ($task->submission->table_data['values'] as $row)
                        <tr><td>{{ $row['region'] }}</td><td>{{ $row['value'] ?? '—' }}</td></tr>
                      @endforeach
                    </tbody>
                  @endif
                </table>
              </div>
            @elseif ($task->submission->original_filename)
              <p>Berkas: {{ $task->submission->original_filename }}</p>
            @endif
            @if ($task->submission->original_filename && $task->submission->table_data)
              <p>Template yang dikirim: {{ $task->submission->original_filename }}</p>
            @endif
            @if ($task->submission->metadata)
              <h2>Metadata</h2>
              @foreach ($metadataLabels as $key => $label)
                @if (!empty($task->submission->metadata[$key]))
                  <p>{{ $label }}: {{ $task->submission->metadata[$key] }}</p>
                @endif
              @endforeach
              @if (!empty($task->submission->metadata['proposal']))
                <p>Usulan metadata: {{ $task->submission->metadata['proposal'] }}</p>
              @endif
            @endif
            @include('shared.blockchain-status', ['chain' => $chain ?? null, 'verifyUrl' => route('operator.data-statistics.verify', $task)])
          </section>
        @elseif (! $isOpen && ! $needsRevision)
          @if ($task->hasPassedDeadline())
            <section class="entry-locked" aria-labelledby="entry-locked-title">
              <h2 id="entry-locked-title">Waktu pengumpulan habis</h2>
              <p>Batas pengumpulan: {{ $task->deadline()->format('d/m/Y H:i') }}. Pengiriman tidak tersedia sampai Admin memberikan tambahan waktu.</p>
              @if (session('status'))
                <p role="status">{{ session('status') }}</p>
              @endif
            </section>
          @else
            <p class="entry-note" role="status">Periode ini belum dibuka. Pengiriman data belum tersedia.</p>
          @endif
        @endif

        @if ($showForm)
            @if ($task->collectionPeriod->dataMaster->type === 'indicator_table')
              @if ($tableColumns !== [])
                <form method="POST" action="{{ route('operator.data-statistics.store', $task) }}" class="entry-content" enctype="multipart/form-data" data-recommendation-form>
                  @csrf
                  <input type="hidden" name="input_mode" value="grid">
                  @if ($editableRecommendationRows)
                  <div class="entry-steps" role="tablist" aria-label="Tahapan pengisian rekomendasi" data-recommendation-tabs>
                    <button class="entry-step" id="recommendation-step-0" type="button" role="tab" aria-controls="recommendation-panel-0" data-recommendation-step="0">1. Isi data</button>
                    <button class="entry-step" id="recommendation-step-1" type="button" role="tab" aria-controls="recommendation-panel-1" data-recommendation-step="1">2. Pemetaan wilayah</button>
                    <button class="entry-step" id="recommendation-step-2" type="button" role="tab" aria-controls="recommendation-panel-2" data-recommendation-step="2">3. Visualisasi</button>
                    <button class="entry-step" id="recommendation-step-3" type="button" role="tab" aria-controls="recommendation-panel-3" data-recommendation-step="3">4. Metadata</button>
                  </div>
                  @endif
                  <section class="entry-section">
                    <div id="recommendation-panel-0" role="tabpanel" aria-labelledby="recommendation-step-0" data-recommendation-panel="0">
                    <h2>Isi data sesuai susunan tabel</h2>
                    @if ($editableRecommendationRows)
                    @if ($canImportTableFile)
                      <div class="entry-mode-switch" role="radiogroup" aria-label="Pilih cara mengisi tabel">
                        <label><input type="radio" name="recommendation_input_mode" value="grid" @checked(!$errors->has('table_file'))> Ketik di tabel</label>
                        <label><input type="radio" name="recommendation_input_mode" value="upload" @checked($errors->has('table_file'))> Upload Excel</label>
                      </div>
                      <div class="entry-recommendation-upload" data-recommendation-upload-panel @if (!$errors->has('table_file')) hidden @endif>
                        <p class="entry-subnote">Unggah file Excel atau CSV dengan judul kolom yang sama seperti susunan tabel. Data akan dimasukkan ke tabel di bawah.</p>
                        <a class="entry-template-link" href="{{ route('operator.data-statistics.template', $task) }}">Unduh template Excel/CSV</a>
                        <div class="entry-field">
                          <label for="recommendation-table-file">Pilih file Excel (.xlsx) atau CSV</label>
                          <input class="entry-import-file" type="file" id="recommendation-table-file" name="table_file" accept=".xlsx,.csv" data-recommendation-upload @disabled(!$errors->has('table_file'))>
                          @error('table_file') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                        </div>
                        <p class="entry-error" role="alert" data-recommendation-import-error hidden></p>
                        <p class="entry-success" role="status" data-recommendation-import-success hidden></p>
                      </div>
                    @endif
                    @endif
                    @if ($editableRecommendationRows)
                      <p class="entry-callout">
                        Kolom mengikuti susunan Data Induk.
                        @if ($recommendationUsesSultengRegions)
                          Baris seluruh kabupaten/kota Sulawesi Tengah sudah disediakan.
                        @elseif ($recommendationRegionColumnIndex === null)
                          Kolom wilayah tidak tersedia; petakan setiap baris data ke wilayah pada langkah Pemetaan Wilayah.
                        @else
                          Baris baru muncul otomatis setelah semua kolom pada baris terakhir terisi.
                        @endif
                      </p>
                      @php
                        if ($recommendationUsesSultengRegions) {
                          $recommendationRows = old('custom_values', $revisionRows);
                          $recommendationRows = is_array($recommendationRows) ? array_values($recommendationRows) : [];
                          foreach ($regions as $rowIndex => $region) {
                            $recommendationRows[$rowIndex] = is_array($recommendationRows[$rowIndex] ?? null)
                              ? $recommendationRows[$rowIndex]
                              : array_fill(0, count($tableColumns), '');
                            $recommendationRows[$rowIndex][$recommendationRegionColumnIndex] = $region;
                          }
                          $recommendationRows = array_slice($recommendationRows, 0, count($regions));
                        } else {
                          $recommendationRows = old('custom_values', $revisionRows ?: [array_fill(0, count($tableColumns), '')]);
                          $recommendationRows = is_array($recommendationRows) ? array_values($recommendationRows) : [];
                        }
                      @endphp
                    <div class="entry-grid-wrap">
                      <table class="entry-grid">
                        <thead>
                          <tr>
                            <th scope="col">No</th>
                            @foreach ($tableColumns as $column)
                              <th scope="col">{{ $column }}</th>
                            @endforeach
                            <th scope="col" aria-label="Aksi"></th>
                          </tr>
                        </thead>
                        <tbody
                          data-recommendation-rows
                          data-columns="{{ json_encode($tableColumns) }}"
                          data-regions="{{ json_encode($regions) }}"
                          data-region-column-index="{{ $recommendationRegionColumnIndex ?? '' }}"
                          data-all-regions="{{ $recommendationUsesSultengRegions ? 'true' : 'false' }}"
                        >
                          @foreach ($recommendationRows as $rowIndex => $row)
                            <tr data-mapped-region="{{ old("region_mapping.{$rowIndex}", $revisionRegionMapping[$rowIndex] ?? '') }}">
                              <td class="entry-row-number" data-row-number>{{ $rowIndex + 1 }}</td>
                              @foreach ($tableColumns as $columnIndex => $column)
                                <td>
                                  @if ($recommendationUsesSultengRegions && $columnIndex === $recommendationRegionColumnIndex)
                                    {{ $regions[$rowIndex] }}
                                    <input type="hidden" name="custom_values[{{ $rowIndex }}][{{ $columnIndex }}]" value="{{ $regions[$rowIndex] }}" data-recommendation-region data-recommendation-column="{{ $columnIndex }}">
                                  @else
                                  <input
                                    type="text"
                                    name="custom_values[{{ $rowIndex }}][{{ $columnIndex }}]"
                                    value="{{ is_array($row) ? ($row[$columnIndex] ?? '') : '' }}"
                                    placeholder="Isi {{ $column }}"
                                    aria-label="{{ $column }} baris {{ $rowIndex + 1 }}"
                                    data-recommendation-value
                                    data-recommendation-column="{{ $columnIndex }}"
                                  >
                                  @endif
                                </td>
                              @endforeach
                              <td class="entry-row-action">
                                @unless ($recommendationUsesSultengRegions)
                                  <button class="entry-row-remove" type="button" data-remove-recommendation-row aria-label="Hapus baris {{ $rowIndex + 1 }}">&times;</button>
                                @endunless
                              </td>
                            </tr>
                          @endforeach
                        </tbody>
                      </table>
                    </div>
                    @unless ($recommendationUsesSultengRegions)
                      <template data-recommendation-row-template>
                        <tr>
                          <td class="entry-row-number" data-row-number></td>
                          @foreach ($tableColumns as $columnIndex => $column)
                            <td><input type="text" placeholder="Isi {{ $column }}" data-recommendation-value data-recommendation-column="{{ $columnIndex }}"></td>
                          @endforeach
                          <td class="entry-row-action">
                            <button class="entry-row-remove" type="button" data-remove-recommendation-row aria-label="Hapus baris">&times;</button>
                          </td>
                        </tr>
                      </template>
                    @endunless
                    @else
                      <p class="entry-callout">Kolom mengikuti susunan Data Induk. Nama daerah Sulawesi Tengah sudah tersedia; isi kolom data yang masih kosong.</p>
                      <div class="entry-grid-wrap">
                        <table class="entry-grid">
                          <thead>
                            <tr>
                              @foreach ($tableColumns as $column)
                                <th scope="col">{{ $column }}</th>
                              @endforeach
                            </tr>
                          </thead>
                          <tbody>
                          @foreach ($regions as $rowIndex => $region)
                            <tr>
                              @foreach ($tableColumns as $columnIndex => $column)
                                @if (in_array(mb_strtolower($column), ['daerah', 'wilayah'], true))
                                  <td>
                                    {{ $region }}
                                    <input type="hidden" name="custom_values[{{ $rowIndex }}][{{ $columnIndex }}]" value="{{ $region }}">
                                  </td>
                                @else
                                  <td>
                                    <input
                                      type="text"
                                      name="custom_values[{{ $rowIndex }}][{{ $columnIndex }}]"
                                      value="{{ old("custom_values.{$rowIndex}.{$columnIndex}", $revisionRows[$rowIndex][$columnIndex] ?? '') }}"
                                      aria-label="{{ $column }} {{ $region }}"
                                    >
                                  </td>
                                @endif
                              @endforeach
                            </tr>
                          @endforeach
                          </tbody>
                        </table>
                      </div>
                    @endif
                    @error('custom_values') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                    @foreach ($errors->get('custom_values.*.*') as $messages)
                      @foreach ($messages as $message)
                        <span class="entry-error" role="alert">{{ $message }}</span>
                      @endforeach
                    @endforeach
                    </div>
                  </section>

                  @if ($editableRecommendationRows)
                  <section class="entry-section entry-recommendation-panel" id="recommendation-panel-1" role="tabpanel" aria-labelledby="recommendation-step-1" data-recommendation-panel="1" hidden>
                    <h2>Pemetaan wilayah</h2>
                    @if ($recommendationRegionColumnIndex === null)
                      <p class="entry-callout">Tabel tidak memiliki kolom wilayah. Pilih wilayah yang sesuai dengan setiap baris data dari daftar wilayah yang tersedia.</p>
                    @else
                      <p class="entry-callout">Pastikan nama wilayah pada setiap baris cocok dengan wilayah resmi. Pilih wilayah tujuan jika nama belum cocok otomatis.</p>
                    @endif
                    <div class="entry-grid-wrap">
                      <table class="entry-grid entry-recommendation-mapping">
                        <thead>
                          <tr>
                            <th scope="col">{{ $recommendationRegionColumnIndex === null ? 'Baris data' : 'Wilayah pada tabel' }}</th>
                            <th scope="col">Wilayah tujuan</th>
                            <th scope="col">Kode Kemendagri</th>
                            <th scope="col">Status</th>
                          </tr>
                        </thead>
                        <tbody
                          data-recommendation-mapping-rows
                          data-default-region="{{ count($regions) === 1 ? $regions[0] : '' }}"
                        ></tbody>
                      </table>
                    </div>
                    <p class="entry-note" data-recommendation-mapping-empty hidden>Isi kolom wilayah dan data pada langkah pertama untuk melihat pemetaan.</p>
                    <p class="entry-error" data-recommendation-mapping-error role="alert" hidden>Pilih wilayah tujuan untuk setiap baris data sebelum melanjutkan.</p>
                  </section>

                  <section class="entry-section entry-recommendation-panel" id="recommendation-panel-2" role="tabpanel" aria-labelledby="recommendation-step-2" data-recommendation-panel="2" hidden>
                    <h2>Visualisasi data</h2>
                    <p class="entry-callout">Pilih kolom label dan kolom angka. Grafik akan mengikuti nilai pada setiap baris data.</p>
                    <div class="entry-field">
                      <label for="recommendation-chart-label-column">Kolom label grafik</label>
                      <select class="entry-recommendation-chart-select" id="recommendation-chart-label-column" data-recommendation-chart-label-column></select>
                    </div>
                    <div class="entry-field">
                      <label for="recommendation-chart-value-column">Kolom angka untuk grafik</label>
                      <select class="entry-recommendation-chart-select" id="recommendation-chart-value-column" data-recommendation-chart-column></select>
                    </div>
                    <div class="entry-recommendation-chart-types" role="group" aria-label="Jenis grafik">
                      <button type="button" data-recommendation-chart-type="bar" aria-pressed="true">Batang</button>
                      <button type="button" data-recommendation-chart-type="line" aria-pressed="false">Garis</button>
                      <button type="button" data-recommendation-chart-type="donut" aria-pressed="false">Donat</button>
                    </div>
                    <input type="hidden" name="visualization[chart_type]" data-recommendation-chart-type-value value="{{ old('visualization.chart_type', $revisionVisualization['chart_type'] ?? 'bar') }}">
                    <input type="hidden" name="visualization[label_column]" data-recommendation-chart-label-value value="{{ old('visualization.label_column', $revisionVisualization['label_column'] ?? '') }}">
                    <input type="hidden" name="visualization[value_column]" data-recommendation-chart-column-value value="{{ old('visualization.value_column', isset($revisionVisualization['value_column']) ? (string) $revisionVisualization['value_column'] : '') }}">
                    @error('visualization.chart_type') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                    @error('visualization.label_column') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                    @error('visualization.value_column') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                    <div class="entry-recommendation-chart">
                      <svg viewBox="0 0 900 360" role="img" aria-label="Pratinjau visualisasi tabel rekomendasi" data-recommendation-chart></svg>
                      <p class="entry-recommendation-chart-empty" data-recommendation-chart-empty hidden></p>
                    </div>
                    <ul class="entry-recommendation-chart-legend" data-recommendation-chart-legend aria-label="Keterangan grafik"></ul>
                  </section>
                  @endif

                  <section class="entry-section entry-recommendation-panel" id="recommendation-panel-3" role="tabpanel" aria-labelledby="recommendation-step-3" data-recommendation-panel="3" hidden>
                    <h2>Metadata wajib</h2>
                    @if (count($requiredMetadata))
                      <div class="entry-fields entry-metadata-fields">
                        @foreach ($requiredMetadata as $key)
                          @if (isset($metadataLabels[$key]))
                            <div class="entry-field">
                              <label for="custom-metadata-{{ $key }}">{{ $metadataLabels[$key] }} <span class="entry-required">*</span></label>
                              @if ($key === 'data_year')
                                <input class="entry-metadata-number" id="custom-metadata-{{ $key }}" type="number" name="metadata[{{ $key }}]" min="1900" max="2100" step="1" inputmode="numeric" placeholder="Contoh: 2026" value="{{ old("metadata.{$key}", $revisionMetadata[$key] ?? $metadataDefaults[$key] ?? '') }}" required>
                              @elseif ($key === 'coverage')
                                <select id="custom-metadata-{{ $key }}" name="metadata[{{ $key }}]" required>
                                  <option value="">Pilih cakupan wilayah</option>
                                  @foreach ($metadataCoverageOptions as $option)
                                    <option value="{{ $option }}" @selected(old("metadata.{$key}", $revisionMetadata[$key] ?? $metadataDefaults[$key] ?? '') === $option)>{{ $option }}</option>
                                  @endforeach
                                </select>
                              @elseif ($key === 'frequency')
                                <select id="custom-metadata-{{ $key }}" name="metadata[{{ $key }}]" required>
                                  <option value="">Pilih frekuensi pembaruan</option>
                                  @foreach ($metadataFrequencyOptions as $option)
                                    <option value="{{ $option }}" @selected(old("metadata.{$key}", $revisionMetadata[$key] ?? $metadataDefaults[$key] ?? '') === $option)>{{ $option }}</option>
                                  @endforeach
                                </select>
                              @elseif ($key !== 'definition')
                                <input id="custom-metadata-{{ $key }}" type="text" name="metadata[{{ $key }}]" placeholder="{{ ['source' => 'Contoh: Dinas, survei, atau laporan sumber data', 'producer' => 'Nama instansi produsen data'][$key] ?? '' }}" value="{{ old("metadata.{$key}", $revisionMetadata[$key] ?? $metadataDefaults[$key] ?? '') }}" required>
                              @else
                                <textarea id="custom-metadata-{{ $key }}" name="metadata[{{ $key }}]" placeholder="Jelaskan arti, cakupan, dan cara membaca data ini." required>{{ old("metadata.{$key}", $revisionMetadata[$key] ?? $metadataDefaults[$key] ?? '') }}</textarea>
                              @endif
                              @if ($key === 'coverage')
                                <p class="entry-metadata-hint">Isi wilayah yang benar-benar dicakup data, misalnya Provinsi Sulawesi Tengah atau Kabupaten/Kota Palu.</p>
                              @endif
                              @error("metadata.{$key}") <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                            </div>
                          @endif
                        @endforeach
                      </div>
                    @endif
                    @error('metadata') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                  </section>
                  <div class="entry-actions">
                    <a class="entry-button secondary" href="{{ route('operator.data-statistics.index') }}">Batal</a>
                    <div class="entry-actions-right">
                      <button class="entry-button secondary" type="button" data-recommendation-back hidden>Kembali</button>
                      <button class="entry-button" type="button" data-recommendation-next>Lanjut</button>
                      <button class="entry-button" type="submit" data-recommendation-submit hidden>{{ $needsRevision ? 'Kirim Revisi' : 'Kirim Data' }}</button>
                    </div>
                  </div>
                </form>
              @else
              <div class="entry-steps" role="tablist" aria-label="Tahapan pengisian data">
                <button class="entry-step" id="entry-step-0" type="button" role="tab" aria-controls="entry-panel-0" data-wizard-step="0">1. Isi data</button>
                <button class="entry-step" id="entry-step-1" type="button" role="tab" aria-controls="entry-panel-1" data-wizard-step="1">2. Pemetaan wilayah</button>
                <button class="entry-step" id="entry-step-2" type="button" role="tab" aria-controls="entry-panel-2" data-wizard-step="2">3. Visualisasi</button>
                <button class="entry-step" id="entry-step-3" type="button" role="tab" aria-controls="entry-panel-3" data-wizard-step="3">4. Metadata</button>
              </div>

              <form method="POST" action="{{ route('operator.data-statistics.store', $task) }}" enctype="multipart/form-data" data-entry-wizard data-current-year="{{ $currentYear }}" data-initial-step="{{ $errors->has('mapping_confirmed') || $errors->has('region_mapping') ? 1 : ($errors->has('chart_type') || $errors->has('visualization') || $errors->has('visualization.chart_type') || $errors->has('visualization.label_column') || $errors->has('visualization.value_column') ? 2 : ($errors->has('metadata') || $errors->has('metadata.*') ? 3 : 0)) }}">
                @csrf
                <section class="entry-panel" id="entry-panel-0" role="tabpanel" aria-labelledby="entry-step-0" data-wizard-panel="0">
                  <h2>Isi data indikator</h2>
                  <p class="entry-callout">Ketik angka periode berjalan di kolom paling kanan. Data tahun sebelumnya hanya untuk referensi dan tidak dapat diubah.</p>
                  <div class="entry-mode-switch" role="radiogroup" aria-label="Pilih cara mengisi tabel">
                    <label><input type="radio" name="input_mode" value="grid" @checked(old('input_mode', $revisionInputMode) === 'grid')> Ketik di tabel</label>
                    <label><input type="radio" name="input_mode" value="template" @checked(old('input_mode', $revisionInputMode) === 'template')> Upload Excel</label>
                  </div>
                  <div data-entry-panel="template" hidden>
                    <div class="entry-template-options">
                      <a class="entry-template-link" href="{{ route('operator.data-statistics.template', $task) }}">Unduh template CSV untuk Excel</a>
                      <span class="entry-subnote">Unggah file .xlsx atau .csv dengan kolom Wilayah dan {{ $currentYear }}.</span>
                    </div>
                    <div class="entry-field">
                      <label for="entry-template">Pilih file Excel (.xlsx) atau CSV</label>
                      <input class="entry-import-file" type="file" id="entry-template" name="template_file" accept=".xlsx,.csv">
                      @error('template_file') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                    </div>
                    <p class="entry-mapping-message" id="entry-import-error" role="alert" hidden></p>
                  </div>
                  <div data-entry-panel="grid">
                    <p class="entry-subnote">Wilayah dan tahun sebelumnya terkunci. Isi angka {{ $currentYear }} saja.</p>
                    <div class="entry-grid-wrap">
                      <table class="entry-grid">
                        <thead>
                          <tr>
                            <th scope="col">Wilayah</th>
                            @foreach ($historicalYears as $year)
                              <th scope="col">{{ $year }}</th>
                            @endforeach
                            <th scope="col">{{ $currentYear }}</th>
                          </tr>
                        </thead>
                        <tbody>
                          @foreach ($regions as $index => $region)
                            <tr>
                              <td>{{ $region }}</td>
                              @foreach ($historicalYears as $year)
                                <td><input type="text" value="{{ $historicalValues[$year][$region] ?? '—' }}" readonly aria-label="{{ $year }} {{ $region }}"></td>
                              @endforeach
                              <td><input type="number" step="any" name="values[{{ $index }}]" value="{{ old("values.{$index}", $revisionValues[$index] ?? '') }}" placeholder="Isi angka" aria-label="Nilai {{ $currentYear }} {{ $region }}"></td>
                            </tr>
                          @endforeach
                        </tbody>
                      </table>
                    </div>
                    @error('values') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                    @foreach ($errors->get('values.*') as $messages)
                      @foreach ($messages as $message)
                        <span class="entry-error" role="alert">{{ $message }}</span>
                      @endforeach
                    @endforeach
                  </div>
                  @error('input_mode') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                </section>

                <section class="entry-panel" id="entry-panel-1" role="tabpanel" aria-labelledby="entry-step-1" data-wizard-panel="1" hidden>
                  <h2>Pemetaan wilayah</h2>
                  <p class="entry-callout">Penyelaras wilayah Kemendagri: hijau berarti nama/kode cocok atau sangat mirip dan dipilih otomatis; kuning berarti mirip/ambigu dan OPD harus memilih pada dropdown; merah berarti salah total dan wajib diperbaiki di file. Setiap wilayah tugas harus dipetakan tepat satu kali.</p>
                  <div class="entry-grid-wrap">
                    <table class="entry-grid entry-mapping-table">
                      <thead><tr><th scope="col">Wilayah pada tugas</th><th scope="col">Wilayah tujuan</th><th scope="col">Status</th></tr></thead>
                      <tbody id="entry-static-mapping" data-mapping-panel="grid">
                        @foreach ($regions as $region)
                          <tr>
                            <td>{{ $region }}</td>
                            <td>{{ $regionCodes[$region] }}</td>
                            <td><span class="entry-mapping-status is-match">● Wilayah resmi</span></td>
                          </tr>
                        @endforeach
                      </tbody>
                      <tbody id="entry-import-mapping" data-mapping-panel="template" hidden></tbody>
                    </table>
                  </div>
                  <div id="entry-import-fields" hidden></div>
                  @error('import_rows') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                  @error('region_mapping') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                  <label class="entry-mapping-check">
                    <input type="checkbox" id="entry-mapping-confirmed" name="mapping_confirmed" value="1" @checked(old('mapping_confirmed'))>
                    <span>Saya sudah memastikan setiap wilayah dipetakan dengan benar.</span>
                  </label>
                  @error('mapping_confirmed') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                </section>

                <section class="entry-panel" id="entry-panel-2" role="tabpanel" aria-labelledby="entry-step-2" data-wizard-panel="2" hidden>
                  <h2>Pratinjau visualisasi</h2>
                  <p class="entry-callout">Pilih jenis grafik. Pratinjau memakai nilai yang Anda isi dan data periode sebelumnya yang tersedia; data yang belum ada tidak dibuat-buat.</p>
                  <div class="entry-chart-options" role="group" aria-label="Pilih jenis grafik">
                    <button class="entry-chart-option" type="button" data-chart-type="line" aria-pressed="{{ old('chart_type', $revisionChartType) === 'line' ? 'true' : 'false' }}">
                      <strong>Garis</strong><span>Tren total antar tahun</span>
                    </button>
                    <button class="entry-chart-option" type="button" data-chart-type="bar" aria-pressed="{{ old('chart_type', $revisionChartType) === 'bar' ? 'true' : 'false' }}">
                      <strong>Batang</strong><span>Perbandingan antarwilayah</span>
                    </button>
                    <button class="entry-chart-option" type="button" data-chart-type="donut" aria-pressed="{{ old('chart_type', $revisionChartType) === 'donut' ? 'true' : 'false' }}">
                      <strong>Donat</strong><span>Proporsi nilai per wilayah</span>
                    </button>
                  </div>
                  <input type="hidden" id="entry-chart-type" name="chart_type" value="{{ old('chart_type', $revisionChartType) }}">
                  <div class="entry-chart-frame">
                    <svg class="entry-chart-svg" data-visualization-chart viewBox="0 0 900 340" role="img" aria-label="Pratinjau visualisasi data"></svg>
                    <p class="entry-chart-empty" data-chart-empty hidden></p>
                  </div>
                  <ul class="entry-chart-legend" data-chart-legend aria-label="Keterangan grafik"></ul>
                  <p class="entry-chart-note" data-chart-note aria-live="polite"></p>
                </section>

                <section class="entry-panel" id="entry-panel-3" role="tabpanel" aria-labelledby="entry-step-3" data-wizard-panel="3" hidden>
                  <h2>Metadata</h2>
                  <p class="entry-callout">Metadata menjelaskan arti data agar tidak disalahartikan. Kolom bertanda * wajib diisi.</p>
                  <p class="entry-subnote">Deskripsi, cakupan wilayah, frekuensi pembaruan, tahun data, dan sumber data wajib diisi. Produsen data dan satuan mengikuti aturan Admin.</p>
                  <div class="entry-field">
                    <label for="metadata-title">Judul</label>
                    <input class="entry-metadata-title" id="metadata-title" type="text" value="{{ $task->collectionPeriod->dataMaster->name }} {{ $currentYear }}" readonly>
                  </div>
                  <div class="entry-metadata-fields">
                    @foreach ($metadataLabels as $key => $label)
                      @php($required = in_array($key, $requiredMetadata, true))
                      <div class="entry-field">
                        <label for="metadata-{{ $key }}">{{ $label }} @if ($required)<span class="entry-required">*</span>@endif</label>
                        @if ($key === 'data_year')
                          <input class="entry-metadata-number" id="metadata-{{ $key }}" type="number" name="metadata[{{ $key }}]" min="1900" max="2100" step="1" inputmode="numeric" placeholder="Contoh: 2026" value="{{ old("metadata.{$key}", $revisionMetadata[$key] ?? $metadataDefaults[$key] ?? '') }}" @required($required)>
                        @elseif ($key === 'coverage')
                          <select id="metadata-{{ $key }}" name="metadata[{{ $key }}]" @required($required)>
                            <option value="">Pilih cakupan wilayah</option>
                            @foreach ($metadataCoverageOptions as $option)
                              <option value="{{ $option }}" @selected(old("metadata.{$key}", $revisionMetadata[$key] ?? $metadataDefaults[$key] ?? '') === $option)>{{ $option }}</option>
                            @endforeach
                          </select>
                        @elseif ($key === 'frequency')
                          <select id="metadata-{{ $key }}" name="metadata[{{ $key }}]" @required($required)>
                            <option value="">Pilih frekuensi pembaruan</option>
                            @foreach ($metadataFrequencyOptions as $option)
                              <option value="{{ $option }}" @selected(old("metadata.{$key}", $revisionMetadata[$key] ?? $metadataDefaults[$key] ?? '') === $option)>{{ $option }}</option>
                            @endforeach
                          </select>
                        @elseif ($key !== 'definition')
                          <input id="metadata-{{ $key }}" type="text" name="metadata[{{ $key }}]" placeholder="{{ ['source' => 'Contoh: Dinas, survei, atau laporan sumber data', 'producer' => 'Nama instansi produsen data'][$key] ?? '' }}" value="{{ old("metadata.{$key}", $revisionMetadata[$key] ?? $metadataDefaults[$key] ?? '') }}" @required($required)>
                        @else
                          <textarea id="metadata-{{ $key }}" name="metadata[{{ $key }}]" placeholder="Jelaskan arti, cakupan, dan cara membaca data ini." @required($required)>{{ old("metadata.{$key}", $revisionMetadata[$key] ?? $metadataDefaults[$key] ?? '') }}</textarea>
                        @endif
                        @if ($key === 'coverage')
                          <p class="entry-metadata-hint">Isi wilayah yang benar-benar dicakup data, misalnya Provinsi Sulawesi Tengah atau Kabupaten/Kota Palu.</p>
                        @endif
                        @error("metadata.{$key}") <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                      </div>
                    @endforeach
                  </div>
                  <div class="entry-field">
                    <label for="metadata-proposal">Usulan tambah/hapus metadata (opsional)</label>
                    <textarea id="metadata-proposal" name="metadata[proposal]" maxlength="1000" placeholder="Tuliskan metadata yang diusulkan untuk ditambah atau dihapus.">{{ old('metadata.proposal', $revisionMetadata['proposal'] ?? '') }}</textarea>
                    @error('metadata.proposal') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                  </div>
                  @error('metadata') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                </section>

                <div class="entry-wizard-actions">
                  <a class="entry-button secondary" href="{{ route('operator.data-statistics.index') }}">Batal</a>
                  <div class="entry-actions-right">
                    <button class="entry-button secondary" type="button" data-wizard-back hidden>Kembali</button>
                    <button class="entry-button" type="button" data-wizard-next>Lanjut</button>
                    <button class="entry-button" type="submit" data-wizard-submit hidden>{{ $needsRevision ? 'Kirim Revisi' : 'Kirim Data' }}</button>
                  </div>
                </div>
              </form>
              @endif
            @else
              <form method="POST" action="{{ route('operator.data-statistics.store', $task) }}" enctype="multipart/form-data" class="entry-content">
                @csrf
                <section class="entry-section">
                  <h2>Unggah dataset</h2>
                  <p class="entry-callout">Berkas lampiran diperlakukan sebagai data nonregional. Pemetaan wilayah dilewati; grafik nilai tidak dibuat dari berkas yang belum dibaca sebagai tabel indikator.</p>
                  <p class="entry-note">Format yang diterima: CSV, Excel (.xls/.xlsx), atau PDF. Ukuran maksimum 10 MB.</p>
                  <div class="entry-field">
                    <label for="entry-file">Pilih berkas <span class="entry-required">*</span></label>
                    <input type="file" id="entry-file" name="file" accept=".csv,.xls,.xlsx,.pdf" required>
                    @error('file') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                  </div>
                </section>
                @if (count($requiredMetadata))
                  <section class="entry-section">
                    <h2>Metadata wajib</h2>
                    <div class="entry-fields entry-metadata-fields">
                      @foreach ($requiredMetadata as $key)
                        @if (isset($metadataLabels[$key]))
                          <div class="entry-field">
                            <label for="metadata-{{ $key }}">{{ $metadataLabels[$key] }} <span class="entry-required">*</span></label>
                            @if ($key === 'data_year')
                              <input class="entry-metadata-number" id="metadata-{{ $key }}" type="number" name="metadata[{{ $key }}]" min="1900" max="2100" step="1" inputmode="numeric" placeholder="Contoh: 2026" value="{{ old("metadata.{$key}", $revisionMetadata[$key] ?? $metadataDefaults[$key] ?? '') }}" required>
                            @elseif ($key === 'coverage')
                              <select id="metadata-{{ $key }}" name="metadata[{{ $key }}]" required>
                                <option value="">Pilih cakupan wilayah</option>
                                @foreach ($metadataCoverageOptions as $option)
                                  <option value="{{ $option }}" @selected(old("metadata.{$key}", $revisionMetadata[$key] ?? $metadataDefaults[$key] ?? '') === $option)>{{ $option }}</option>
                                @endforeach
                              </select>
                            @elseif ($key === 'frequency')
                              <select id="metadata-{{ $key }}" name="metadata[{{ $key }}]" required>
                                <option value="">Pilih frekuensi pembaruan</option>
                                @foreach ($metadataFrequencyOptions as $option)
                                  <option value="{{ $option }}" @selected(old("metadata.{$key}", $revisionMetadata[$key] ?? $metadataDefaults[$key] ?? '') === $option)>{{ $option }}</option>
                                @endforeach
                              </select>
                            @elseif ($key !== 'definition')
                              <input id="metadata-{{ $key }}" type="text" name="metadata[{{ $key }}]" placeholder="{{ ['source' => 'Contoh: Dinas, survei, atau laporan sumber data', 'producer' => 'Nama instansi produsen data'][$key] ?? '' }}" value="{{ old("metadata.{$key}", $revisionMetadata[$key] ?? $metadataDefaults[$key] ?? '') }}" required>
                            @else
                              <textarea id="metadata-{{ $key }}" name="metadata[{{ $key }}]" placeholder="Jelaskan arti, cakupan, dan cara membaca data ini." required>{{ old("metadata.{$key}", $revisionMetadata[$key] ?? $metadataDefaults[$key] ?? '') }}</textarea>
                            @endif
                            @if ($key === 'coverage')
                              <p class="entry-metadata-hint">Isi wilayah yang benar-benar dicakup data, misalnya Provinsi Sulawesi Tengah atau Kabupaten/Kota Palu.</p>
                            @endif
                            @error("metadata.{$key}") <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                          </div>
                        @endif
                      @endforeach
                    </div>
                  </section>
                @endif
                @error('metadata') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                <section class="entry-section">
                  <h2>Usulan metadata (opsional)</h2>
                  <div class="entry-field">
                    <label for="attachment-metadata-proposal">Usulan tambah/hapus metadata</label>
                    <textarea id="attachment-metadata-proposal" name="metadata[proposal]" maxlength="1000" placeholder="Tuliskan metadata yang diusulkan untuk ditambah atau dihapus.">{{ old('metadata.proposal', $revisionMetadata['proposal'] ?? '') }}</textarea>
                    @error('metadata.proposal') <span class="entry-error" role="alert">{{ $message }}</span> @enderror
                  </div>
                </section>
                <div class="entry-actions">
                  <a class="entry-button secondary" href="{{ route('operator.data-statistics.index') }}">Batal</a>
                  <button class="entry-button" type="submit">{{ $needsRevision ? 'Kirim Revisi' : 'Kirim Data' }}</button>
                </div>
              </form>
            @endif
        @endif

        @if ($task->submission || !$isOpen)
          <div class="entry-actions">
            <a class="entry-button secondary" href="{{ route('operator.data-statistics.index') }}">Kembali ke Data Statistik</a>
          </div>
        @endif
      </div>
    </main>
  </div>
</div>
@endsection

@section('scripts')
@vite('resources/js/app.js')
<script nonce="{{ $cspNonce }}">
document.querySelectorAll('[data-confirm-withdraw]').forEach((form) => {
  form.addEventListener('submit', (event) => {
    if (!window.confirm('Tarik kembali kiriman ini? Anda dapat mengubah dan mengirim ulang selama periode masih dibuka.')) {
      event.preventDefault();
    }
  });
});
</script>
@if ($showForm && $editableRecommendationRows)
<script nonce="{{ $cspNonce }}">
  const recommendationTabButtons = [...document.querySelectorAll('[data-recommendation-step]')];
  const recommendationTabPanels = [...document.querySelectorAll('[data-recommendation-panel]')];
  const recommendationBackButton = document.querySelector('[data-recommendation-back]');
  const recommendationNextButton = document.querySelector('[data-recommendation-next]');
  const recommendationSubmitButton = document.querySelector('[data-recommendation-submit]');
  const recommendationUploadModes = [...document.querySelectorAll('input[name="recommendation_input_mode"]')];
  const recommendationUploadPanel = document.querySelector('[data-recommendation-upload-panel]');
  const recommendationUpload = document.querySelector('[data-recommendation-upload]');
  const recommendationInitialStep = @js(
    $errors->has('table_file') ? 0 : (
      $errors->has('region_mapping') ? 1 : (
        $errors->has('metadata') || $errors->has('metadata.*') ? 3 : 0
      )
    )
  );
  let recommendationCurrentStep = recommendationInitialStep;

  function showRecommendationStep(step) {
    recommendationCurrentStep = step;
    recommendationTabButtons.forEach((button) => {
      const active = Number(button.dataset.recommendationStep) === step;
      button.setAttribute('aria-current', active ? 'step' : 'false');
      button.setAttribute('aria-selected', active ? 'true' : 'false');
      button.tabIndex = active ? 0 : -1;
    });
    recommendationTabPanels.forEach((panel) => {
      panel.hidden = Number(panel.dataset.recommendationPanel) !== step;
    });
    recommendationBackButton.hidden = step === 0;
    recommendationNextButton.hidden = step === recommendationTabButtons.length - 1;
    recommendationSubmitButton.hidden = step !== recommendationTabButtons.length - 1;
  }

  recommendationTabButtons.forEach((button) => {
    button.addEventListener('click', () => showRecommendationStep(Number(button.dataset.recommendationStep)));
  });
  recommendationBackButton.addEventListener('click', () => showRecommendationStep(recommendationCurrentStep - 1));
  recommendationNextButton.addEventListener('click', () => showRecommendationStep(recommendationCurrentStep + 1));
  function syncRecommendationUploadMode() {
    if (!recommendationUploadPanel || !recommendationUpload) return;
    const uploadSelected = recommendationUploadModes.some((input) => input.checked && input.value === 'upload');
    recommendationUploadPanel.hidden = !uploadSelected;
    recommendationUploadPanel.setAttribute('aria-hidden', String(recommendationUploadPanel.hidden));
    recommendationUpload.disabled = !uploadSelected;
  }
  recommendationUploadModes.forEach((input) => {
    input.addEventListener('change', syncRecommendationUploadMode);
  });
  showRecommendationStep(recommendationInitialStep);
  syncRecommendationUploadMode();

  const recommendationForm = document.querySelector('[data-recommendation-form]');
  let recommendationInvalidHandled = false;
  recommendationForm?.addEventListener('invalid', (event) => {
    if (recommendationInvalidHandled) return;
    recommendationInvalidHandled = true;
    window.setTimeout(() => { recommendationInvalidHandled = false; }, 0);
    const field = event.target;
    const panel = field.closest('[data-recommendation-panel]');
    if (panel) {
      const index = recommendationTabPanels.indexOf(panel);
      if (index !== -1) showRecommendationStep(index);
    }
    field.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }, true);

  const recommendationRows = document.querySelector('[data-recommendation-rows]');
  const recommendationColumns = @js($tableColumns);
  const recommendationRegionColumnIndex = @js($recommendationRegionColumnIndex);
  const recommendationUsesSultengRegions = @js($recommendationUsesSultengRegions);
  const recommendationRegions = @js($regions);
  const recommendationRegionCodes = @js($recommendationRegionCodes ?? []);
  const recommendationMappingRows = document.querySelector('[data-recommendation-mapping-rows]');
  const recommendationDefaultRegion = recommendationMappingRows?.dataset.defaultRegion ?? '';
  const recommendationMappingEmpty = document.querySelector('[data-recommendation-mapping-empty]');
  const recommendationMappingError = document.querySelector('[data-recommendation-mapping-error]');
  const recommendationChartColumn = document.querySelector('[data-recommendation-chart-column]');
  const recommendationChartLabelColumn = document.querySelector('[data-recommendation-chart-label-column]');
  const recommendationChart = document.querySelector('[data-recommendation-chart]');
  const recommendationChartEmpty = document.querySelector('[data-recommendation-chart-empty]');
  const recommendationChartLegend = document.querySelector('[data-recommendation-chart-legend]');
  const recommendationChartButtons = [...document.querySelectorAll('[data-recommendation-chart-type]')];
  const recommendationChartTypeValue = document.querySelector('[data-recommendation-chart-type-value]');
  const recommendationChartLabelValue = document.querySelector('[data-recommendation-chart-label-value]');
  const recommendationChartColumnValue = document.querySelector('[data-recommendation-chart-column-value]');
  const recommendationRowTemplate = document.querySelector('[data-recommendation-row-template]');
  const recommendationImportError = document.querySelector('[data-recommendation-import-error]');
  let recommendationChartType = ['bar', 'line', 'donut'].includes(recommendationChartTypeValue?.value)
    ? recommendationChartTypeValue.value
    : 'bar';
  let recommendationChartLabelTouched = Boolean(recommendationChartLabelValue?.value);
  let recommendationChartValueTouched = Boolean(recommendationChartColumnValue?.value);

  function normalizeRecommendationRegion(value) {
    return String(value ?? '')
      .toLocaleLowerCase('id')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/^(kabupaten|kab\.|kota)\s*/i, '')
      .replace(/[^a-z0-9]/g, '');
  }

  function recommendationColumnField(row, columnIndex) {
    return row.querySelector(`[data-recommendation-column="${columnIndex}"]`);
  }

  function parseRecommendationNumber(value) {
    const raw = String(value ?? '').trim().replace(/\s/g, '');
    if (raw === '') return null;
    const comma = raw.lastIndexOf(',');
    const period = raw.lastIndexOf('.');
    let normalized = raw;
    if (comma >= 0 && period >= 0) {
      normalized = comma > period
        ? raw.replace(/\./g, '').replace(',', '.')
        : raw.replace(/,/g, '');
    } else if (comma >= 0) {
      normalized = raw.replace(',', '.');
    } else if (/^-?\d{1,3}(\.\d{3})+$/.test(raw)) {
      normalized = raw.replace(/\./g, '');
    }
    const number = Number(normalized);
    return Number.isFinite(number) ? number : null;
  }

  function updateRecommendationMapping() {
    if (!recommendationMappingRows || !recommendationMappingEmpty || !recommendationMappingError) return;
    recommendationMappingRows.replaceChildren();
    recommendationMappingError.hidden = true;

    let rowsWithData = 0;
    [...recommendationRows.rows].forEach((row, rowIndex) => {
      const regionField = recommendationRegionColumnIndex === null
        ? null
        : recommendationColumnField(row, recommendationRegionColumnIndex);
      const dataFields = [...row.querySelectorAll('[data-recommendation-value]')]
        .filter((input) => recommendationRegionColumnIndex === null
          || Number(input.dataset.recommendationColumn) !== recommendationRegionColumnIndex);
      const hasData = dataFields.some((input) => input.value.trim() !== '');
      if (!hasData) return;

      rowsWithData += 1;
      const tr = document.createElement('tr');
      const sourceCell = document.createElement('td');
      sourceCell.textContent = regionField?.value.trim() || `Baris ${rowIndex + 1}`;
      const targetCell = document.createElement('td');
      const select = document.createElement('select');
      select.setAttribute('aria-label', `Pemetaan wilayah baris ${rowIndex + 1}`);
      select.append(new Option('Pilih wilayah tujuan', ''));
      recommendationRegions.forEach((region) => select.append(new Option(region, region)));

      const sourceName = normalizeRecommendationRegion(regionField?.value);
      const exactRegion = recommendationRegions.find(
        (region) => normalizeRecommendationRegion(region) === sourceName,
      );
      const savedRegion = recommendationRegionColumnIndex === null
        ? (row.dataset.mappedRegion || recommendationDefaultRegion)
        : exactRegion;
      select.value = recommendationRegions.includes(savedRegion) ? savedRegion : '';
      if (regionField?.value && recommendationRegions.includes(regionField.value)) {
        select.value = regionField.value;
      }
      if (recommendationUsesSultengRegions) select.disabled = true;
      const mappingInput = document.createElement('input');
      mappingInput.type = 'hidden';
      mappingInput.name = `region_mapping[${rowIndex}]`;
      mappingInput.value = select.value;

      const codeCell = document.createElement('td');
      const statusCell = document.createElement('td');
      const status = document.createElement('span');
      status.className = `entry-mapping-status ${select.value ? 'is-match' : 'is-review'}`;
      status.textContent = select.value ? '● Cocok pasti' : '● Perlu dipilih';
      codeCell.textContent = select.value ? recommendationRegionCodes[select.value] ?? '—' : '—';

      select.addEventListener('change', () => {
        if (regionField && !regionField.hasAttribute('readonly') && regionField.type !== 'hidden') {
          regionField.value = select.value;
        } else if (recommendationRegionColumnIndex === null) {
          row.dataset.mappedRegion = select.value;
        }
        mappingInput.value = select.value;
        sourceCell.textContent = regionField?.value.trim() || `Baris ${rowIndex + 1}`;
        codeCell.textContent = select.value ? recommendationRegionCodes[select.value] ?? '—' : '—';
        status.className = `entry-mapping-status ${select.value ? 'is-match' : 'is-review'}`;
        status.textContent = select.value ? '● Dipetakan' : '● Perlu dipilih';
        updateRecommendationChart();
      });

      targetCell.append(select, mappingInput);
      statusCell.append(status);
      tr.append(sourceCell, targetCell, codeCell, statusCell);
      recommendationMappingRows.append(tr);
    });

    recommendationMappingEmpty.hidden = rowsWithData > 0;
    recommendationMappingEmpty.textContent = 'Isi baris data pada langkah pertama untuk melihat pemetaan wilayah.';
  }

  function recommendationSvgElement(name, attributes = {}) {
    const element = document.createElementNS('http://www.w3.org/2000/svg', name);
    Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, String(value)));
    return element;
  }

  function recommendationChartColumns() {
    return recommendationColumns
      .map((column, columnIndex) => ({ column, columnIndex }))
      .filter(({ columnIndex }) => columnIndex !== recommendationRegionColumnIndex);
  }

  function recommendationChartColumnValues(columnIndex) {
    return [...recommendationRows.rows]
      .map((row) => recommendationColumnField(row, columnIndex)?.value.trim() ?? '')
      .filter((value) => value !== '');
  }

  function syncRecommendationChartDefaults() {
    const columns = recommendationChartColumns();
    const numericColumns = columns.filter(({ columnIndex }) => recommendationChartColumnValues(columnIndex)
      .some((value) => parseRecommendationNumber(value) !== null));
    const textColumns = columns.filter(({ columnIndex }) => recommendationChartColumnValues(columnIndex)
      .some((value) => parseRecommendationNumber(value) === null));

    if (!recommendationChartValueTouched && numericColumns.length > 0
      && !numericColumns.some(({ columnIndex }) => String(columnIndex) === recommendationChartColumn.value)) {
      const nextValueColumn = numericColumns.find(({ columnIndex }) => String(columnIndex) !== recommendationChartLabelColumn.value)
        ?? numericColumns[0];
      recommendationChartColumn.value = String(nextValueColumn.columnIndex);
    }

    if (!recommendationChartLabelTouched && textColumns.length > 0) {
      const nextLabelColumn = textColumns.find(({ columnIndex }) => String(columnIndex) !== recommendationChartColumn.value);
      if (nextLabelColumn) recommendationChartLabelColumn.value = String(nextLabelColumn.columnIndex);
    }

    if (recommendationChartLabelColumn.value !== 'region'
      && recommendationChartLabelColumn.value === recommendationChartColumn.value) {
      const nextValueColumn = numericColumns.find(({ columnIndex }) => String(columnIndex) !== recommendationChartLabelColumn.value)
        ?? columns.find(({ columnIndex }) => String(columnIndex) !== recommendationChartLabelColumn.value);
      if (!recommendationChartLabelTouched) {
        recommendationChartLabelColumn.value = 'region';
      } else if (!recommendationChartValueTouched && nextValueColumn) {
        recommendationChartColumn.value = String(nextValueColumn.columnIndex);
      } else {
        recommendationChartColumn.value = '';
      }
    }
  }

  function appendRecommendationChartLegend(entries, colors, total = null) {
    entries.forEach((entry, index) => {
      const item = document.createElement('li');
      const swatch = document.createElement('span');
      swatch.className = 'entry-recommendation-chart-swatch';
      swatch.style.backgroundColor = colors[index % colors.length];
      const label = document.createElement('span');
      const share = total === null ? '' : ` (${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(entry.value / total * 100)}%)`;
      label.textContent = `${entry.label}: ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(entry.value)}${share}`;
      item.append(swatch, label);
      recommendationChartLegend.append(item);
    });
  }

  function updateRecommendationChart() {
    if (!recommendationChart || !recommendationChartColumn || !recommendationChartLabelColumn) return;
    syncRecommendationChartDefaults();
    if (recommendationChartTypeValue) recommendationChartTypeValue.value = recommendationChartType;
    if (recommendationChartLabelValue) recommendationChartLabelValue.value = recommendationChartLabelColumn.value;
    if (recommendationChartColumnValue) recommendationChartColumnValue.value = recommendationChartColumn.value;
    recommendationChart.replaceChildren();
    recommendationChartLegend.replaceChildren();
    const entries = [...recommendationRows.rows].map((row, rowIndex) => {
      const selectedLabel = recommendationChartLabelColumn.value;
      const label = selectedLabel === 'region'
        ? recommendationRegionColumnIndex === null
          ? row.dataset.mappedRegion || `Baris ${rowIndex + 1}`
          : recommendationColumnField(row, recommendationRegionColumnIndex)?.value.trim() || `Baris ${rowIndex + 1}`
        : recommendationColumnField(row, Number(selectedLabel))?.value.trim()
          || (recommendationRegionColumnIndex === null
            ? row.dataset.mappedRegion || `Baris ${rowIndex + 1}`
            : recommendationColumnField(row, recommendationRegionColumnIndex)?.value.trim() || `Baris ${rowIndex + 1}`);
      const raw = recommendationColumnField(row, Number(recommendationChartColumn.value))?.value.trim() ?? '';
      return { label, value: parseRecommendationNumber(raw) };
    }).filter((entry) => entry.value !== null);

    if (entries.length === 0) {
      recommendationChartEmpty.hidden = false;
      recommendationChartEmpty.textContent = recommendationChartColumn.value === ''
        ? 'Pilih kolom angka untuk menampilkan visualisasi.'
        : `Isi nilai angka pada kolom "${recommendationColumns[Number(recommendationChartColumn.value)]}" untuk menampilkan visualisasi.`;
      return;
    }

    recommendationChartEmpty.hidden = true;
    const width = 900, height = 360, left = 66, right = 24, top = 24, bottom = 76;
    const plotWidth = width - left - right, plotHeight = height - top - bottom;
    const min = Math.min(0, ...entries.map((entry) => entry.value));
    const max = Math.max(0, ...entries.map((entry) => entry.value));
    const range = max - min || 1;
    const zeroY = top + (max / range) * plotHeight;
    const y = (value) => top + ((max - value) / range) * plotHeight;
    const formatValue = (value) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(value);
    const colors = ['#2864e8', '#13a89e', '#f59e0b', '#e85d75', '#805ad5', '#20a464', '#f97316', '#0891b2', '#a855f7', '#64748b', '#dc2626', '#65a30d', '#0f766e'];

    if (recommendationChartType === 'donut') {
      const positiveEntries = entries.filter((entry) => entry.value >= 0);
      const total = positiveEntries.reduce((sum, entry) => sum + entry.value, 0);
      if (total <= 0) {
        recommendationChartEmpty.hidden = false;
        recommendationChartEmpty.textContent = 'Grafik donat memerlukan nilai total lebih dari nol.';
        return;
      }
      const radius = 92, circumference = 2 * Math.PI * radius;
      let offset = 0;
      positiveEntries.forEach((entry, index) => {
        if (entry.value <= 0) return;
        const length = entry.value / total * circumference;
        recommendationChart.append(recommendationSvgElement('circle', {
          cx: 450, cy: 170, r: radius, fill: 'none', stroke: colors[index % colors.length],
          'stroke-width': 38, 'stroke-dasharray': `${length} ${circumference - length}`,
          'stroke-dashoffset': -offset, transform: 'rotate(-90 450 170)',
        }));
        offset += length;
      });
      const totalText = recommendationSvgElement('text', { x: 450, y: 166, 'text-anchor': 'middle', class: 'chart-value' });
      totalText.textContent = formatValue(total);
      recommendationChart.append(totalText);
      const labelText = recommendationSvgElement('text', { x: 450, y: 187, 'text-anchor': 'middle' });
      labelText.textContent = 'Total';
      recommendationChart.append(labelText);
      appendRecommendationChartLegend(positiveEntries, colors, total);
      return;
    }

    for (let tick = 0; tick <= 4; tick += 1) {
      const position = top + plotHeight * tick / 4;
      const tickValue = max - range * tick / 4;
      recommendationChart.append(recommendationSvgElement('line', {
        x1: left, y1: position, x2: width - right, y2: position, class: 'chart-grid',
      }));
      const tickLabel = recommendationSvgElement('text', { x: left - 8, y: position + 4, 'text-anchor': 'end' });
      tickLabel.textContent = formatValue(tickValue);
      recommendationChart.append(tickLabel);
    }
    recommendationChart.append(recommendationSvgElement('line', {
      x1: left, y1: zeroY, x2: width - right, y2: zeroY, class: 'chart-axis',
    }));

    const slot = plotWidth / entries.length;
    const x = (index) => left + slot * index + slot / 2;

    if (recommendationChartType === 'line' && entries.length > 1) {
      recommendationChart.append(recommendationSvgElement('path', {
      d: entries.map((entry, index) => `${index === 0 ? 'M' : 'L'} ${x(index)} ${y(entry.value)}`).join(' '),
      class: 'chart-line',
      }));
    }
    entries.forEach((entry, index) => {
      const cx = x(index);
      const valueY = y(entry.value);
      if (recommendationChartType === 'bar') {
      const bar = recommendationSvgElement('rect', {
        x: cx - Math.min(44, slot * 0.64) / 2,
        y: Math.min(valueY, zeroY),
        width: Math.min(44, slot * 0.64),
        height: Math.max(1, Math.abs(zeroY - valueY)),
        rx: 3,
        class: 'chart-bar',
      });
      const title = recommendationSvgElement('title');
      title.textContent = `${entry.label}: ${formatValue(entry.value)}`;
      bar.append(title);
      recommendationChart.append(bar);
      } else {
      recommendationChart.append(recommendationSvgElement('circle', {
        cx, cy: valueY, r: 6, class: 'chart-point',
      }));
      }
      const valueLabel = recommendationSvgElement('text', {
      x: cx, y: entry.value < 0 ? valueY + 18 : valueY - 10, 'text-anchor': 'middle', class: 'chart-value',
      });
      valueLabel.textContent = formatValue(entry.value);
      recommendationChart.append(valueLabel);
      const longLabel = entry.label.length > 12;
      const labelY = height - bottom + (longLabel ? 24 : 18);
      const label = recommendationSvgElement('text', {
      x: cx + (longLabel ? 8 : 0),
      y: labelY,
      transform: longLabel ? `rotate(-35 ${cx + 8} ${labelY})` : '',
      'text-anchor': longLabel ? 'end' : 'middle',
      });
      label.textContent = entry.label.length > 28 ? `${entry.label.slice(0, 25)}…` : entry.label;
      recommendationChart.append(label);
    });
    appendRecommendationChartLegend(entries, colors);
  }

  if (recommendationChartColumn && recommendationChartLabelColumn && recommendationChartButtons.length > 0) {
    const chartColumns = recommendationChartColumns();
    recommendationChartLabelColumn.append(new Option('Wilayah tujuan / nomor baris', 'region'));
    recommendationChartColumn.append(new Option('Pilih kolom angka', ''));
    chartColumns.forEach(({ column, columnIndex }) => {
      recommendationChartLabelColumn.append(new Option(column, String(columnIndex)));
      recommendationChartColumn.append(new Option(column, String(columnIndex)));
    });
    const savedValueColumn = recommendationChartColumnValue?.value;
    const savedLabelColumn = recommendationChartLabelValue?.value;
    const populatedChartColumns = chartColumns.filter(({ columnIndex }) => recommendationChartColumnValues(columnIndex).length > 0);
    const numericChartColumn = populatedChartColumns.find(({ columnIndex }) => recommendationChartColumnValues(columnIndex)
      .some((value) => parseRecommendationNumber(value) !== null));
    const labelChartColumn = populatedChartColumns.find(({ columnIndex }) => recommendationChartColumnValues(columnIndex)
      .some((value) => parseRecommendationNumber(value) === null));
    const firstChartColumn = chartColumns[0];
    const secondChartColumn = chartColumns.find(({ columnIndex }) => columnIndex !== firstChartColumn?.columnIndex);
    recommendationChartColumn.value = savedValueColumn && chartColumns.some(({ columnIndex }) => String(columnIndex) === savedValueColumn)
      ? savedValueColumn
      : String(numericChartColumn?.columnIndex ?? secondChartColumn?.columnIndex ?? firstChartColumn?.columnIndex ?? '');
    recommendationChartLabelColumn.value = savedLabelColumn === 'region' || chartColumns.some(({ columnIndex }) => String(columnIndex) === savedLabelColumn)
      ? savedLabelColumn
      : String(labelChartColumn && labelChartColumn.columnIndex !== Number(recommendationChartColumn.value)
      ? labelChartColumn.columnIndex
      : firstChartColumn && firstChartColumn.columnIndex !== Number(recommendationChartColumn.value)
      ? firstChartColumn.columnIndex
      : 'region');
    recommendationChartButtons.forEach((button) => {
      button.setAttribute('aria-pressed', String(button.dataset.recommendationChartType === recommendationChartType));
    });
    recommendationChartColumn.addEventListener('change', () => {
      recommendationChartValueTouched = true;
      if (recommendationChartColumn.value !== '' && recommendationChartColumn.value === recommendationChartLabelColumn.value) {
      recommendationChartLabelColumn.value = 'region';
      }
      updateRecommendationChart();
    });
    recommendationChartLabelColumn.addEventListener('change', () => {
      recommendationChartLabelTouched = true;
      if (recommendationChartLabelColumn.value !== 'region'
      && recommendationChartLabelColumn.value === recommendationChartColumn.value) {
      recommendationChartColumn.value = chartColumns
        .find(({ columnIndex }) => String(columnIndex) !== recommendationChartLabelColumn.value)?.columnIndex?.toString() ?? '';
      }
      updateRecommendationChart();
    });
    recommendationChartButtons.forEach((button) => button.addEventListener('click', () => {
      recommendationChartType = button.dataset.recommendationChartType;
      recommendationChartButtons.forEach((option) => option.setAttribute('aria-pressed', String(option === button)));
      updateRecommendationChart();
    }));
  }
  recommendationRows.addEventListener('input', () => {
    updateRecommendationMapping();
    updateRecommendationChart();
  });
  recommendationNextButton.addEventListener('click', (event) => {
    if (!recommendationMappingRows || !recommendationMappingError) return;
    const selects = [...recommendationMappingRows.querySelectorAll('select')];
    const hasMissingMapping = selects.some((select) => !select.value);
    if (hasMissingMapping && recommendationCurrentStep === 0) {
      event.stopImmediatePropagation();
      recommendationMappingError.hidden = false;
      showRecommendationStep(1);
      selects.find((select) => !select.value)?.focus();
    } else if (hasMissingMapping && recommendationCurrentStep === 1) {
      event.stopImmediatePropagation();
      recommendationMappingError.hidden = false;
      selects.find((select) => !select.value)?.focus();
    }
  }, true);

  function reindexRecommendationRows() {
    [...recommendationRows.rows].forEach((row, rowIndex) => {
      row.querySelector('[data-row-number]').textContent = String(rowIndex + 1);
      row.querySelectorAll('[data-recommendation-value]').forEach((input) => {
        const columnIndex = [...row.cells].indexOf(input.closest('td')) - 1;
        input.name = `custom_values[${rowIndex}][${columnIndex}]`;
        input.setAttribute('aria-label', `${recommendationColumns[columnIndex]} baris ${rowIndex + 1}`);
      });
    });
  }

  function appendRecommendationRow() {
    if (!recommendationRowTemplate || recommendationRows.rows.length >= 100) return;
    recommendationRows.append(recommendationRowTemplate.content.cloneNode(true));
    reindexRecommendationRows();
    updateRecommendationMapping();
    updateRecommendationChart();
  }

  function addRowWhenLastIsComplete() {
    if (recommendationUsesSultengRegions) return;
    const lastRow = recommendationRows.rows[recommendationRows.rows.length - 1];
    const inputs = [...lastRow.querySelectorAll('[data-recommendation-value]')];
    if (inputs.length > 0 && inputs.every((input) => input.value.trim() !== '')) {
      appendRecommendationRow();
    }
  }

  recommendationRows.addEventListener('input', addRowWhenLastIsComplete);

  recommendationRows.addEventListener('click', (event) => {
    const removeButton = event.target.closest('[data-remove-recommendation-row]');
    if (!removeButton || recommendationUsesSultengRegions) return;
    removeButton.closest('tr').remove();
    reindexRecommendationRows();
    addRowWhenLastIsComplete();
    updateRecommendationMapping();
    updateRecommendationChart();
  });

  recommendationUpload?.addEventListener('recommendation-table-import', (event) => {
    recommendationImportError.hidden = true;
    const recommendationImportSuccess = document.querySelector('[data-recommendation-import-success]');
    const imported = event.detail.rows;
    if (!recommendationUsesSultengRegions) recommendationRows.replaceChildren();
    imported.forEach((values, rowIndex) => {
      if (!recommendationUsesSultengRegions) appendRecommendationRow();
      const row = recommendationUsesSultengRegions
        ? recommendationRows.rows[rowIndex]
        : recommendationRows.rows[recommendationRows.rows.length - 1];
      values.forEach((value, columnIndex) => {
        const regionInput = row.querySelector('[data-recommendation-region]');
        if (regionInput && columnIndex === recommendationRegionColumnIndex) {
          regionInput.value = value;
          return;
        }
        const inputIndex = columnIndex - (regionInput && columnIndex > recommendationRegionColumnIndex ? 1 : 0);
        const input = row.querySelectorAll('[data-recommendation-value]')[inputIndex];
        if (input) input.value = value;
      });
    });
    if (!recommendationUsesSultengRegions) appendRecommendationRow();
    reindexRecommendationRows();
    updateRecommendationMapping();
    updateRecommendationChart();
    if (recommendationImportSuccess) {
      recommendationImportSuccess.textContent = `${imported.length} baris data berhasil dimuat ke tabel.`;
      recommendationImportSuccess.hidden = false;
    }
    showRecommendationStep(0);
  });

  reindexRecommendationRows();
  updateRecommendationMapping();
  updateRecommendationChart();
</script>
@endif
@if ($task->collectionPeriod->dataMaster->type === 'indicator_table' && $showForm && $tableColumns === [])
<script nonce="{{ $cspNonce }}">
  const wizard = document.querySelector('[data-entry-wizard]');
  const wizardSteps = [...document.querySelectorAll('[data-wizard-step]')];
  const wizardPanels = [...document.querySelectorAll('[data-wizard-panel]')];
  const inputModes = [...document.querySelectorAll('input[name="input_mode"]')];
  const modePanels = [...document.querySelectorAll('[data-entry-panel]')];
  const templateInput = document.getElementById('entry-template');
  const backButton = document.querySelector('[data-wizard-back]');
  const nextButton = document.querySelector('[data-wizard-next]');
  const submitButton = document.querySelector('[data-wizard-submit]');
  const chartRegions = @js($regions);
  const historicalYears = @js($historicalYears);
  const historicalValues = @js($historicalValues);
  const chartTypes = [...document.querySelectorAll('[data-chart-type]')];
  const chartSvg = document.querySelector('[data-visualization-chart]');
  const chartLegend = document.querySelector('[data-chart-legend]');
  const chartEmpty = document.querySelector('[data-chart-empty]');
  const chartNote = document.querySelector('[data-chart-note]');
  const currentYear = Number(wizard.dataset.currentYear);
  const chartColors = ['#2864e8', '#13a89e', '#f59e0b', '#e85d75', '#805ad5', '#20a464', '#f97316', '#0891b2', '#a855f7', '#64748b', '#dc2626', '#65a30d', '#0f766e'];
  const chartTypeInput = document.getElementById('entry-chart-type');
  let selectedChartType = ['line', 'bar', 'donut'].includes(chartTypeInput.value)
    ? chartTypeInput.value
    : 'line';
  let currentStep = Number(wizard.dataset.initialStep || 0);

  function updateInputMode() {
    const selectedMode = document.querySelector('input[name="input_mode"]:checked')?.value ?? 'grid';
    modePanels.forEach((panel) => {
      panel.hidden = panel.dataset.entryPanel === 'template' && selectedMode !== 'template';
    });
    if (templateInput) templateInput.required = selectedMode === 'template';
  }

  function svgElement(name, attributes = {}) {
    const element = document.createElementNS('http://www.w3.org/2000/svg', name);
    Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, String(value)));
    return element;
  }

  function formatChartValue(value) {
    return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(value);
  }

  function currentRegionValues() {
    const inputs = [...document.querySelectorAll('input[name^="values["]')];
    return Object.fromEntries(chartRegions.map((region, index) => {
      const raw = inputs.find((input) => input.name === `values[${index}]`)?.value ?? '';
      const value = Number(String(raw).trim().replace(',', '.'));
      return [region, raw.trim() !== '' && Number.isFinite(value) ? value : null];
    }));
  }

  function yearSeries(values) {
    const allYears = [...historicalYears.map(Number), currentYear];
    return allYears.map((year) => {
      const source = year === currentYear ? values : historicalValues[String(year)] ?? historicalValues[year] ?? {};
      const entries = chartRegions
        .map((region) => source[region])
        .filter((value) => value !== null && value !== undefined && String(value).trim() !== '')
        .map(Number)
        .filter(Number.isFinite);
      return { year, total: entries.reduce((sum, value) => sum + value, 0), count: entries.length };
    }).filter((entry) => entry.count > 0);
  }

  function renderLineChart(series) {
    if (series.length === 0) return false;
    const width = 900, height = 340, left = 72, right = 34, top = 38, bottom = 66;
    const plotWidth = width - left - right, plotHeight = height - top - bottom;
    const values = series.map((entry) => entry.total);
    const min = Math.min(0, ...values), max = Math.max(0, ...values);
    const range = max - min || 1;
    const y = (value) => top + ((max - value) / range) * plotHeight;
    const x = (index) => series.length === 1 ? left + plotWidth / 2 : left + (index / (series.length - 1)) * plotWidth;

    for (let tick = 0; tick <= 4; tick += 1) {
      const value = max - (range * tick) / 4;
      const position = top + (plotHeight * tick) / 4;
      chartSvg.append(svgElement('line', { x1: left, y1: position, x2: width - right, y2: position, class: 'chart-grid' }));
      const label = svgElement('text', { x: left - 10, y: position + 4, 'text-anchor': 'end' });
      label.textContent = formatChartValue(value);
      chartSvg.append(label);
    }
    chartSvg.append(svgElement('line', { x1: left, y1: top, x2: left, y2: height - bottom, class: 'chart-axis' }));
    chartSvg.append(svgElement('line', { x1: left, y1: y(0), x2: width - right, y2: y(0), class: 'chart-axis' }));

    if (series.length > 1) {
      const path = series.map((entry, index) => `${index === 0 ? 'M' : 'L'} ${x(index)} ${y(entry.total)}`).join(' ');
      chartSvg.append(svgElement('path', { d: path, class: 'chart-line' }));
    }
    series.forEach((entry, index) => {
      const cx = x(index), cy = y(entry.total);
      chartSvg.append(svgElement('circle', { cx, cy, r: 7, class: 'chart-point' }));
      const value = svgElement('text', { x: cx, y: cy - 16, 'text-anchor': 'middle', class: 'chart-value' });
      value.textContent = formatChartValue(entry.total);
      chartSvg.append(value);
      const year = svgElement('text', { x: cx, y: height - 25, 'text-anchor': 'middle' });
      year.textContent = String(entry.year);
      chartSvg.append(year);
    });
    chartNote.textContent = 'Tren menjumlahkan nilai yang tersedia untuk setiap tahun. Wilayah tanpa nilai tidak dihitung.';
    return true;
  }

  function renderBarChart(values) {
    const entries = chartRegions.map((region) => ({ region, value: values[region] })).filter((entry) => entry.value !== null);
    if (entries.length === 0) return false;
    const width = 900, height = 380, left = 42, right = 20, top = 25, bottom = 116;
    const plotWidth = width - left - right, plotHeight = height - top - bottom;
    const min = Math.min(0, ...entries.map((entry) => entry.value));
    const max = Math.max(0, ...entries.map((entry) => entry.value));
    const range = max - min || 1;
    const y = (value) => top + ((max - value) / range) * plotHeight;
    const zero = y(0), slot = plotWidth / entries.length, barWidth = Math.min(48, slot * 0.68);

    for (let tick = 0; tick <= 4; tick += 1) {
      const value = max - (range * tick) / 4;
      const position = top + (plotHeight * tick) / 4;
      chartSvg.append(svgElement('line', { x1: left, y1: position, x2: width - right, y2: position, class: 'chart-grid' }));
      const label = svgElement('text', { x: left - 8, y: position + 4, 'text-anchor': 'end' });
      label.textContent = formatChartValue(value);
      chartSvg.append(label);
    }
    chartSvg.append(svgElement('line', { x1: left, y1: zero, x2: width - right, y2: zero, class: 'chart-axis' }));
    entries.forEach((entry, index) => {
      const cx = left + slot * index + slot / 2;
      const valueY = y(entry.value);
      const bar = svgElement('rect', {
        x: cx - barWidth / 2,
        y: Math.min(valueY, zero),
        width: barWidth,
        height: Math.max(1, Math.abs(zero - valueY)),
        rx: 3,
        class: 'chart-bar',
      });
      const title = svgElement('title');
      title.textContent = `${entry.region}: ${formatChartValue(entry.value)}`;
      bar.append(title);
      chartSvg.append(bar);
      const label = svgElement('text', {
        x: cx + 10,
        y: height - bottom + 14,
        transform: `rotate(-42 ${cx + 10} ${height - bottom + 14})`,
        'text-anchor': 'end',
      });
      label.textContent = entry.region.replace(/^Kabupaten\s+/i, '').replace(/^Kota\s+/i, '');
      chartSvg.append(label);
    });
    chartNote.textContent = `Menampilkan ${entries.length} wilayah dengan nilai yang sudah diisi pada tahun ${currentYear}.`;
    return true;
  }

  function renderDonutChart(values) {
    const entries = chartRegions.map((region) => ({ region, value: values[region] })).filter((entry) => entry.value !== null && entry.value >= 0);
    const total = entries.reduce((sum, entry) => sum + entry.value, 0);
    if (total <= 0) return false;
    const radius = 82, circumference = 2 * Math.PI * radius;
    let offset = 0;
    entries.forEach((entry, index) => {
      if (entry.value === 0) return;
      const length = (entry.value / total) * circumference;
      chartSvg.append(svgElement('circle', {
        cx: 450,
        cy: 132,
        r: radius,
        fill: 'none',
        stroke: chartColors[index % chartColors.length],
        'stroke-width': 34,
        'stroke-dasharray': `${length} ${circumference - length}`,
        'stroke-dashoffset': -offset,
        transform: 'rotate(-90 450 132)',
      }));
      offset += length;
    });
    const center = svgElement('text', { x: 450, y: 127, 'text-anchor': 'middle', class: 'chart-value' });
    center.textContent = 'Total';
    chartSvg.append(center);
    const totalLabel = svgElement('text', { x: 450, y: 149, 'text-anchor': 'middle' });
    totalLabel.textContent = formatChartValue(total);
    chartSvg.append(totalLabel);

    entries.forEach((entry, index) => {
      const item = document.createElement('li');
      const swatch = document.createElement('span');
      swatch.className = 'entry-chart-swatch';
      swatch.style.backgroundColor = chartColors[index % chartColors.length];
      const text = document.createElement('span');
      const percent = total > 0 ? (entry.value / total) * 100 : 0;
      text.textContent = `${entry.region}: ${formatChartValue(entry.value)} (${formatChartValue(percent)}%)`;
      item.append(swatch, text);
      chartLegend.append(item);
    });
    chartNote.textContent = 'Proporsi dihitung dari nilai non-negatif yang sudah diisi pada tahun berjalan; wilayah bernilai negatif tidak disertakan.';
    return true;
  }

  function updateChart() {
    const values = currentRegionValues();
    chartSvg.replaceChildren();
    chartLegend.replaceChildren();
    chartEmpty.hidden = true;
    const hasData = selectedChartType === 'line'
      ? renderLineChart(yearSeries(values))
      : selectedChartType === 'bar'
        ? renderBarChart(values)
        : renderDonutChart(values);
    if (!hasData) {
      chartSvg.hidden = true;
      chartEmpty.hidden = false;
      chartEmpty.textContent = selectedChartType === 'line'
        ? 'Belum ada data pada periode berjalan atau dua periode sebelumnya.'
        : selectedChartType === 'bar'
          ? `Isi nilai wilayah pada tahun ${currentYear} untuk melihat grafik batang.`
          : `Isi nilai non-negatif lebih dari 0 pada tahun ${currentYear} untuk melihat proporsi.`;
      chartNote.textContent = '';
    } else {
      chartSvg.hidden = false;
    }
  }

  function showStep(index) {
    currentStep = Math.max(0, Math.min(index, wizardPanels.length - 1));
    wizardPanels.forEach((panel, panelIndex) => {
      panel.hidden = panelIndex !== currentStep;
    });
    wizardSteps.forEach((step, stepIndex) => {
      if (stepIndex === currentStep) {
        step.setAttribute('aria-current', 'step');
        step.setAttribute('aria-selected', 'true');
      } else {
        step.removeAttribute('aria-current');
        step.setAttribute('aria-selected', 'false');
      }
    });
    backButton.hidden = currentStep === 0;
    nextButton.hidden = currentStep === wizardPanels.length - 1;
    submitButton.hidden = currentStep !== wizardPanels.length - 1;
  }

  inputModes.forEach((input) => input.addEventListener('change', updateInputMode));
  document.querySelectorAll('input[name^="values["]').forEach((input) => {
    input.addEventListener('input', updateChart);
  });
  chartTypes.forEach((button) => button.addEventListener('click', () => {
    selectedChartType = button.dataset.chartType;
    chartTypeInput.value = selectedChartType;
    chartTypes.forEach((option) => option.setAttribute('aria-pressed', String(option === button)));
    chartSvg.setAttribute('viewBox', selectedChartType === 'bar' ? '0 0 900 380' : selectedChartType === 'donut' ? '0 0 900 264' : '0 0 900 340');
    updateChart();
  }));
  backButton.addEventListener('click', () => showStep(currentStep - 1));
  nextButton.addEventListener('click', () => {
    if (currentStep === 0) {
      const selectedMode = document.querySelector('input[name="input_mode"]:checked')?.value;
      if (selectedMode === 'template') {
        if (!templateInput.files?.length) {
          templateInput.reportValidity();
          return;
        }
        if (templateInput.dataset.importReady !== 'true') {
          const importError = document.getElementById('entry-import-error');
          if (importError.hidden) {
            importError.textContent = 'Tunggu sampai file selesai dibaca sebelum melanjutkan.';
            importError.hidden = false;
          }
          return;
        }
      }
      if (selectedMode === 'grid' && ![...document.querySelectorAll('input[name^="values["]')].some((input) => input.value.trim() !== '')) {
        document.querySelector('input[name^="values["]').focus();
        return;
      }
    }
    if (currentStep === 1 && !document.querySelector('input[name="mapping_confirmed"]').checked) {
      document.querySelector('input[name="mapping_confirmed"]').focus();
      return;
    }
    if (currentStep === 2) {
      updateChart();
      const hasAnyValue = [...document.querySelectorAll('input[name^="values["]')].some((input) => input.value.trim() !== '');
      if (!hasAnyValue) {
        const empty = document.querySelector('[data-chart-empty]');
        if (empty) {
          empty.hidden = false;
          empty.textContent = 'Isi nilai data terlebih dahulu untuk menampilkan visualisasi.';
        }
        document.querySelector('input[name^="values["]')?.focus();
        return;
      }
    }
    showStep(currentStep + 1);
  });
  wizardSteps.forEach((step, index) => step.addEventListener('click', () => {
    if (index <= currentStep) showStep(index);
  }));
  wizard.addEventListener('submit', (event) => {
    if (!document.querySelector('input[name="mapping_confirmed"]').checked) {
      event.preventDefault();
      showStep(1);
      document.querySelector('input[name="mapping_confirmed"]').focus();
    }
  });

  let invalidFieldHandled = false;
  wizard.addEventListener('invalid', (event) => {
    if (invalidFieldHandled) return;
    invalidFieldHandled = true;
    window.setTimeout(() => { invalidFieldHandled = false; }, 0);
    const field = event.target;
    const panel = field.closest('[data-wizard-panel]');
    if (panel) {
      const index = wizardPanels.indexOf(panel);
      if (index !== -1) showStep(index);
    }
    field.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }, true);

  chartTypes.forEach((button) =>
    button.setAttribute('aria-pressed', String(button.dataset.chartType === selectedChartType)),
  );
  chartTypeInput.value = selectedChartType;
  chartSvg.setAttribute('viewBox', selectedChartType === 'bar' ? '0 0 900 380' : selectedChartType === 'donut' ? '0 0 900 264' : '0 0 900 340');
  updateInputMode();
  updateChart();
  showStep(currentStep);
</script>
@endif
@endsection

@extends('layouts.app')

@section('title', $title.' — Satu Data Sulteng')

@section('styles')
@include('admin.partials.styles')
<style>
.admin-review{width:min(100% - 48px,1040px);margin:28px auto 48px;}
.admin-review-back{display:inline-flex;align-items:center;gap:7px;margin-bottom:12px;color:#155eef;font-size:13px;font-weight:600;text-decoration:none;}
.admin-review-back:hover{text-decoration:underline;}
.admin-review-heading{margin-bottom:18px;}
.admin-review-heading h1{margin:0;color:#344256;font-size:19px;}
.admin-review-heading p{margin:6px 0 0;color:#718096;font-size:12px;}
.admin-review-steps{display:flex;gap:7px;overflow-x:auto;margin-bottom:16px;padding-bottom:2px;}
.admin-review-step{flex:none;padding:7px 12px;border:0;border-radius:999px;background:#e7e7e7;color:#697586;font:inherit;font-size:11px;white-space:nowrap;cursor:pointer;}
.admin-review-step[aria-selected=true]{background:#2055ec;color:#fff;}
.admin-review-panel{display:grid;gap:14px;padding:18px;border:1px solid #e3eaf2;border-radius:10px;background:#fff;}
.admin-review-panel[hidden]{display:none;}
.admin-review-callout{margin:0;padding:12px 14px;border-radius:7px;background:#eef4ff;color:#344256;font-size:12px;line-height:1.55;}
.admin-review-decision-card{overflow:hidden;border:1px solid #e3eaf2;border-radius:9px;background:#fff;}
.admin-review-decision-heading{margin:10px 12px 0;padding:9px 10px;border-radius:6px;background:#eef4ff;color:#344256;font-size:12px;font-weight:700;}
.admin-review-decision-content{display:grid;gap:6px;padding:10px 13px 13px;color:#344256;font-size:11px;line-height:1.5;}
.admin-review-decision-content p{margin:0;}
.admin-review-subnote{margin:0;color:#718096;font-size:11px;line-height:1.5;}
.admin-review-table-wrap{overflow-x:auto;border:1px solid #e3eaf2;border-radius:7px;}
.admin-review-table{width:100%;border-collapse:collapse;font-size:11px;}
.admin-review-table th{padding:9px 10px;background:#eff4fa;color:#536072;text-align:left;white-space:nowrap;}
.admin-review-table td{padding:8px 10px;border-top:1px solid #e3eaf2;color:#526075;}
.admin-review-file{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:13px;border:1px solid #e3eaf2;border-radius:7px;background:#f8fafc;color:#344256;font-size:12px;}
.admin-review-file a{color:#155eef;font-weight:600;text-decoration:none;}
.admin-review-file a:hover{text-decoration:underline;}
.admin-review-metadata{width:100%;border-collapse:collapse;font-size:11px;}
.admin-review-metadata th,.admin-review-metadata td{padding:9px 11px;border-bottom:1px solid #e8edf3;text-align:left;}
.admin-review-metadata th{width:32%;background:#f8fafc;color:#536072;font-weight:600;}
.admin-review-metadata td{color:#526075;}
.admin-review-consent{display:flex;align-items:flex-start;gap:8px;color:#526075;font-size:11px;line-height:1.5;}
.admin-review-consent input{margin-top:2px;accent-color:#155eef;}
.admin-review-field{display:grid;gap:6px;}
.admin-review-field label{color:#344256;font-size:11px;font-weight:600;}
.admin-review-field textarea,.admin-review-field input{width:100%;min-height:38px;padding:9px 11px;border:1px solid #dfe7ef;border-radius:7px;color:#475569;font:inherit;font-size:12px;}
.admin-review-field textarea{min-height:76px;resize:vertical;}
.admin-review-error{color:#b42318;font-size:11px;}
.admin-review-actions{display:flex;justify-content:flex-end;align-items:center;gap:9px;flex-wrap:wrap;padding-top:4px;}
.admin-review-button{display:inline-flex;align-items:center;justify-content:center;min-height:36px;padding:0 14px;border:0;border-radius:7px;background:#155eef;color:#fff;font:inherit;font-size:11px;font-weight:600;text-decoration:none;cursor:pointer;}
.admin-review-button:hover{background:#084dcc;}
.admin-review-button.is-revision{background:#fff0f0;color:#c24141;}
.admin-review-button.is-revision:hover{background:#ffe2e2;}
.admin-review-button.is-secondary{border:1px solid #dfe7ef;background:#fff;color:#526075;}
.admin-review-button:disabled{opacity:.55;cursor:not-allowed;}
.admin-review-confirmation{width:min(420px,calc(100% - 32px));padding:0;overflow:hidden;border:0;border-radius:15px;background:#fff;color:#344256;box-shadow:0 18px 50px rgba(15,23,42,.22);}
.admin-review-confirmation::backdrop{background:rgba(31,41,55,.2);}
.admin-review-confirmation-header{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;background:#3f66e8;color:#fff;}
.admin-review-confirmation-header h2{margin:0;font-size:12px;font-weight:700;text-transform:lowercase;}
.admin-review-confirmation-close{display:grid;width:24px;height:24px;place-items:center;border:0;border-radius:50%;background:transparent;color:#fff;font-size:19px;line-height:1;cursor:pointer;}
.admin-review-confirmation-close:hover{background:rgba(255,255,255,.16);}
.admin-review-confirmation-stage[hidden]{display:none;}
.admin-review-confirmation-content{display:grid;gap:8px;padding:16px 18px 12px;font-size:12px;line-height:1.55;}
.admin-review-confirmation-content p{margin:0;}
.admin-review-confirmation-actions{display:flex;justify-content:center;gap:9px;padding:7px 16px 16px;}
.admin-review-confirmation-button{min-width:94px;min-height:34px;padding:0 14px;border:0;border-radius:7px;background:#155eef;color:#fff;font:inherit;font-size:11px;font-weight:600;cursor:pointer;}
.admin-review-confirmation-button.is-secondary{background:#fff0f0;color:#c24141;}
.admin-review-confirmation-button:hover{filter:brightness(.96);}
.admin-review-notice{margin:0;padding:11px 13px;border-radius:7px;background:#fff4d6;color:#805b00;font-size:12px;line-height:1.5;}
.admin-review-status{display:inline-block;padding:5px 10px;border-radius:999px;background:#fff4d6;color:#966800;font-size:10px;font-weight:700;}
.admin-review-chart-types{display:flex;flex-wrap:wrap;gap:7px;}
.admin-review-chart-type{padding:7px 12px;border:1px solid #dfe7ef;border-radius:7px;background:#fff;color:#526075;font:inherit;font-size:11px;cursor:pointer;}
.admin-review-chart-type[aria-pressed=true]{border-color:#2055ec;background:#2055ec;color:#fff;}
.admin-review-visual-series{display:grid;gap:9px;padding:12px;border:1px solid #e3eaf2;border-radius:7px;}
.admin-review-visual-series h3{margin:0;color:#344256;font-size:12px;}
.admin-review-chart-frame{overflow-x:auto;border:1px solid #e3eaf2;border-radius:7px;background:#fff;}
.admin-review-chart{display:block;width:100%;min-width:620px;height:auto;}
.admin-review-chart text{font-family:inherit;}
.admin-review-chart .chart-grid{stroke:#e8edf4;stroke-width:1;}
.admin-review-chart .chart-axis{stroke:#b9c4d2;stroke-width:1;}
.admin-review-chart .chart-line{fill:none;stroke:#3f66e8;stroke-linecap:round;stroke-linejoin:round;stroke-width:3;}
.admin-review-chart .chart-bar{fill:#3f66e8;}
.admin-review-chart .chart-bar.is-negative{fill:#d9485f;}
.admin-review-chart .chart-point{fill:#3f66e8;stroke:#fff;stroke-width:2;}
.admin-review-chart .chart-zero{stroke:#9aa8bb;stroke-width:1.5;}
.admin-review-chart-legend{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:7px;margin:0;padding:0;list-style:none;}
.admin-review-chart-legend li{display:flex;align-items:center;gap:6px;min-width:0;padding:6px 8px;border-radius:5px;background:#e8efff;color:#344256;font-size:10px;}
.admin-review-chart-legend span:last-child{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.admin-review-chart-swatch{width:9px;height:9px;flex:none;border-radius:2px;}
.admin-review-chart-empty{margin:0;color:#718096;font-size:11px;}
.admin-review-filter-row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}
.admin-review-filter-field{display:grid;gap:5px;}
.admin-review-filter-field label{color:#536072;font-size:10px;font-weight:600;}
.admin-review-filter-field select{width:100%;height:34px;padding:0 9px;border:1px solid #dfe7ef;border-radius:6px;background:#fff;color:#526075;font:inherit;font-size:11px;}
.admin-review-chart{width:900px;min-width:900px;height:300px;}
.admin-review-chart-legend i{width:9px;height:9px;flex:none;border-radius:50%;}
@media(max-width:640px){.admin-review{width:calc(100% - 24px);margin-top:18px;}.admin-review-panel{padding:13px;}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('admin.partials.navigation', ['activePage' => $activePage])
  <div class="admin-main">
    @include('admin.partials.topbar', ['title' => $title])
    <main class="admin-review" data-review-initial-step="{{ $errors->has('review_note') || $errors->has('revision_hours') || $errors->has('publication_choice') ? 3 : ($errors->has('revision_notes.metadata') || $errors->has('metadata_confirmed') ? 1 : ($errors->has('revision_notes.visualization') ? 2 : 0)) }}">
      <a class="admin-review-back" href="{{ route('admin.data-statistics.index') }}"><span aria-hidden="true">←</span> Data Statistik</a>
      <div class="admin-review-heading">
        <h1>{{ $dataMaster->name }}</h1>
        <p>{{ $task->organization->name }} · {{ $task->collectionPeriod->name }} · Kode {{ $dataMaster->code ?: '—' }} · Dikirim {{ $submission->submitted_at?->translatedFormat('d M Y, H:i') ?? '—' }}</p>
      </div>

      @include('shared.blockchain-status', ['chain' => $chain ?? null, 'verifyUrl' => route('admin.data-statistics.verify', $submission)])

      <nav class="admin-review-steps" role="tablist" aria-label="Tahapan tinjauan data">
        <button class="admin-review-step" id="admin-review-tab-0" type="button" role="tab" aria-controls="admin-review-panel-0" aria-selected="true" data-review-step="0">1. File / angka data</button>
        <button class="admin-review-step" id="admin-review-tab-1" type="button" role="tab" aria-controls="admin-review-panel-1" aria-selected="false" data-review-step="1">2. Metadata</button>
        <button class="admin-review-step" id="admin-review-tab-2" type="button" role="tab" aria-controls="admin-review-panel-2" aria-selected="false" data-review-step="2">3. Visualisasi</button>
        <button class="admin-review-step" id="admin-review-tab-3" type="button" role="tab" aria-controls="admin-review-panel-3" aria-selected="false" data-review-step="3">4. Keputusan</button>
      </nav>

      @if (!$submission->isPendingReview())
        <p class="admin-review-notice">Status kiriman: <span class="admin-review-status">{{ $submission->statusLabel() }}</span>. Tinjauan hanya dapat dilakukan saat kiriman menunggu tinjauan.</p>
      @endif

      <form method="POST" action="{{ route('admin.data-statistics.review', $submission) }}" data-admin-review-form>
        @csrf
        <input type="hidden" name="publication_choice" value="">
        <section class="admin-review-panel" id="admin-review-panel-0" role="tabpanel" aria-labelledby="admin-review-tab-0" data-review-panel="0">
          <p class="admin-review-callout">
            Periksa kelengkapan file atau angka data yang dikirim oleh {{ $task->organization->name }}.
            @if ($submission->table_data)
              Data yang diterima: {{ $submission->table_data['period'] ?? $task->collectionPeriod->name }}.
            @endif
          </p>
          @if ($submission->file_path)
            <div class="admin-review-file">
              <span>Berkas: {{ $submission->original_filename ?: 'Berkas kiriman' }}</span>
              <a href="{{ route('admin.data-statistics.download', $submission) }}">Unduh berkas</a>
            </div>
          @endif
          @if (!empty($submission->table_data['columns']) && !empty($submission->table_data['rows']))
            <div class="admin-review-table-wrap">
              <table class="admin-review-table">
                <thead>
                  <tr>
                    <th scope="col">No.</th>
                    @if (isset($submission->table_data['region_mapping']))
                      <th scope="col">Wilayah</th>
                    @endif
                    @foreach ($submission->table_data['columns'] as $column)
                      <th scope="col">{{ $column }}</th>
                    @endforeach
                  </tr>
                </thead>
                <tbody>
                  @foreach ($submission->table_data['rows'] as $rowIndex => $row)
                    <tr>
                      <td>{{ $rowIndex + 1 }}.</td>
                      @if (isset($submission->table_data['region_mapping']))
                        <td>{{ $submission->table_data['region_mapping'][$rowIndex] ?? '—' }}</td>
                      @endif
                      @foreach ($row as $value)
                        <td>{{ $value ?? '—' }}</td>
                      @endforeach
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @elseif (!empty($submission->table_data['values']))
            <div class="admin-review-table-wrap">
              <table class="admin-review-table">
                <thead><tr><th scope="col">No.</th><th scope="col">Wilayah</th><th scope="col">Nilai</th></tr></thead>
                <tbody>
                  @foreach ($submission->table_data['values'] as $row)
                    <tr><td>{{ $loop->iteration }}.</td><td>{{ $row['region'] ?? '—' }}</td><td>{{ $row['value'] ?? '—' }}</td></tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @elseif (!$submission->file_path)
            <p class="admin-review-subnote">Tidak ada tabel atau berkas terlampir pada kiriman ini.</p>
          @endif
          <div class="admin-review-field">
            <label for="admin-review-data-note">Catatan koreksi data/file (isi jika perlu revisi)</label>
            <textarea id="admin-review-data-note" name="revision_notes[data]" maxlength="2000" placeholder="Contoh: Periksa kembali nilai pada baris tertentu">{{ old('revision_notes.data') }}</textarea>
            @error('revision_notes.data') <span class="admin-review-error" role="alert">{{ $message }}</span> @enderror
          </div>
          <div class="admin-review-actions">
            @if ($submission->isPendingReview())
              <button class="admin-review-button is-revision" type="submit" name="decision" value="revision">Perlu Revisi</button>
            @endif
            <button class="admin-review-button" type="button" data-review-next>Sesuai</button>
          </div>
        </section>

        <section class="admin-review-panel" id="admin-review-panel-1" role="tabpanel" aria-labelledby="admin-review-tab-1" data-review-panel="1" hidden>
          <p class="admin-review-callout">Periksa deskripsi, cakupan wilayah, frekuensi, tahun data, dan sumber data yang disampaikan OPD.</p>
          <div class="admin-review-table-wrap">
            <table class="admin-review-metadata">
              <tbody>
                @foreach ([
                  'definition' => 'Deskripsi',
                  'unit' => 'Satuan',
                  'producer' => 'Produsen Data',
                  'coverage' => 'Cakupan Wilayah',
                  'frequency' => 'Frekuensi Pembaruan',
                  'data_year' => 'Tahun Data',
                  'source' => 'Sumber Data',
                  'proposal' => 'Usulan OPD',
                ] as $key => $label)
                  @if (!empty($submission->metadata[$key]))
                    <tr><th scope="row">{{ $label }}</th><td>{{ $submission->metadata[$key] }}</td></tr>
                  @endif
                @endforeach
                <tr><th scope="row">Hak Akses</th><td>{{ ['public' => 'Publik', 'shared' => 'Bagi Pakai', 'excluded' => 'Dikecualikan'][$dataMaster->access_level] ?? $dataMaster->access_level }}</td></tr>
              </tbody>
            </table>
          </div>
          @if (!empty($submission->metadata['proposal']))
            <label class="admin-review-consent">
              <input type="checkbox" name="metadata_confirmed" value="1" @checked(old('metadata_confirmed'))>
              <span>Saya telah memeriksa dan menyetujui usulan metadata ini.</span>
            </label>
            @error('metadata_confirmed') <span class="admin-review-error" role="alert">{{ $message }}</span> @enderror
          @endif
          <div class="admin-review-field">
            <label for="admin-review-metadata-note">Catatan koreksi metadata (isi jika perlu revisi)</label>
            <textarea id="admin-review-metadata-note" name="revision_notes[metadata]" maxlength="2000" placeholder="Catatan untuk deskripsi, cakupan, frekuensi, tahun data, sumber, atau metadata lainnya">{{ old('revision_notes.metadata') }}</textarea>
            @error('revision_notes.metadata') <span class="admin-review-error" role="alert">{{ $message }}</span> @enderror
          </div>
          <div class="admin-review-actions">
            @if ($submission->isPendingReview())
              <button class="admin-review-button is-revision" type="submit" name="decision" value="revision">Perlu Revisi</button>
            @endif
            <button class="admin-review-button is-secondary" type="button" data-review-previous>Kembali</button>
            <button class="admin-review-button" type="button" data-review-next>Sesuai</button>
          </div>
        </section>

        <section class="admin-review-panel" id="admin-review-panel-2" role="tabpanel" aria-labelledby="admin-review-tab-2" data-review-panel="2" hidden>
          @if ($isIndicatorTable && !empty($submission->table_data))
            @php
              $reviewTableData = $submission->table_data;
              $reviewColumns = $reviewTableData['columns'] ?? ['Wilayah', 'Nilai'];
              $reviewRows = $reviewTableData['rows'] ?? collect($reviewTableData['values'] ?? [])
                ->map(fn (array $row): array => [$row['region'] ?? null, $row['value'] ?? null])
                ->all();
              $reviewVisualization = $reviewTableData['visualization'] ?? [];
              $storedChartType = $submission->table_data['visualization']['chart_type']
                ?? $submission->table_data['chart_type']
                ?? null;
              $selectedChartType = $storedChartType !== null
                ? (['line' => 'Garis', 'bar' => 'Batang', 'donut' => 'Donat'][$storedChartType] ?? 'Batang')
                : null;
            @endphp
            <p class="admin-review-callout">Pratinjau memakai pengaturan kiriman OPD sebagai nilai awal. Admin dapat mengganti kolom dan jenis grafik seperti pada landing page.</p>
            <p class="admin-review-subnote">Periode: {{ $submission->table_data['period'] ?? $task->collectionPeriod->name }}
              @if ($selectedChartType)
                · Pilihan visualisasi OPD: {{ $selectedChartType }}
              @else
                · Grafik batang ditampilkan sebagai default untuk kiriman lama
              @endif
            </p>
            @if ($visualizationSeries !== [])
            <div class="admin-review-visual-series">
              <div class="admin-review-filter-row">
                <div class="admin-review-filter-field">
                  <label for="admin-review-label-column">Label</label>
                  <select id="admin-review-label-column">
                    <option value="region">Wilayah / Label</option>
                    @foreach ($reviewColumns as $columnIndex => $column)
                      <option value="{{ $columnIndex }}">{{ $column }}</option>
                    @endforeach
                  </select>
                  </div>
                <div class="admin-review-filter-field">
                  <label for="admin-review-value-column">Nilai</label>
                  <select id="admin-review-value-column">
                    @foreach ($reviewColumns as $columnIndex => $column)
                      <option value="{{ $columnIndex }}">{{ $column }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
              <div class="admin-review-chart-types" role="group" aria-label="Pilih jenis grafik">
                <button class="admin-review-chart-type" type="button" data-review-chart-type="bar" aria-pressed="false">Batang</button>
                <button class="admin-review-chart-type" type="button" data-review-chart-type="line" aria-pressed="false">Garis</button>
                <button class="admin-review-chart-type" type="button" data-review-chart-type="donut" aria-pressed="false">Donat</button>
              </div>
              <h3 data-review-chart-heading>{{ $visualizationSeries[0]['label'] }}</h3>
              <div class="admin-review-chart-frame">
                <svg class="admin-review-chart" id="admin-review-chart" viewBox="0 0 900 300" role="img" aria-label="Pratinjau visualisasi data" preserveAspectRatio="xMidYMid meet"></svg>
              </div>
              <ul class="admin-review-chart-legend" id="admin-review-chart-legend" aria-label="Keterangan grafik"></ul>
            </div>
            @else
              <p class="admin-review-subnote">Belum ada kolom angka yang dapat divisualisasikan pada data ini.</p>
            @endif
          @else
            <p class="admin-review-callout">Tidak ada konfigurasi visualisasi grafik untuk jenis kiriman ini.</p>
          @endif
          @if ($isIndicatorTable)
            <div class="admin-review-field">
              <label for="admin-review-visualization-note">Catatan koreksi visualisasi (isi jika perlu revisi)</label>
              <textarea id="admin-review-visualization-note" name="revision_notes[visualization]" maxlength="2000" placeholder="Contoh: Periksa jenis grafik atau label wilayah">{{ old('revision_notes.visualization') }}</textarea>
              @error('revision_notes.visualization') <span class="admin-review-error" role="alert">{{ $message }}</span> @enderror
            </div>
          @endif
          <div class="admin-review-actions">
            @if ($submission->isPendingReview())
              <button class="admin-review-button is-revision" type="submit" name="decision" value="revision">Perlu Revisi</button>
            @endif
            <button class="admin-review-button is-secondary" type="button" data-review-previous>Kembali</button>
            <button class="admin-review-button" type="button" data-review-next>Sesuai</button>
          </div>
        </section>

        <section class="admin-review-panel" id="admin-review-panel-3" role="tabpanel" aria-labelledby="admin-review-tab-3" data-review-panel="3" hidden>
          <div class="admin-review-decision-card">
            <h2 class="admin-review-decision-heading">Keputusan</h2>
            <div class="admin-review-decision-content">
              <p>Hak akses dari Data Induk: {{ ['public' => 'Publik', 'shared' => 'Bagi Pakai', 'excluded' => 'Dikecualikan'][$dataMaster->access_level] ?? $dataMaster->access_level }}.</p>
            </div>
          </div>
          @if ($submission->review_note)
            <p class="admin-review-subnote"><strong>Catatan tinjauan sebelumnya:</strong> {{ $submission->review_note }}</p>
          @endif
          @if ($submission->isPendingReview())
            <div class="admin-review-field">
              <label for="admin-review-final-note">Catatan untuk OPD jika dikembalikan</label>
              <textarea id="admin-review-final-note" name="review_note" maxlength="2000" placeholder="Isi catatan bila data dikembalikan untuk revisi">{{ old('review_note') }}</textarea>
              @error('review_note') <span class="admin-review-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="admin-review-field">
              <label for="admin-review-revision-hours">Batas waktu revisi (jam)</label>
              <input id="admin-review-revision-hours" type="number" name="revision_hours" min="1" max="720" value="{{ old('revision_hours', $defaultRevisionHours) }}">
              @error('revision_hours') <span class="admin-review-error" role="alert">{{ $message }}</span> @enderror
            </div>
            @error('revision_notes.data') <span class="admin-review-error" role="alert">{{ $message }}</span> @enderror
            @error('publication_choice') <span class="admin-review-error" role="alert">{{ $message }}</span> @enderror
            <div class="admin-review-actions">
              <button class="admin-review-button is-revision" type="submit" name="decision" value="revision">Kembalikan ke OPD</button>
              <button class="admin-review-button" type="submit" name="decision" value="approved">lanjut</button>
            </div>
          @endif
        </section>
      </form>
    </main>
  </div>
</div>
<dialog class="admin-review-confirmation" data-review-confirmation aria-labelledby="admin-review-confirmation-title" aria-describedby="admin-review-confirmation-message">
  <div class="admin-review-confirmation-header">
    <h2 id="admin-review-confirmation-title">Persetujuan Data Statistik</h2>
    <button class="admin-review-confirmation-close" type="button" aria-label="Tutup" data-review-confirmation-close>&times;</button>
  </div>
  <div class="admin-review-confirmation-stage" data-review-confirmation-step="check">
    <div class="admin-review-confirmation-content">
      <p id="admin-review-confirmation-message">Apakah Anda yakin seluruh data yang dikirimkan telah sesuai? Jika masih terdapat kesalahan, silakan klik <strong>Batal</strong> untuk memeriksa data. Jika sudah sesuai, klik <strong>Lanjut</strong> untuk menyimpan data.</p>
    </div>
    <div class="admin-review-confirmation-actions">
      <button class="admin-review-confirmation-button is-secondary" type="button" data-review-confirmation-close>Kembali</button>
      <button class="admin-review-confirmation-button" type="button" data-review-confirmation-submit data-review-confirmation-next>lanjut</button>
    </div>
  </div>
  <div class="admin-review-confirmation-stage" data-review-confirmation-step="publication" hidden>
    <div class="admin-review-confirmation-content" id="admin-review-publication-message">
      <p><strong>Publik</strong><br>Data statistik akan dipublikasikan dan dapat diakses serta diolah oleh masyarakat umum (PUBLIC).</p>
      <p><strong>Privat (untuk OPD)</strong><br>Data statistik hanya dapat diakses dan dilihat oleh OPD yang memiliki hak akses, sehingga tidak dapat diolah oleh masyarakat umum.</p>
    </div>
    <div class="admin-review-confirmation-actions">
      <button class="admin-review-confirmation-button" type="button" data-review-publication-choice="public" aria-label="Setujui dan publikasikan secara publik">Publik</button>
      <button class="admin-review-confirmation-button" type="button" data-review-publication-choice="private" aria-label="Setujui secara privat untuk OPD">Privat</button>
    </div>
  </div>
</dialog>
@endsection

@section('scripts')
<script nonce="{{ $cspNonce }}">
const reviewPage = document.querySelector('.admin-review');
const reviewTabs = [...document.querySelectorAll('[data-review-step]')];
const reviewPanels = [...document.querySelectorAll('[data-review-panel]')];
const reviewForm = document.querySelector('[data-admin-review-form]');
const reviewConfirmation = document.querySelector('[data-review-confirmation]');
const reviewConfirmationSubmit = document.querySelector('[data-review-confirmation-submit]');
const reviewConfirmationSteps = [...document.querySelectorAll('[data-review-confirmation-step]')];
const reviewConfirmationNext = document.querySelector('[data-review-confirmation-next]');
const reviewPublicationButtons = [...document.querySelectorAll('[data-review-publication-choice]')];
const reviewPublicationChoice = reviewForm?.querySelector('[name="publication_choice"]');
const reviewCharts = [...document.querySelectorAll('[data-admin-chart]')];
const reviewChartButtons = [...document.querySelectorAll('[data-admin-chart-type]')];
const chartColors = ['#3f66e8', '#17a673', '#e58a18', '#9254de', '#08a6b2', '#d9485f', '#64748b', '#c43ca5'];
const svgNamespace = 'http://www.w3.org/2000/svg';

function createChartElement(name, attributes = {}) {
  const element = document.createElementNS(svgNamespace, name);
  Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, value));
  return element;
}

function addChartText(chart, text, x, y, attributes = {}) {
  const element = createChartElement('text', { x, y, ...attributes });
  element.textContent = text;
  chart.append(element);
}

function drawReviewBarChart(chart, points) {
  const width = Math.max(900, points.length * 64);
  const plotTop = 22;
  const plotBottom = 174;
  const hasNegative = points.some((point) => point.value < 0);
  const zeroY = hasNegative ? 112 : plotBottom;
  const maxMagnitude = Math.max(...points.map((point) => Math.abs(point.value)), 0);
  const positiveHeight = zeroY - plotTop;
  const negativeHeight = plotBottom - zeroY;
  const step = (width - 32) / points.length;
  const barWidth = Math.min(42, step * 0.72);
  const labelWidth = Math.max(28, step - 4);

  [0, 1, 2, 3].forEach((index) => {
    const y = plotTop + (plotBottom - plotTop) * index / 3;
    chart.append(createChartElement('line', { x1: 16, y1: y, x2: width - 16, y2: y, class: index === 3 ? 'chart-zero' : 'chart-grid' }));
  });

  points.forEach((point, index) => {
    const x = 16 + step * index + step / 2;
    const availableHeight = point.value < 0 ? negativeHeight : positiveHeight;
    const height = maxMagnitude > 0 ? Math.max(3, Math.abs(point.value) / maxMagnitude * availableHeight) : 0;
    const y = point.value < 0 ? zeroY : zeroY - height;
    const bar = createChartElement('rect', {
      x: x - barWidth / 2,
      y,
      width: barWidth,
      height,
      rx: 2,
      class: point.value < 0 ? 'chart-bar is-negative' : 'chart-bar',
    });
    const title = createChartElement('title');
    title.textContent = `${point.label}: ${point.displayValue}`;
    bar.append(title);
    chart.append(bar);

    chart.append(createChartElement('rect', {
      x: x - labelWidth / 2,
      y: 190,
      width: labelWidth,
      height: 39,
      rx: 4,
      fill: '#a9c2ff',
    }));
    addChartText(chart, point.label.slice(0, 15), x, 205, { 'text-anchor': 'middle' });
    addChartText(chart, point.displayValue, x, 220, { 'text-anchor': 'middle', class: 'chart-value' });
  });

  chart.setAttribute('viewBox', `0 0 ${width} 240`);
  chart.setAttribute('height', '240');
  chart.style.width = `${width}px`;
}

function drawReviewLineChart(chart, points) {
  const width = Math.max(900, points.length * 64);
  const left = 38;
  const right = width - 24;
  const top = 24;
  const bottom = 178;
  const values = points.map((point) => point.value);
  const min = Math.min(...values, 0);
  const max = Math.max(...values, 0);
  const range = max - min || 1;
  const x = (index) => points.length === 1 ? (left + right) / 2 : left + index * (right - left) / (points.length - 1);
  const y = (value) => bottom - ((value - min) / range) * (bottom - top);

  [0, 1, 2, 3].forEach((index) => {
    const gridY = top + (bottom - top) * index / 3;
    chart.append(createChartElement('line', { x1: left, y1: gridY, x2: right, y2: gridY, class: 'chart-grid' }));
  });

  chart.append(createChartElement('path', {
    d: points.map((point, index) => `${index === 0 ? 'M' : 'L'} ${x(index)} ${y(point.value)}`).join(' '),
    class: 'chart-line',
  }));
  points.forEach((point, index) => {
    const pointMarker = createChartElement('circle', { cx: x(index), cy: y(point.value), r: 5, class: 'chart-point' });
    const title = createChartElement('title');
    title.textContent = `${point.label}: ${point.displayValue}`;
    pointMarker.append(title);
    chart.append(pointMarker);
    addChartText(chart, point.label.slice(0, 14), x(index), 204, { 'text-anchor': 'middle' });
    addChartText(chart, point.displayValue, x(index), 222, { 'text-anchor': 'middle', class: 'chart-value' });
  });

  chart.setAttribute('viewBox', `0 0 ${width} 240`);
  chart.setAttribute('height', '240');
  chart.style.width = `${width}px`;
}

function drawReviewDonutChart(chart, legend, points) {
  const drawablePoints = points.filter((point) => point.value > 0);
  if (drawablePoints.length === 0) {
    addChartText(chart, 'Grafik donat memerlukan nilai positif.', 24, 42);
    chart.setAttribute('viewBox', '0 0 900 70');
    chart.setAttribute('height', '70');
    chart.style.width = '900px';
    return;
  }

  const cx = 126;
  const cy = 132;
  const outerRadius = 82;
  const innerRadius = 47;
  const total = drawablePoints.reduce((sum, point) => sum + point.value, 0);
  let startAngle = -Math.PI / 2;
  const colors = [];

  drawablePoints.forEach((point, index) => {
    const color = chartColors[index % chartColors.length];
    const fraction = point.value / total;
    const endAngle = startAngle + fraction * Math.PI * 2;
    let pathData;

    if (fraction >= 0.999999) {
      pathData = [
        `M ${cx} ${cy - outerRadius}`,
        `A ${outerRadius} ${outerRadius} 0 1 1 ${cx} ${cy + outerRadius}`,
        `A ${outerRadius} ${outerRadius} 0 1 1 ${cx} ${cy - outerRadius}`,
        `M ${cx} ${cy - innerRadius}`,
        `A ${innerRadius} ${innerRadius} 0 1 0 ${cx} ${cy + innerRadius}`,
        `A ${innerRadius} ${innerRadius} 0 1 0 ${cx} ${cy - innerRadius}`,
      ].join(' ');
    } else {
      const largeArc = fraction > 0.5 ? 1 : 0;
      const outerStart = [cx + outerRadius * Math.cos(startAngle), cy + outerRadius * Math.sin(startAngle)];
      const outerEnd = [cx + outerRadius * Math.cos(endAngle), cy + outerRadius * Math.sin(endAngle)];
      const innerEnd = [cx + innerRadius * Math.cos(endAngle), cy + innerRadius * Math.sin(endAngle)];
      const innerStart = [cx + innerRadius * Math.cos(startAngle), cy + innerRadius * Math.sin(startAngle)];
      pathData = `M ${outerStart.join(' ')} A ${outerRadius} ${outerRadius} 0 ${largeArc} 1 ${outerEnd.join(' ')} L ${innerEnd.join(' ')} A ${innerRadius} ${innerRadius} 0 ${largeArc} 0 ${innerStart.join(' ')} Z`;
    }

    chart.append(createChartElement('path', { d: pathData, fill: color, stroke: '#fff', 'stroke-width': 2 }));
    colors.push(color);
    startAngle = endAngle;
  });

  legend.replaceChildren();
  drawablePoints.forEach((point, index) => {
    const item = document.createElement('li');
    const swatch = document.createElement('span');
    swatch.className = 'admin-review-chart-swatch';
    swatch.style.backgroundColor = colors[index];
    const label = document.createElement('span');
    label.textContent = `${point.label}: ${point.displayValue}`;
    item.append(swatch, label);
    legend.append(item);
  });

  chart.setAttribute('viewBox', `0 0 900 ${Math.max(260, drawablePoints.length * 28 + 28)}`);
  chart.setAttribute('height', String(Math.max(260, drawablePoints.length * 28 + 28)));
  chart.style.width = '900px';
}

function renderReviewCharts(selectedType = null) {
  reviewCharts.forEach((chart) => {
    const legend = chart.closest('.admin-review-visual-series').querySelector('[data-admin-chart-legend]');
    const points = JSON.parse(chart.dataset.chartPoints);
    const type = selectedType ?? chart.dataset.chartType;
    chart.replaceChildren();
    legend.replaceChildren();
    if (type === 'line') {
      drawReviewLineChart(chart, points);
    } else if (type === 'donut') {
      drawReviewDonutChart(chart, legend, points);
    } else {
      drawReviewBarChart(chart, points);
    }
  });
  reviewChartButtons.forEach((button) => {
    const activeType = selectedType ?? reviewCharts[0]?.dataset.chartType;
    button.setAttribute('aria-pressed', button.dataset.adminChartType === activeType ? 'true' : 'false');
  });
}

reviewChartButtons.forEach((button) => {
  button.addEventListener('click', () => renderReviewCharts(button.dataset.adminChartType));
});
if (reviewCharts.length > 0) renderReviewCharts();

function showReviewStep(step) {
  reviewTabs.forEach((tab) => {
    const active = Number(tab.dataset.reviewStep) === step;
    tab.setAttribute('aria-selected', active ? 'true' : 'false');
  });
  reviewPanels.forEach((panel) => {
    panel.hidden = Number(panel.dataset.reviewPanel) !== step;
  });
}

reviewTabs.forEach((tab) => {
  tab.addEventListener('click', () => showReviewStep(Number(tab.dataset.reviewStep)));
});
document.querySelectorAll('[data-review-next]').forEach((button) => {
  button.addEventListener('click', () => {
    const currentPanel = button.closest('[data-review-panel]');
    const currentStep = Number(currentPanel.dataset.reviewPanel);
    const metadataConsent = document.querySelector('[name="metadata_confirmed"]');
    if (currentStep === 1 && metadataConsent && !metadataConsent.checked) {
      metadataConsent.focus();
      return;
    }
    showReviewStep(Math.min(currentStep + 1, reviewPanels.length - 1));
  });
});
document.querySelectorAll('[data-review-previous]').forEach((button) => {
  button.addEventListener('click', () => {
    const currentStep = Number(button.closest('[data-review-panel]').dataset.reviewPanel);
    showReviewStep(Math.max(currentStep - 1, 0));
  });
});

showReviewStep(Number(reviewPage.dataset.reviewInitialStep || 0));

let reviewApprovalConfirmed = false;
let reviewApprovalButton = null;

function showReviewConfirmationStep(step) {
  reviewConfirmationSteps.forEach((panel) => {
    panel.hidden = panel.dataset.reviewConfirmationStep !== step;
  });
  reviewConfirmation?.setAttribute(
    'aria-describedby',
    step === 'check' ? 'admin-review-confirmation-message' : 'admin-review-publication-message',
  );
}

reviewForm?.addEventListener('submit', (event) => {
  if (reviewApprovalConfirmed) {
    reviewApprovalConfirmed = false;
    return;
  }

  if (event.submitter?.name !== 'decision' || event.submitter.value !== 'approved') return;

  event.preventDefault();
  reviewApprovalButton = event.submitter;
  reviewPublicationChoice.value = '';
  showReviewConfirmationStep('check');
  reviewConfirmation?.showModal();
  reviewConfirmationSubmit?.focus();
});

document.querySelectorAll('[data-review-confirmation-close]').forEach((button) => {
  button.addEventListener('click', () => reviewConfirmation?.close());
});

reviewConfirmation?.addEventListener('close', () => reviewApprovalButton?.focus());

reviewConfirmationNext?.addEventListener('click', () => {
  showReviewConfirmationStep('publication');
  reviewPublicationButtons[0]?.focus();
});

reviewPublicationButtons.forEach((button) => {
  button.addEventListener('click', () => {
    if (!reviewApprovalButton || !reviewForm || !reviewPublicationChoice) return;
    if (!reviewForm.reportValidity()) {
      reviewConfirmation?.close();
      return;
    }

    reviewPublicationChoice.value = button.dataset.reviewPublicationChoice;
    reviewApprovalConfirmed = true;
    reviewConfirmation?.close();
    reviewForm.requestSubmit(reviewApprovalButton);
  });
});

@if ($isIndicatorTable && !empty($submission->table_data) && $visualizationSeries !== [])
(() => {
  const columns = @json($reviewColumns);
  const rows = @json($reviewRows);
  const regionMapping = @json($reviewTableData['region_mapping'] ?? []);
  const fallbackPoints = @json($visualizationSeries[0]['points'] ?? []);
  const savedVisualization = @json($reviewVisualization);
  const labelSelect = document.querySelector('#admin-review-label-column');
  const valueSelect = document.querySelector('#admin-review-value-column');
  const chartHeading = document.querySelector('[data-review-chart-heading]');
  const svg = document.querySelector('#admin-review-chart');
  const legend = document.querySelector('#admin-review-chart-legend');
  const chartButtons = [...document.querySelectorAll('[data-review-chart-type]')];
  const colors = ['#1769d2', '#f59e0b', '#10a37f', '#e34b6f', '#8158c9', '#19a7ce', '#8b9b1e', '#e47728'];
  const namespace = 'http://www.w3.org/2000/svg';
  let chartType = savedVisualization.chart_type ?? @json($storedChartType ?? 'bar');
  if (!['bar', 'line', 'donut'].includes(chartType)) chartType = 'bar';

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

  const numericColumns = columns
    .map((column, index) => ({
      index,
      values: rows.map(row => row?.[index]).filter(value => value !== null && value !== undefined && String(value).trim() !== '')
    }))
    .filter(column => column.values.length > 0 && column.values.every(value => numberValue(value) !== null))
    .map(column => String(column.index));
  [...valueSelect.options].forEach(option => {
    if (numericColumns.length > 0 && !numericColumns.includes(option.value)) option.remove();
  });

  if (savedVisualization.value_column !== undefined &&
      [...valueSelect.options].some(option => option.value === String(savedVisualization.value_column))) {
    valueSelect.value = String(savedVisualization.value_column);
  } else if (numericColumns.length > 0) {
    valueSelect.value = numericColumns[0];
  }
  if (savedVisualization.label_column !== undefined &&
      [...labelSelect.options].some(option => option.value === String(savedVisualization.label_column))) {
    labelSelect.value = String(savedVisualization.label_column);
  }

  function chartPoints() {
    const valueIndex = Number(valueSelect.value);
    if (!Number.isInteger(valueIndex)) {
      return fallbackPoints.map(point => ({
        label: String(point.label ?? 'Data'),
        value: numberValue(point.value),
      })).filter(point => point.value !== null);
    }

    const labelIndex = labelSelect.value;
    const regionColumn = columns.findIndex(column =>
      ['wilayah', 'daerah', 'kabupaten', 'kota', 'nama'].includes(String(column).trim().toLocaleLowerCase('id-ID')),
    );
    return rows.flatMap((row, index) => {
      const value = numberValue(row?.[valueIndex]);
      if (value === null) return [];
      const label = labelIndex === 'region'
        ? (regionMapping[index] ?? (regionColumn >= 0 ? row?.[regionColumn] : fallbackPoints[index]?.label))
        : row?.[Number(labelIndex)];
      return [{
        label: String(label ?? '').trim() || `Baris ${index + 1}`,
        value,
      }];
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
    chartHeading.textContent = columns[Number(valueSelect.value)] ?? 'Visualisasi data';
    svg.replaceChildren();
    legend.replaceChildren();
    chartButtons.forEach(button => {
      button.setAttribute('aria-pressed', String(button.dataset.reviewChartType === chartType));
    });
    const points = chartPoints();
    if (!points.length) {
      const empty = svgNode('text', { x: 450, y: 150, 'text-anchor': 'middle', fill: '#68778d', 'font-size': 15 });
      empty.textContent = 'Tidak ada nilai numerik untuk divisualisasikan.';
      svg.append(empty);
      return;
    }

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
        const fraction = point.value / total;
        const end = angle + fraction * Math.PI * 2;
        const path = svgNode('path', {
          d: fraction >= 0.999999
            ? `M ${cx} ${cy - radius} A ${radius} ${radius} 0 1 1 ${cx} ${cy + radius} A ${radius} ${radius} 0 1 1 ${cx} ${cy - radius} M ${cx} ${cy - innerRadius} A ${innerRadius} ${innerRadius} 0 1 0 ${cx} ${cy + innerRadius} A ${innerRadius} ${innerRadius} 0 1 0 ${cx} ${cy - innerRadius}`
            : (() => {
              const x1 = cx + radius * Math.cos(angle), y1 = cy + radius * Math.sin(angle);
              const x2 = cx + radius * Math.cos(end), y2 = cy + radius * Math.sin(end);
              const ix2 = cx + innerRadius * Math.cos(end), iy2 = cy + innerRadius * Math.sin(end);
              const ix1 = cx + innerRadius * Math.cos(angle), iy1 = cy + innerRadius * Math.sin(angle);
              const large = fraction > 0.5 ? 1 : 0;
              return `M ${x1} ${y1} A ${radius} ${radius} 0 ${large} 1 ${x2} ${y2} L ${ix2} ${iy2} A ${innerRadius} ${innerRadius} 0 ${large} 0 ${ix1} ${iy1} Z`;
            })(),
          fill: colors[index % colors.length],
          stroke: '#fff',
          'stroke-width': 2,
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
      point,
      index,
    }));
    if (chartType === 'line' && coordinates.length > 1) {
      svg.append(svgNode('polyline', {
        points: coordinates.map(({ x, y }) => `${x},${y}`).join(' '),
        fill: 'none',
        stroke: colors[0],
        'stroke-width': 3,
        'stroke-linecap': 'round',
        'stroke-linejoin': 'round',
      }));
    }
    coordinates.forEach(({ x, y, point, index }) => {
      if (chartType === 'bar') {
        svg.append(svgNode('rect', {
          x: x - Math.min(step * 0.3, 24),
          y: Math.min(y, zeroY),
          width: Math.min(step * 0.6, 48),
          height: Math.max(1, Math.abs(zeroY - y)),
          rx: 3,
          fill: colors[0],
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

  chartButtons.forEach(button => button.addEventListener('click', () => {
    chartType = button.dataset.reviewChartType;
    drawChart();
  }));
  labelSelect.addEventListener('change', drawChart);
  valueSelect.addEventListener('change', drawChart);
  drawChart();
})();
@endif
</script>
@endsection

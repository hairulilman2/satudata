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
.admin-review-notice{margin:0;padding:11px 13px;border-radius:7px;background:#fff4d6;color:#805b00;font-size:12px;line-height:1.5;}
.admin-review-status{display:inline-block;padding:5px 10px;border-radius:999px;background:#fff4d6;color:#966800;font-size:10px;font-weight:700;}
.admin-review-chart-types{display:flex;flex-wrap:wrap;gap:7px;}
.admin-review-chart-type{padding:7px 12px;border:1px solid #dfe7ef;border-radius:7px;background:#fff;color:#526075;font:inherit;font-size:11px;cursor:pointer;}
.admin-review-chart-type[aria-pressed=true]{border-color:#2055ec;background:#2055ec;color:#fff;}
.admin-review-visual-series{display:grid;gap:9px;padding:12px;border:1px solid #e3eaf2;border-radius:7px;}
.admin-review-visual-series h3{margin:0;color:#344256;font-size:12px;}
.admin-review-chart-frame{overflow-x:auto;border:1px solid #e3eaf2;border-radius:7px;background:#fff;}
.admin-review-chart{display:block;width:100%;min-width:620px;height:auto;}
.admin-review-chart text{fill:#526075;font-family:inherit;font-size:11px;}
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
@media(max-width:640px){.admin-review{width:calc(100% - 24px);margin-top:18px;}.admin-review-panel{padding:13px;}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('admin.partials.navigation', ['activePage' => $activePage])
  <div class="admin-main">
    @include('admin.partials.topbar', ['title' => $title])
    <main class="admin-review" data-review-initial-step="{{ $errors->has('review_note') || $errors->has('revision_hours') ? 3 : ($errors->has('revision_notes.metadata') || $errors->has('metadata_confirmed') ? 1 : ($errors->has('revision_notes.visualization') ? 2 : 0)) }}">
      <a class="admin-review-back" href="{{ route('admin.data-statistics.index') }}"><span aria-hidden="true">←</span> Data Statistik</a>
      <div class="admin-review-heading">
        <h1>{{ $dataMaster->name }}</h1>
        <p>{{ $task->organization->name }} · {{ $task->collectionPeriod->name }} · Kode {{ $dataMaster->code ?: '—' }} · Dikirim {{ $submission->submitted_at?->translatedFormat('d M Y, H:i') ?? '—' }}</p>
      </div>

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
          <p class="admin-review-callout">Periksa metadata yang disampaikan OPD. Metadata membantu menjelaskan definisi, produsen, dan satuan dari data.</p>
          <div class="admin-review-table-wrap">
            <table class="admin-review-metadata">
              <tbody>
                @foreach (['definition' => 'Definisi', 'producer' => 'Produsen', 'unit' => 'Satuan', 'proposal' => 'Usulan OPD'] as $key => $label)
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
            <textarea id="admin-review-metadata-note" name="revision_notes[metadata]" maxlength="2000" placeholder="Catatan untuk definisi, produsen, satuan, atau usulan metadata">{{ old('revision_notes.metadata') }}</textarea>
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
              $storedChartType = $submission->table_data['visualization']['chart_type']
                ?? $submission->table_data['chart_type']
                ?? null;
              $selectedChartType = $storedChartType !== null
                ? (['line' => 'Garis', 'bar' => 'Batang', 'donut' => 'Donat'][$storedChartType] ?? 'Batang')
                : null;
            @endphp
            <p class="admin-review-callout">Grafik ini mengikuti pilihan kolom dan jenis visualisasi yang dikirim oleh Perangkat Daerah.</p>
            <p class="admin-review-subnote">Periode: {{ $submission->table_data['period'] ?? $task->collectionPeriod->name }}
              @if ($selectedChartType)
                · Pilihan visualisasi OPD: {{ $selectedChartType }}
              @else
                · Grafik batang ditampilkan sebagai default untuk kiriman lama
              @endif
            </p>
            @if ($visualizationSeries !== [])
              <div class="admin-review-chart-types" role="group" aria-label="Pratinjau jenis grafik">
                <button class="admin-review-chart-type" type="button" data-admin-chart-type="bar" aria-pressed="{{ $visualizationSeries[0]['chartType'] === 'bar' ? 'true' : 'false' }}">Batang</button>
                <button class="admin-review-chart-type" type="button" data-admin-chart-type="line" aria-pressed="{{ $visualizationSeries[0]['chartType'] === 'line' ? 'true' : 'false' }}">Garis</button>
                <button class="admin-review-chart-type" type="button" data-admin-chart-type="donut" aria-pressed="{{ $visualizationSeries[0]['chartType'] === 'donut' ? 'true' : 'false' }}">Donat</button>
              </div>
              @foreach ($visualizationSeries as $series)
                <div class="admin-review-visual-series">
                  <h3>{{ $series['label'] }}</h3>
                  <div class="admin-review-chart-frame">
                    <svg class="admin-review-chart" data-admin-chart data-chart-type="{{ $series['chartType'] }}" data-chart-points="{{ json_encode($series['points'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}" viewBox="0 0 900 250" role="img" aria-label="Grafik {{ $series['label'] }}"></svg>
                  </div>
                  <ul class="admin-review-chart-legend" data-admin-chart-legend></ul>
                </div>
              @endforeach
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
          <p class="admin-review-callout"><strong>Keputusan</strong><br>
            Hak akses dari Daftar Data Induk: {{ ['public' => 'Publik', 'shared' => 'Bagi Pakai', 'excluded' => 'Dikecualikan'][$dataMaster->access_level] ?? $dataMaster->access_level }}.
            @if ($dataMaster->access_level === 'public')
              Jika diterima, data dapat ditayangkan di Portal Publik.
            @elseif ($dataMaster->access_level === 'shared')
              Jika diterima, data tersedia sesuai hak akses Bagi Pakai.
            @else
              Jika diterima, data tetap dibatasi dan tidak ditayangkan di Portal Publik.
            @endif
          </p>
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
            <div class="admin-review-actions">
              <button class="admin-review-button is-revision" type="submit" name="decision" value="revision">Kembalikan ke OPD</button>
              <button class="admin-review-button" type="submit" name="decision" value="approved">Terima</button>
            </div>
          @endif
        </section>
      </form>
    </main>
  </div>
</div>
@endsection

@section('scripts')
<script nonce="{{ $cspNonce }}">
const reviewPage = document.querySelector('.admin-review');
const reviewTabs = [...document.querySelectorAll('[data-review-step]')];
const reviewPanels = [...document.querySelectorAll('[data-review-panel]')];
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
</script>
@endsection

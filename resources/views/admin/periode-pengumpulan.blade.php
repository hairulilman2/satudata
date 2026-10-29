@extends('layouts.app')

@section('title', 'Periode Pengumpulan — Satu Data Sulteng')

@section('styles')
@include('admin.partials.styles')
<style>
.periode-page{width:min(100% - 48px,1280px);margin:28px auto;background:#fff;border:1px solid #e3eaf2;border-radius:10px;overflow:hidden;}
.periode-toolbar{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:22px 24px;}
.periode-toolbar h1{margin:0;color:#1f2937;font-size:19px;line-height:1.2;}
.periode-description{margin:5px 0 0;color:#718096;font-size:12px;}
.periode-actions{display:flex;align-items:center;gap:10px;}
.periode-search,.periode-filter{height:38px;padding:0 12px;border:1px solid #dfe7ef;border-radius:7px;background:#fff;color:#64748b;font:inherit;font-size:11px;}
.periode-search{width:220px;}
.periode-button{height:38px;padding:0 15px;border:0;border-radius:7px;background:#1268ee;color:#fff;font:inherit;font-size:12px;font-weight:600;cursor:pointer;}
.periode-button:hover{background:#0758d7;}
.periode-table-wrap{overflow-x:auto;border-top:1px solid #e3eaf2;}
.periode-table{width:100%;border-collapse:collapse;}
.periode-table th{padding:13px 15px;background:#eff4fa;color:#536072;font-size:11px;text-align:left;white-space:nowrap;}
.periode-table td{padding:18px 15px;border-top:1px solid #e3eaf2;color:#718096;font-size:12px;}
.periode-empty{text-align:center!important;padding:54px 15px!important;color:#8a96a5!important;}
.periode-status{display:inline-block;padding:5px 10px;border-radius:999px;background:#d9f4e2;color:#247545;font-size:10px;font-weight:600;white-space:nowrap;}
.periode-deadline-expired{display:block;margin-top:5px;color:#ad2929;font-size:10px;font-weight:600;}
.periode-extension{display:grid;min-width:160px;gap:7px;}
.periode-extension input{width:100%;height:34px;padding:0 8px;border:1px solid #dfe7ef;border-radius:6px;color:#344256;font:inherit;font-size:10px;}
.periode-extension button{min-height:30px;padding:0 9px;border:0;border-radius:6px;background:#1268ee;color:#fff;font:inherit;font-size:10px;font-weight:600;cursor:pointer;}
.periode-extension button:hover{background:#0758d7;}
.periode-modal{width:min(680px,calc(100% - 28px));max-width:none;max-height:calc(100% - 32px);padding:0;border:1px solid #dce5ef;border-radius:12px;box-shadow:0 20px 60px #102a4c33;}
.periode-modal::backdrop{background:#102a4c66;}
.periode-modal-header{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #e3eaf2;}
.periode-modal-header h2{margin:0;color:#174b9b;font-size:17px;}
.periode-modal-close{border:0;background:transparent;color:#64748b;font-size:24px;line-height:1;cursor:pointer;}
.periode-form{display:grid;grid-template-columns:1fr 1fr;gap:15px;padding:20px 22px 22px;}
.periode-field{display:grid;gap:6px;min-width:0;}
.periode-field label{color:#344256;font-size:11px;font-weight:600;}
.periode-field input,.periode-field select{width:100%;height:38px;padding:0 11px;border:1px solid #dfe7ef;border-radius:7px;background:#fff;color:#475569;font:inherit;font-size:11px;}
.periode-field input::placeholder{color:#9aa5b1;}
.periode-wide{grid-column:1/-1;}
.periode-note{grid-column:1/-1;margin:0;color:#718096;font-size:11px;}
.periode-submit{grid-column:1/-1;height:40px;border:0;border-radius:7px;background:#1268ee;color:#fff;font:inherit;font-size:12px;font-weight:600;cursor:pointer;}
.periode-submit:hover:not(:disabled){background:#0758d7;}
.periode-submit:disabled{background:#9bbcf0;cursor:not-allowed;}
@media(max-width:760px){.periode-page{width:calc(100% - 24px);margin:18px auto;}.periode-toolbar{align-items:stretch;flex-direction:column;padding:18px;}.periode-actions{width:100%;flex-wrap:wrap;}.periode-search{flex:1;min-width:150px;width:100%;}.periode-table{min-width:1000px;}}
@media(max-width:480px){.periode-form{grid-template-columns:1fr;padding:16px;}.periode-wide,.periode-note,.periode-submit{grid-column:auto;}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('admin.partials.navigation', ['activePage' => $activePage])
  <div class="admin-main">
    @include('admin.partials.topbar', ['title' => $title])

    <main class="periode-page" aria-label="Periode Pengumpulan">
      <div class="periode-toolbar">
        <div>
          <h1>Periode Pengumpulan</h1>
          <p class="periode-description">Masa OPD menyetor data, dengan tanggal mulai dan batas akhir.</p>
        </div>
        <div class="periode-actions">
          <input class="periode-search" type="search" placeholder="Cari kode, data, atau opd..." aria-label="Cari periode" disabled>
          <select class="periode-filter" aria-label="Filter periode" disabled>
            <option>Semua Periode</option>
          </select>
          <button class="periode-button" type="button" id="add-periode">+ Periode Baru</button>
        </div>
      </div>

      @if (session('status'))
        <p class="periode-description" role="status">{{ session('status') }}</p>
      @endif

      <div class="periode-table-wrap">
        <table class="periode-table">
          <thead>
            <tr>
              <th scope="col">Kode</th>
              <th scope="col">Data</th>
              <th scope="col">OPD</th>
              <th scope="col">Periode</th>
              <th scope="col">Batas Akhir</th>
              <th scope="col">Status</th>
              <th scope="col">Tambahan Waktu</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($tasks as $task)
              <tr>
                <td>{{ $task->collectionPeriod->dataMaster->code ?: '—' }}</td>
                <td>{{ $task->collectionPeriod->dataMaster->name }}</td>
                <td>{{ $task->organization->name }}</td>
                <td>{{ $task->collectionPeriod->name }}</td>
                <td>
                  {{ $task->deadline()->translatedFormat('d M Y, H:i') }}
                  @if ($task->hasPassedDeadline() && (!$task->submission || $task->submission->needsRevision()))
                    <span class="periode-deadline-expired">Waktu Habis</span>
                  @endif
                </td>
                <td>
                  <span class="periode-status">{{ $task->isLocked() ? 'Terkunci' : ($task->submission?->statusLabel() ?? 'Tugas diterbitkan') }}</span>
                  @if ($task->hasExtension())
                    <small class="periode-deadline-expired">Tambahan waktu: {{ $task->extension_hours }} jam</small>
                  @endif
                </td>
                <td>
                  @if ($task->hasPassedDeadline() && (!$task->submission || $task->submission->needsRevision()))
                    <form class="periode-extension" method="POST" action="{{ route('admin.data-statistics.extension', $task) }}">
                      @csrf
                      <input type="number" name="extension_hours" min="1" max="720" value="{{ old('extension_hours', 72) }}" aria-label="Jumlah tambahan waktu dalam jam" required>
                      @error('extension_hours') <span role="alert">{{ $message }}</span> @enderror
                      <input type="text" name="extension_note" maxlength="2000" value="{{ old('extension_note') }}" placeholder="Catatan (opsional)" aria-label="Catatan tambahan waktu">
                      @error('extension_note') <span role="alert">{{ $message }}</span> @enderror
                      <button type="submit">Beri Tambahan Waktu</button>
                    </form>
                  @else
                    <span>—</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td class="periode-empty" colspan="7">Belum ada periode pengumpulan.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div style="padding:16px 20px">{{ $tasks->links() }}</div>
    </main>
  </div>
</div>

<dialog class="periode-modal" id="periode-modal" aria-labelledby="periode-modal-title">
  <div class="periode-modal-header">
    <h2 id="periode-modal-title">Buka Periode Baru</h2>
    <button class="periode-modal-close" type="button" aria-label="Tutup" data-close-modal>&times;</button>
  </div>
  <form class="periode-form" method="POST" action="{{ route('admin.collection-periods.store') }}">
    @csrf
    <div class="periode-field">
      <label for="periode-data">Data <span aria-hidden="true">*</span></label>
      <select id="periode-data" name="data_master_id" required>
        <option value="">Pilih data induk</option>
        @foreach ($dataMasters as $dataMaster)
          <option value="{{ $dataMaster->id }}" data-name="{{ $dataMaster->name }}" data-has-approved-submission="{{ $dataMaster->approved_submissions_count > 0 ? '1' : '0' }}" @selected(old('data_master_id') == $dataMaster->id)>{{ $dataMaster->code ? $dataMaster->code . ' — ' : '' }}{{ $dataMaster->name }} · {{ $dataMaster->organization->name }}</option>
        @endforeach
      </select>
      @error('data_master_id') <span role="alert">{{ $message }}</span> @enderror
    </div>
    <div class="periode-field">
      <label for="periode-name">Jenis Pengumpulan</label>
      <input id="periode-name" type="text" value="Pilih data dan tanggal mulai" readonly>
    </div>
    <div class="periode-field">
      <label for="periode-start">Tanggal mulai <span aria-hidden="true">*</span></label>
      <input id="periode-start" name="starts_on" type="date" value="{{ old('starts_on') }}" required>
      @error('starts_on') <span role="alert">{{ $message }}</span> @enderror
    </div>
    <div class="periode-field">
      <label for="periode-end">Batas akhir (terkunci otomatis 23:59) <span aria-hidden="true">*</span></label>
      <input id="periode-end" name="ends_on" type="date" value="{{ old('ends_on') }}" required>
      @error('ends_on') <span role="alert">{{ $message }}</span> @enderror
    </div>
    @if ($dataMasters->isEmpty())
      <p class="periode-note" role="status">Tambahkan Data Induk beserta OPD penanggung jawabnya terlebih dahulu sebelum membuka periode.</p>
    @else
      <p class="periode-note">Sistem membuat satu lembar tugas untuk OPD penanggung jawab Data Induk yang dipilih.</p>
    @endif
    <button class="periode-submit" type="submit" @disabled($dataMasters->isEmpty())>Buka Periode</button>
  </form>
</dialog>
@endsection

@section('scripts')
<script nonce="{{ $cspNonce }}">
  const periodeModal = document.getElementById('periode-modal');
  const dataMasterSelect = document.getElementById('periode-data');
  const periodNamePreview = document.getElementById('periode-name');
  const periodStartInput = document.getElementById('periode-start');
  const updatePeriodNamePreview = () => {
    const selectedData = dataMasterSelect.selectedOptions[0];
    const year = periodStartInput.value.slice(0, 4);

    if (!selectedData?.value || !year) {
      periodNamePreview.value = 'Pilih data dan tanggal mulai';
      return;
    }

    const periodType = selectedData.dataset.hasApprovedSubmission === '1'
      ? 'Pembaruan'
      : 'Pengumpulan Awal';
    periodNamePreview.value = `${periodType} ${selectedData.dataset.name} ${year}`;
  };

  document.getElementById('add-periode').addEventListener('click', () => periodeModal.showModal());
  dataMasterSelect.addEventListener('change', updatePeriodNamePreview);
  periodStartInput.addEventListener('input', updatePeriodNamePreview);
  updatePeriodNamePreview();
  document.querySelectorAll('[data-close-modal]').forEach((button) => {
    button.addEventListener('click', () => periodeModal.close());
  });
  periodeModal.addEventListener('click', (event) => {
    if (event.target === periodeModal) periodeModal.close();
  });
  @if ($errors->any())
    periodeModal.showModal();
  @endif
</script>
@endsection

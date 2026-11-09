@extends('layouts.app')

@section('title', 'Data Statistik — Satu Data Sulteng')

@section('styles')
@include('admin.partials.styles')
<style>
.statistics-page{width:min(100% - 48px,1280px);margin:28px auto;background:#fff;border:1px solid #e3eaf2;border-radius:10px;overflow:hidden;}
.statistics-heading{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:22px 24px;}
.statistics-heading h1{margin:0;color:#1f2937;font-size:19px;text-transform:uppercase;}
.statistics-heading p{margin:6px 0 0;color:#718096;font-size:12px;}
.statistics-filters{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap;}
.statistics-search,.statistics-filter{height:36px;padding:0 11px;border:1px solid #dfe7ef;border-radius:7px;background:#fff;color:#526075;font:inherit;font-size:11px;}
.statistics-search{width:190px;}
.statistics-reset{display:inline-flex;align-items:center;justify-content:center;height:36px;padding:0 12px;border-radius:7px;background:#fff0f0;color:#c24141;font-size:11px;text-decoration:none;}
.statistics-reset:hover{background:#ffe2e2;}
.statistics-status{margin:0 24px 16px;padding:11px 13px;border-radius:7px;background:#e7f7ed;color:#237446;font-size:12px;}
.statistics-table-wrap{overflow-x:auto;border-top:1px solid #e3eaf2;}
.statistics-table{width:100%;border-collapse:collapse;}
.statistics-table th{padding:13px 15px;background:#eff4fa;color:#536072;font-size:11px;text-align:left;white-space:nowrap;}
.statistics-table td{padding:16px 15px;border-top:1px solid #e3eaf2;color:#526075;font-size:12px;vertical-align:middle;}
.statistics-empty{text-align:center!important;padding:54px 15px!important;color:#8a96a5!important;}
.statistics-kind{color:#65748b;white-space:nowrap;}
.statistics-data-code{display:block;margin-bottom:3px;color:#718096;font-size:10px;}
.statistics-data-name{display:block;color:#344256;font-weight:600;}
.statistics-data-detail{display:block;margin-top:4px;color:#8994a3;font-size:10px;}
.statistics-badge{display:inline-block;padding:5px 10px;border-radius:999px;background:#fff4d6;color:#966800;font-size:10px;font-weight:600;white-space:nowrap;}
.statistics-badge.is-submitted{background:#d9f4e2;color:#247545;}
.statistics-badge.is-pending{background:#fff4d6;color:#966800;}
.statistics-badge.is-revision{background:#ffe7d6;color:#b45309;}
.statistics-badge.is-unavailable{background:#edf0f4;color:#687588;}
.statistics-badge.is-late{background:#ffe0e0;color:#ad2929;}
.statistics-actions{display:flex;align-items:center;justify-content:flex-end;gap:8px;width:100%;white-space:nowrap;}
.statistics-action-denied{display:inline-flex;align-items:center;min-height:30px;padding:0 10px;border:1px solid #f3b4b4;border-radius:6px;background:#fff0f0;color:#b42318;font-size:10px;font-weight:700;}
                  .statistics-action{display:inline-flex;align-items:center;justify-content:center;min-height:30px;width:30px;padding:0;border-radius:6px;background:#1268ee;color:#fff;text-decoration:none;white-space:nowrap;}
                  .statistics-action:hover{background:#0758d7;}
                  .statistics-action svg{display:block;}
.statistics-filter-submit{flex:0 0 auto;width:auto;min-width:58px;height:36px;padding:0 12px;border:0;font-size:11px;cursor:pointer;}
.statistics-more{position:relative;}
.statistics-more summary{display:grid;width:28px;height:30px;place-items:center;border-radius:5px;color:#2864e8;font-size:20px;line-height:1;list-style:none;cursor:pointer;}
.statistics-more summary::-webkit-details-marker{display:none;}
.statistics-more[open] summary,.statistics-more summary:hover{background:#eff4ff;}
.statistics-more-menu{position:absolute;top:calc(100% + 5px);right:0;z-index:5;min-width:150px;padding:5px;border:1px solid #e3eaf2;border-radius:7px;background:#fff;box-shadow:0 8px 20px #102a4c22;}
.statistics-more-menu a{display:block;padding:8px 10px;border-radius:5px;color:#526075;font-size:11px;text-decoration:none;}
.statistics-more-menu a:hover{background:#eff4fa;color:#174b9b;}
.statistics-closed{color:#8a96a5;font-size:11px;}
@media(max-width:900px){.statistics-heading{align-items:stretch;flex-direction:column;}.statistics-filters{justify-content:flex-start;}}
@media(max-width:760px){.statistics-page{width:calc(100% - 24px);margin:18px auto;}.statistics-table{min-width:700px;}.statistics-filters{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));}.statistics-search{width:100%;grid-column:1/-1;}.statistics-filter{width:100%;}.statistics-reset{grid-column:1/-1;}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('operator.partials.navigation', ['activePage' => $activePage])
  <div class="admin-main">
    @include('operator.partials.topbar', ['title' => 'Data Statistik'])
    <main class="statistics-page" aria-label="Data Statistik OPD">
      <div class="statistics-heading">
        <div>
          <h1>Data Statistik</h1>
          <p>Daftar tugas dari admin untuk diisi dan dikirim oleh OPD Anda.</p>
        </div>
        <form class="statistics-filters" method="GET" action="{{ route('operator.data-statistics.index') }}">
          <input class="statistics-search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Cari nama tabel..." aria-label="Cari kode atau nama data">
          <select class="statistics-filter" name="year" aria-label="Filter tahun">
            <option value="">Semua Tahun</option>
            @foreach ($years as $year)
              <option value="{{ $year }}" @selected((string) $filters['year'] === $year)>Tahun {{ $year }}</option>
            @endforeach
          </select>
          <select class="statistics-filter" name="status" aria-label="Filter status">
            <option value="">Semua Status</option>
            <option value="pending" @selected($filters['status'] === 'pending')>Draf</option>
            <option value="submitted" @selected($filters['status'] === 'submitted')>Sudah Dikirim</option>
            <option value="revision" @selected($filters['status'] === 'revision')>Perlu Revisi</option>
            <option value="unavailable" @selected($filters['status'] === 'unavailable')>Terkunci / Tidak Aktif</option>
          </select>
          <button class="statistics-action statistics-filter-submit" type="submit">Filter</button>
          @if ($filters['search'] !== '' || $filters['year'] !== '' || $filters['status'] !== '')
            <a class="statistics-reset" href="{{ route('operator.data-statistics.index') }}">Reset</a>
          @endif
        </form>
      </div>
      @if (session('status'))
        <p class="statistics-status" role="status">{{ session('status') }}</p>
      @endif
      <div class="statistics-table-wrap">
        <table class="statistics-table">
          <thead>
            <tr>
              <th scope="col">No.</th>
              <th scope="col">Jenis</th>
              <th scope="col">Kode dan Nama Data</th>
              <th scope="col">Status</th>
              <th scope="col">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($tasks as $task)
              @php
                $dataMaster = $task->collectionPeriod->dataMaster;
                $submission = $task->submission;
                $submitted = $submission !== null;
                $needsRevision = $submitted && $submission->needsRevision();
                $isApproved = $submitted && $submission->isApproved();
                $isPendingReview = $submitted && $submission->isPendingReview();
                $today = now()->toDateString();
                $isLocked = $task->isLocked();
                $hasExpiredDeadline = ($needsRevision || !$submitted) && $task->hasPassedDeadline();
                $isPeriodOpen = $task->collectionPeriod->status === 'open'
                    && $task->collectionPeriod->starts_on->toDateString() <= $today;
                $isOpen = $task->collectionPeriod->status === 'open'
                    && $task->collectionPeriod->starts_on->toDateString() <= $today
                    && $task->status === 'assigned'
                    && !$task->hasPassedDeadline();
                $isUpcoming = $task->collectionPeriod->status === 'open'
                    && $task->collectionPeriod->starts_on->toDateString() > $today;
                $isUnavailable = !$isOpen && !$submitted;
                $isDraft = !$submitted && $isOpen;
                $statusLabel = $isLocked
                    ? 'Terkunci'
                    : ($needsRevision
                        ? 'Perlu revisi'
                        : ($isApproved
                            ? 'Selesai'
                            : ($isPendingReview ? 'Menunggu review' : ($submitted ? 'Sudah dikirim' : ($isDraft ? 'DRAF' : ($isUpcoming ? 'Belum dibuka' : ($isPeriodOpen ? 'Menunggu pengisian' : 'Periode ditutup')))))));
                $badgeClass = $isLocked ? 'is-unavailable' : ($needsRevision ? 'is-revision' : ($isPendingReview ? 'is-pending' : ($isApproved ? 'is-submitted' : ($submitted ? 'is-submitted' : ($isDraft ? 'is-draft' : ($isUnavailable ? 'is-unavailable' : ''))))));
              @endphp
              <tr>
                <td>{{ $tasks->firstItem() + $loop->index }}</td>
                <td class="statistics-kind">{{ $dataMaster->type === 'indicator_table' ? 'Tabel Indikator' : 'File Lampiran' }}</td>
                <td>
                  <span class="statistics-data-code">{{ $dataMaster->code ?: 'Tanpa kode' }}</span>
                  <span class="statistics-data-name">{{ $dataMaster->name }}</span>
                  <span class="statistics-data-detail">
                    {{ $task->collectionPeriod->name }} · Batas {{ $task->deadline()->translatedFormat('d M Y, H:i') }}
                    @if ($hasExpiredDeadline)
                      · <strong class="statistics-badge is-late">Waktu Habis</strong>
                    @endif
                  </span>
                </td>
                <td>
                  <span class="statistics-badge {{ $badgeClass }}">
                    {{ $statusLabel }}
                  </span>
                  @if ($submitted && $submission->is_late)
                    <span class="statistics-badge is-late">Terlambat</span>
                  @endif
                </td>
                <td>
                  <div class="statistics-actions">
                    @if ($hasExpiredDeadline || $isLocked)
                      <span class="statistics-action-denied" role="status">
                        {{ $task->hasPassedDeadline() ? 'Terlambat · Aksi ditolak' : 'Terkunci · Aksi ditolak' }}
                      </span>
                    @elseif ($needsRevision || ($isOpen && !$submitted))
                      <a class="statistics-action" href="{{ route('operator.data-statistics.show', $task) }}" title="Edit/Isi Data" aria-label="Edit/Isi Data">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                      </a>
                    @elseif ($submitted || $isLocked || $hasExpiredDeadline || !$isOpen)
                      <a class="statistics-action" href="{{ route('operator.data-statistics.show', $task) }}" title="Lihat" aria-label="Lihat">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                      </a>
                    @else
                      <span class="statistics-closed">Tidak tersedia</span>
                    @endif
                    @if ($dataMaster->type === 'indicator_table')
                      <details class="statistics-more">
                        <summary aria-label="Aksi lainnya untuk {{ $dataMaster->name }}">&#8942;</summary>
                        <div class="statistics-more-menu">
                          <a href="{{ route('operator.data-statistics.template', ['task' => $task, 'format' => 'csv']) }}">Unduh template CSV</a>
                          <a href="{{ route('operator.data-statistics.template', ['task' => $task, 'format' => 'excel']) }}">Unduh template Excel</a>
                        </div>
                      </details>
                    @endif
                  </div>
                </td>
              </tr>
            @empty
              <tr><td class="statistics-empty" colspan="5">
                @if ($filters['search'] !== '' || $filters['year'] !== '' || $filters['status'] !== '')
                  Tidak ada tugas yang cocok dengan filter.
                @else
                  Belum ada tugas pengumpulan untuk OPD Anda.
                @endif
              </td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div style="padding:16px 20px">{{ $tasks->links() }}</div>
    </main>
  </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Data Statistik — Satu Data Sulteng')

@section('styles')
@include('admin.partials.styles')
<style>
.admin-statistics{width:min(100% - 48px,1280px);min-height:calc(100vh - 110px);margin:28px auto;background:#fff;border:1px solid #e3eaf2;border-radius:10px;overflow:hidden;display:flex;flex-direction:column;}
.admin-statistics-heading{display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap;padding:22px 24px;}
.admin-statistics-heading h1{margin:0;color:#1f2937;font-size:19px;}
.admin-statistics-heading p{margin:6px 0 0;color:#718096;font-size:12px;}
.admin-statistics-filters{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap;}
.admin-statistics-search,.admin-statistics-filter{height:36px;padding:0 11px;border:1px solid #dfe7ef;border-radius:7px;background:#fff;color:#526075;font:inherit;font-size:11px;}
.admin-statistics-search{width:190px;}
.admin-statistics-button{display:inline-flex;align-items:center;justify-content:center;height:36px;padding:0 12px;border:0;border-radius:7px;background:#1268ee;color:#fff;font:inherit;font-size:11px;font-weight:600;cursor:pointer;}
.admin-statistics-button:hover{background:#0758d7;}
.admin-statistics-reset{display:inline-flex;align-items:center;justify-content:center;height:36px;padding:0 12px;border-radius:7px;background:#fff0f0;color:#c24141;font-size:11px;text-decoration:none;}
.admin-statistics-reset:hover{background:#ffe2e2;}
.admin-statistics-notice{margin:0 24px 16px;padding:11px 13px;border-radius:7px;background:#e7f7ed;color:#237446;font-size:12px;}
.admin-statistics-table-wrap{flex:1;overflow-x:auto;border-top:1px solid #e3eaf2;}
.admin-statistics-table{width:100%;height:100%;border-collapse:collapse;}
.admin-statistics-table th{padding:13px 15px;background:#eff4fa;color:#536072;font-size:11px;text-align:left;white-space:nowrap;}
.admin-statistics-table td{height:78px;padding:18px 15px;border-top:1px solid #e3eaf2;color:#526075;font-size:12px;vertical-align:middle;}
.admin-statistics-number{width:44px;color:#8994a3!important;}
.admin-statistics-organization{min-width:130px;}
.admin-statistics-name{display:block;min-width:140px;color:#344256;font-weight:600;}
.admin-statistics-sent{white-space:nowrap;}
.admin-statistics-empty{text-align:center!important;padding:54px 15px!important;color:#8a96a5!important;}
.admin-statistics-action-link{display:block;padding:7px 9px;border-radius:5px;color:#2864e8;font-size:11px;font-weight:600;text-decoration:none;}
.admin-statistics-options button.admin-statistics-action-link{width:100%;border:0;background:transparent;color:#2864e8;text-align:left;font:inherit;font-size:11px;font-weight:600;cursor:pointer;}
.admin-statistics-action-link:hover,.admin-statistics-action-link:focus-visible{background:#eff4ff;outline:none;}
.admin-statistics-badge{display:inline-block;padding:5px 10px;border-radius:999px;background:#fff4d6;color:#966800;font-size:10px;font-weight:600;white-space:nowrap;}
.admin-statistics-badge.is-approved{background:#d9f4e2;color:#247545;}
.admin-statistics-badge.is-revision{background:#ffe7d6;color:#b45309;}
.admin-statistics-badge.is-late{background:#ffe0e0;color:#ad2929;}
.admin-statistics-badge.is-locked{background:#ffe0e0;color:#ad2929;}
.admin-statistics-badge.is-draft{background:#fff0bd;color:#8a6500;}
.admin-statistics-actions{display:flex;align-items:center;gap:7px;white-space:nowrap;}
.admin-statistics-icon-action{display:grid;width:29px;height:29px;place-items:center;border:0;border-radius:6px;background:transparent;color:#2864e8;text-decoration:none;cursor:pointer;}
.admin-statistics-icon-action.is-view-data{display:flex;width:auto;padding:0 8px;gap:6px;font-size:10px;font-weight:600;white-space:nowrap;}
.admin-statistics-icon-action.is-extension{display:flex;width:auto;padding:0 8px;gap:6px;background:#fff0f0;color:#b42318;font-size:10px;font-weight:600;white-space:nowrap;}
.admin-statistics-icon-action:hover,.admin-statistics-icon-action:focus-visible{background:#eff4ff;outline:none;}
.admin-statistics-icon-action.is-extension:hover,.admin-statistics-icon-action.is-extension:focus-visible{background:#ffe2e2;}
.admin-statistics-more summary{list-style:none;}
.admin-statistics-more summary::-webkit-details-marker{display:none;}
.admin-statistics-icon-action svg{width:16px;height:16px;}
.admin-statistics-more{position:relative;}
.admin-statistics-more[open]{z-index:10;}
.admin-statistics-popover{position:absolute;top:calc(100% + 6px);right:0;z-index:10;width:min(560px,80vw);max-height:70vh;overflow:auto;padding:14px;border:1px solid #e3eaf2;border-radius:8px;background:#fff;box-shadow:0 10px 28px #102a4c24;white-space:normal;}
.admin-statistics-options{display:grid;gap:12px;}
.admin-statistics-extension{display:grid;gap:8px;padding-top:10px;border-top:1px solid #e3eaf2;}
.admin-statistics-extension label{color:#526075;font-size:10px;font-weight:600;}
.admin-statistics-extension input,.admin-statistics-extension textarea{width:100%;min-height:32px;padding:7px 8px;border:1px solid #dfe7ef;border-radius:6px;color:#344256;font:inherit;font-size:10px;}
.admin-statistics-extension textarea{min-height:48px;resize:vertical;}
.admin-statistics-extension button{min-height:30px;padding:0 10px;border:0;border-radius:6px;background:#b42318;color:#fff;font:inherit;font-size:10px;font-weight:600;cursor:pointer;}
.admin-statistics-extension button:hover{background:#921c14;}
.admin-statistics-no-action{color:#a0a8b3;}
.admin-statistics-reviewer{color:#718096;font-size:10px;line-height:1.5;}
@media(max-width:900px){.admin-statistics-heading{align-items:stretch;flex-direction:column;}.admin-statistics-filters{justify-content:flex-start;}}
@media(max-width:760px){.admin-statistics{width:calc(100% - 24px);min-height:0;margin:18px auto;}.admin-statistics-table{min-width:860px;}.admin-statistics-filters{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));}.admin-statistics-search{width:100%;grid-column:1/-1;}.admin-statistics-filter{width:100%;}.admin-statistics-reset{grid-column:1/-1;}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('admin.partials.navigation', ['activePage' => $activePage])
  <div class="admin-main">
    @include('admin.partials.topbar', ['title' => $title])
    <main class="admin-statistics" aria-label="Tugas dan kiriman data statistik">
      <div class="admin-statistics-heading">
        <div>
          <h1>Data Statistik</h1>
          <p>Pantau pengiriman data oleh OPD, tinjau hasil, dan buka kembali tugas yang terlambat.</p>
        </div>
        <form class="admin-statistics-filters" method="GET" action="{{ route('admin.data-statistics.index') }}">
          <input class="admin-statistics-search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Cari nama data atau PD..." aria-label="Cari kode, nama data, atau perangkat daerah">
          <select class="admin-statistics-filter" name="status" aria-label="Filter status kiriman">
            <option value="">Semua Status</option>
            <option value="pending" @selected($filters['status'] === 'pending')>Menunggu Tinjauan</option>
            <option value="approved" @selected($filters['status'] === 'approved')>Selesai</option>
            <option value="revision" @selected($filters['status'] === 'revision')>Perlu Revisi</option>
            <option value="late" @selected($filters['status'] === 'late')>Terlambat</option>
            <option value="locked" @selected($filters['status'] === 'locked')>Terkunci</option>
          </select>
          <button class="admin-statistics-button" type="submit">Filter</button>
          @if ($filters['search'] !== '' || $filters['status'] !== '')
            <a class="admin-statistics-reset" href="{{ route('admin.data-statistics.index') }}">Reset</a>
          @endif
        </form>
      </div>
      @if (session('status'))
        <p class="admin-statistics-notice" role="status">{{ session('status') }}</p>
      @endif
      <div class="admin-statistics-table-wrap">
        <table class="admin-statistics-table">
          <thead>
            <tr>
              <th scope="col">No</th>
              <th scope="col">OPD</th>
              <th scope="col">Kode</th>
              <th scope="col">Nama Data</th>
              <th scope="col">Periode</th>
              <th scope="col">Dikirim</th>
              <th scope="col">Status</th>
              <th scope="col">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($tasks as $task)
              @php
                $dataMaster = $task->collectionPeriod->dataMaster;
                $submission = $task->submission;
                $isLocked = $task->isLocked();
                $isLate = ($submission?->is_late ?? false)
                  || ($task->hasPassedDeadline() && ($submission === null || $submission->needsRevision()));
                $canExtend = $isLocked && ($submission === null || $submission->needsRevision());
                $statusLabel = $isLocked ? 'Terkunci' : ($submission?->statusLabel() ?? 'Draf');
                $statusClass = $isLocked
                  ? 'is-locked'
                  : ($submission?->isApproved() ? 'is-approved' : ($submission?->needsRevision() ? 'is-revision' : ($submission?->isPendingReview() ? 'is-draft' : ($submission ? '' : 'is-draft'))));
              @endphp
              <tr>
                <td class="admin-statistics-number">{{ $tasks->firstItem() + $loop->index }}</td>
                <td class="admin-statistics-organization">{{ $task->organization->name }}</td>
                <td>{{ $dataMaster->code ?: '—' }}</td>
                <td>
                  <span class="admin-statistics-name">{{ $dataMaster->name }}</span>
                  <span class="admin-statistics-reviewer">{{ $dataMaster->recommendation_request_id ? 'Rekomendasi OPD' : 'Periode Pengumpulan' }}</span>
                </td>
                <td>{{ $task->collectionPeriod->name }}</td>
                <td class="admin-statistics-sent">{{ $submission?->submitted_at?->translatedFormat('d M Y, H:i') ?? '—' }}</td>
                <td>
                  <span class="admin-statistics-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                  @if ($submission?->isApproved())
                    <p class="admin-statistics-reviewer">{{ $submission->published_at ? 'Sudah dipublikasikan' : 'Belum dipublikasikan' }}</p>
                  @endif
                  @if ($isLate)
                    <span class="admin-statistics-badge is-late">Terlambat</span>
                  @endif
                  @if ($submission?->revision_count > 0)
                    <p class="admin-statistics-reviewer">Revisi {{ $submission->revision_count }} kali</p>
                  @endif
                </td>
                <td>
                  <div class="admin-statistics-actions">
                    @if ($submission)
                      <a class="admin-statistics-icon-action is-view-data" href="{{ route('admin.data-statistics.review.show', $submission) }}" title="Lihat Data" aria-label="Lihat Data {{ $dataMaster->name }}">
                          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                          <span>Lihat Data</span>
                      </a>
                    @endif

                    @if ($canExtend)
                      <details class="admin-statistics-more">
                        <summary class="admin-statistics-icon-action is-extension" title="Tambah waktu untuk {{ $dataMaster->name }}" aria-label="Tambah waktu untuk {{ $dataMaster->name }}">Tambah Waktu</summary>
                        <div class="admin-statistics-popover">
                          <form class="admin-statistics-extension" method="POST" action="{{ route('admin.data-statistics.extension', $task) }}">
                            @csrf
                            <input type="hidden" name="return_to" value="data-statistics">
                            <label for="extension-hours-{{ $task->id }}">Tambahan waktu (jam)</label>
                            <input id="extension-hours-{{ $task->id }}" type="number" name="extension_hours" min="1" max="720" value="{{ old('extension_hours', $defaultRevisionHours) }}" required>
                            <label for="extension-note-{{ $task->id }}">Catatan (opsional)</label>
                            <textarea id="extension-note-{{ $task->id }}" name="extension_note" maxlength="2000" placeholder="Alasan memberi tambahan waktu">{{ old('extension_note') }}</textarea>
                            <button type="submit">Beri Tambahan Waktu</button>
                          </form>
                        </div>
                      </details>
                    @endif

                    @if ($submission)
                      <details class="admin-statistics-more">
                        <summary class="admin-statistics-icon-action" title="Aksi lainnya" aria-label="Aksi lainnya untuk {{ $dataMaster->name }}">&#8942;</summary>
                        <div class="admin-statistics-popover admin-statistics-options">
                          @if ($submission)
                            @if ($submission->isApproved())
                              <form method="POST" action="{{ route('admin.data-statistics.publication', $submission) }}">
                                @csrf
                                <input type="hidden" name="action" value="{{ $submission->published_at ? 'unpublish' : 'publish' }}">
                                <button class="admin-statistics-action-link" type="submit">{{ $submission->published_at ? 'Batalkan Publikasi' : 'Publikasikan' }}</button>
                              </form>
                            @endif
                            <a class="admin-statistics-action-link" href="{{ route('admin.data-statistics.excel', $submission) }}">Unduh Excel (CSV)</a>
                            <a class="admin-statistics-action-link" href="{{ route('admin.data-statistics.pdf', $submission) }}" target="_blank" rel="noopener">
                              @if ($submission->file_path && strtolower(pathinfo($submission->original_filename ?? '', PATHINFO_EXTENSION)) === 'pdf')
                                Unduh {{ $submission->original_filename }}
                              @else
                                Unduh PDF
                              @endif
                            </a>
                          @endif
                        </div>
                      </details>
                    @elseif (!$canExtend)
                      <span class="admin-statistics-no-action" aria-label="Belum ada hasil kiriman">—</span>
                    @endif
                  </div>
                </td>
              </tr>
            @empty
              <tr><td class="admin-statistics-empty" colspan="8">Belum ada tugas atau kiriman data statistik.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div style="padding:16px 20px">{{ $tasks->links() }}</div>
    </main>
  </div>
</div>
@endsection

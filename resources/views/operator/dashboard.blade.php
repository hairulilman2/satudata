@extends('layouts.app')

@section('title', 'Dashboard Operator — Satu Data Sulteng')

@section('styles')
@include('admin.partials.styles')
<style>
.operator-dashboard{max-width:1600px;margin:0 auto;padding:18px 28px 30px;color:#172235;}
.operator-panel{min-width:0;border:1px solid #e3eaf2;border-radius:12px;background:#fff;box-shadow:0 1px 2px rgba(16,24,40,.03);}
.operator-overview{padding:18px 20px 16px;}
.operator-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:18px;}
.operator-heading h1{margin:0;font-size:20px;font-weight:700;}
.operator-heading p{margin:5px 0 0;color:#718096;font-size:11px;}
.operator-role{flex:none;padding:7px 11px;border-radius:999px;background:#e8f0fe;color:#1c5cf0;font-size:10px;font-weight:700;}
.operator-metrics{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-top:15px;}
.operator-metric{min-width:0;min-height:77px;padding:11px 12px;border:1px solid #edf0f5;border-radius:10px;}
.operator-metric-head{display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:7px;}
.operator-metric-label{overflow:hidden;color:#438bff;font-size:9px;font-weight:700;text-overflow:ellipsis;text-transform:uppercase;white-space:nowrap;}
.operator-metric-icon{display:grid;width:20px;height:20px;flex:none;place-items:center;border-radius:5px;background:#eaf2ff;color:#2864e8;}
.operator-metric-icon svg{width:12px;height:12px;}
.operator-metric.is-draft .operator-metric-label,.operator-metric.is-draft .operator-metric-icon{color:#7c8798;}
.operator-metric.is-draft .operator-metric-icon{background:#f0f2f5;}
.operator-metric.is-review .operator-metric-label,.operator-metric.is-review .operator-metric-icon{color:#e18a12;}
.operator-metric.is-review .operator-metric-icon{background:#fff5d9;}
.operator-metric.is-revision .operator-metric-label,.operator-metric.is-revision .operator-metric-icon{color:#df5963;}
.operator-metric.is-revision .operator-metric-icon{background:#fff0ee;}
.operator-metric.is-locked .operator-metric-label,.operator-metric.is-locked .operator-metric-icon{color:#e04444;}
.operator-metric.is-locked .operator-metric-icon{background:#ffe9e9;}
.operator-metric-value{font-size:19px;font-weight:700;line-height:1.2;}
.operator-metric-unit{margin-left:5px;color:#718096;font-size:9px;text-transform:uppercase;}
.operator-metric-progress,.operator-period-progress{height:6px;margin-top:7px;overflow:hidden;border-radius:99px;background:#e9edf2;}
.operator-metric-progress span,.operator-period-progress span{display:block;height:100%;border-radius:inherit;background:#2864e8;}
.operator-dashboard-grid{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(280px,.9fr);gap:12px;margin-top:12px;align-items:start;}
.operator-dashboard-section{padding:16px;}
.operator-section-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:12px;}
.operator-section-heading h2{margin:0;font-size:13px;font-weight:700;}
.operator-section-heading p{margin:4px 0 0;color:#718096;font-size:10px;line-height:1.5;}
.operator-section-heading a{color:#1268ee;font-size:10px;font-weight:600;text-decoration:none;white-space:nowrap;}
.operator-section-heading a:hover{text-decoration:underline;}
.operator-task-list,.operator-period-list{display:grid;gap:8px;}
.operator-task-row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px;border:1px solid #edf0f5;border-radius:8px;text-decoration:none;}
.operator-task-row:hover{border-color:#bfd3f7;background:#f8fbff;}
.operator-task-copy{min-width:0;}
.operator-task-title{display:block;overflow:hidden;color:#344256;font-size:10px;font-weight:600;text-overflow:ellipsis;white-space:nowrap;}
.operator-task-description{display:block;overflow:hidden;margin-top:4px;color:#718096;font-size:9px;text-overflow:ellipsis;white-space:nowrap;}
.operator-task-trailing{display:grid;justify-items:end;gap:6px;flex:none;}
.operator-task-status{padding:4px 7px;border-radius:99px;background:#edf5ff;color:#2864e8;font-size:8px;font-weight:700;white-space:nowrap;}
.operator-task-status.is-draft{background:#f0f2f5;color:#657184;}
.operator-task-status.is-review{background:#fff5d9;color:#946500;}
.operator-task-status.is-revision{background:#fff0ee;color:#c33f49;}
.operator-task-status.is-locked{background:#ffe9e9;color:#c12d2d;}
.operator-task-status.is-approved{background:#e8f8ef;color:#19834c;}
.operator-task-action{color:#1268ee;font-size:9px;font-weight:600;white-space:nowrap;}
.operator-empty-note{margin:8px 0 0;color:#718096;font-size:10px;line-height:1.5;}
.operator-period-item{padding:10px;border:1px solid #edf0f5;border-radius:8px;}
.operator-period-head{display:flex;justify-content:space-between;align-items:flex-start;gap:8px;}
.operator-period-title{display:block;color:#344256;font-size:10px;font-weight:600;}
.operator-period-deadline{flex:none;padding:4px 6px;border-radius:99px;background:#edf5ff;color:#2864e8;font-size:8px;font-weight:600;white-space:nowrap;}
.operator-period-item small{display:block;margin-top:4px;color:#718096;font-size:9px;}
.operator-period-progress span{background:#2dc76d;}
.operator-period-foot{margin-top:6px;color:#718096;font-size:9px;line-height:1.5;}
.operator-shortcuts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:12px;}
.operator-shortcut{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:13px 15px;border:1px solid #e3eaf2;border-radius:10px;background:#fff;color:#344256;text-decoration:none;}
.operator-shortcut:hover{border-color:#bfd3f7;background:#f8fbff;}
.operator-shortcut strong{display:block;font-size:10px;}
.operator-shortcut > span:first-child span{display:block;margin-top:4px;color:#718096;font-size:9px;}
.operator-shortcut-arrow{flex:none;color:#1268ee;font-size:14px;}
body.dark .operator-dashboard{color:#e4eaf5;}
body.dark .operator-panel,body.dark .operator-shortcut{border-color:#1e2a47;background:#111b35;}
body.dark .operator-heading h1,body.dark .operator-task-title,body.dark .operator-period-title,body.dark .operator-shortcut{color:#e4eaf5;}
body.dark .operator-heading p,body.dark .operator-section-heading p,body.dark .operator-task-description,body.dark .operator-period-item small,body.dark .operator-period-foot,body.dark .operator-shortcut > span:first-child span{color:#8998b6;}
body.dark .operator-metric,body.dark .operator-task-row,body.dark .operator-period-item{border-color:#263552;background:#111b35;}
body.dark .operator-task-row:hover,body.dark .operator-shortcut:hover{border-color:#405b8d;background:#152343;}
body.dark .operator-role{background:#1b2d50;color:#9db9ff;}
@media(max-width:1100px){.operator-dashboard{padding-right:18px;padding-left:18px;}.operator-metrics{grid-template-columns:repeat(3,minmax(0,1fr));}.operator-dashboard-grid{grid-template-columns:minmax(0,1.3fr) minmax(260px,.9fr);}}
@media(max-width:760px){.operator-dashboard{padding:12px;}.operator-heading{align-items:flex-start;flex-direction:column;}.operator-metrics{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;}.operator-dashboard-grid{grid-template-columns:1fr;}.operator-dashboard-section{padding:14px;}}
@media(max-width:420px){.operator-dashboard{padding:10px;}.operator-overview{padding:14px;}.operator-heading h1{font-size:17px;}.operator-metric{padding:9px;}.operator-task-row{align-items:flex-start;}.operator-shortcuts{grid-template-columns:1fr;}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('operator.partials.navigation', ['activePage' => $activePage])
  <div class="admin-main">
    @include('operator.partials.topbar', ['title' => 'Dashboard'])
    <main class="operator-dashboard">
      <section class="operator-panel operator-overview" aria-labelledby="operator-overview-title">
        <div class="operator-heading">
          <div>
            <h1 id="operator-overview-title">Dashboard Staf / Operator</h1>
            <p>Selamat datang, {{ auth()->user()->name }}. Berikut ringkasan tugas untuk OPD Anda.</p>
          </div>
          <span class="operator-role">Ruang kerja operator</span>
        </div>

        <div class="operator-metrics" aria-label="Ringkasan status pengumpulan">
          <div class="operator-metric">
            <div class="operator-metric-head">
              <span class="operator-metric-label">Capaian Terbit</span>
              <span class="operator-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg></span>
            </div>
            <span class="operator-metric-value">{{ $publishedPercentage }}%</span>
            <div class="operator-metric-progress" role="progressbar" aria-label="Capaian data terbit" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $publishedPercentage }}"><span style="width: {{ $publishedPercentage }}%"></span></div>
          </div>
          <div class="operator-metric is-draft">
            <div class="operator-metric-head">
              <span class="operator-metric-label">Draf</span>
              <span class="operator-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m16 4 4 4L8 20H4v-4L16 4Z"/><path d="m14 6 4 4"/></svg></span>
            </div>
            <span class="operator-metric-value">{{ number_format($draftTasksCount, 0, ',', '.') }}</span><span class="operator-metric-unit">Tugas</span>
          </div>
          <div class="operator-metric is-review">
            <div class="operator-metric-head">
              <span class="operator-metric-label">Menunggu Review</span>
              <span class="operator-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
            </div>
            <span class="operator-metric-value">{{ number_format($pendingReviewCount, 0, ',', '.') }}</span><span class="operator-metric-unit">Tugas</span>
          </div>
          <div class="operator-metric is-revision">
            <div class="operator-metric-head">
              <span class="operator-metric-label">Perlu Revisi</span>
              <span class="operator-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12a8 8 0 0 1 14-5l2 2"/><path d="M20 4v5h-5"/><path d="M20 12a8 8 0 0 1-14 5l-2-2"/><path d="M4 20v-5h5"/></svg></span>
            </div>
            <span class="operator-metric-value">{{ number_format($revisionTasksCount, 0, ',', '.') }}</span><span class="operator-metric-unit">Tugas</span>
          </div>
          <div class="operator-metric is-locked">
            <div class="operator-metric-head">
              <span class="operator-metric-label">Terkunci</span>
              <span class="operator-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span>
            </div>
            <span class="operator-metric-value">{{ number_format($lockedTasksCount, 0, ',', '.') }}</span><span class="operator-metric-unit">Tugas</span>
          </div>
        </div>
      </section>

      <section class="operator-dashboard-grid" aria-label="Tugas operator dan periode pengumpulan">
        <section class="operator-panel operator-dashboard-section" aria-labelledby="operator-tasks-title">
          <div class="operator-section-heading">
            <div><h2 id="operator-tasks-title">Perlu saya kerjakan</h2><p>Prioritas tugas pengumpulan untuk OPD Anda.</p></div>
            <a href="{{ route('operator.data-statistics.index') }}">Semua tugas &rarr;</a>
          </div>
          <div class="operator-task-list">
            @forelse ($tasks as $task)
              @php
                $isLocked = $task->isLocked();
                $submission = $task->submission;
                $statusLabel = $isLocked
                    ? 'Terkunci'
                    : ($submission?->needsRevision()
                        ? 'Perlu revisi'
                        : ($submission?->isPendingReview()
                            ? 'Menunggu review'
                            : ($submission?->isApproved() ? 'Terbit' : 'Draf')));
                $statusClass = $isLocked
                    ? 'is-locked'
                    : ($submission?->needsRevision()
                        ? 'is-revision'
                        : ($submission?->isPendingReview()
                            ? 'is-review'
                            : ($submission?->isApproved() ? 'is-approved' : 'is-draft')));
                $actionLabel = $isLocked
                    ? 'Lihat detail'
                    : ($submission?->needsRevision()
                        ? 'Perbaiki data'
                        : ($submission?->isPendingReview()
                            ? 'Lihat status'
                            : ($submission?->isApproved() ? 'Lihat data' : 'Isi data')));
              @endphp
              <a class="operator-task-row" href="{{ route('operator.data-statistics.show', $task) }}">
                <span class="operator-task-copy">
                  <span class="operator-task-title">{{ $task->collectionPeriod->dataMaster->name }}</span>
                  <span class="operator-task-description">{{ $task->collectionPeriod->dataMaster->code ?: 'Tanpa kode' }} · {{ $task->collectionPeriod->name }} · Batas {{ $task->deadline()->translatedFormat('d M Y') }}</span>
                </span>
                <span class="operator-task-trailing">
                  <span class="operator-task-status {{ $statusClass }}">{{ $statusLabel }}</span>
                  <span class="operator-task-action">{{ $actionLabel }} &rarr;</span>
                </span>
              </a>
            @empty
              <p class="operator-empty-note">Belum ada tugas pengumpulan untuk OPD Anda.</p>
            @endforelse
          </div>
        </section>

        <section class="operator-panel operator-dashboard-section" aria-labelledby="operator-periods-title">
          <div class="operator-section-heading">
            <div><h2 id="operator-periods-title">Periode pengumpulan aktif</h2><p>Periode berjalan dan progres pengiriman data OPD.</p></div>
          </div>
          <div class="operator-period-list">
            @forelse ($activePeriods as $period)
              @php
                $periodProgress = $period->operator_tasks_count > 0
                    ? (int) round($period->submitted_tasks_count / $period->operator_tasks_count * 100)
                    : 0;
              @endphp
              <article class="operator-period-item">
                <div class="operator-period-head">
                  <span class="operator-period-title">{{ $period->dataMaster->name }}</span>
                  <span class="operator-period-deadline">Sampai {{ $period->ends_on->translatedFormat('d M Y') }}</span>
                </div>
                <small>{{ $period->name }}</small>
                <div class="operator-period-progress" role="progressbar" aria-label="Progres {{ $period->name }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $periodProgress }}"><span style="width: {{ $periodProgress }}%"></span></div>
                <div class="operator-period-foot">
                  {{ $period->submitted_tasks_count }} dari {{ $period->operator_tasks_count }} tugas dikirim
                  · {{ $period->revision_tasks_count }} revisi
                  · {{ $period->draft_tasks_count }} draf
                  · {{ $period->locked_tasks_count }} terkunci
                </div>
              </article>
            @empty
              <p class="operator-empty-note">Belum ada periode pengumpulan aktif untuk OPD Anda.</p>
            @endforelse
          </div>
        </section>
      </section>

      <nav class="operator-shortcuts" aria-label="Akses cepat">
        <a class="operator-shortcut" href="{{ route('dataset') }}">
          <span><strong>Dataset</strong><span>Buka katalog dataset portal.</span></span><span class="operator-shortcut-arrow" aria-hidden="true">&rarr;</span>
        </a>
        <a class="operator-shortcut" href="{{ route('organisasi') }}">
          <span><strong>Organisasi</strong><span>Lihat daftar organisasi dan produsen data.</span></span><span class="operator-shortcut-arrow" aria-hidden="true">&rarr;</span>
        </a>
      </nav>
    </main>
  </div>
</div>
@endsection

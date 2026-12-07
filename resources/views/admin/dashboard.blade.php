@extends('layouts.app')

@section('title', 'Dashboard Admin — Satu Data Sulteng')

@section('styles')
<style>
:root{--admin-ink:#172235;--admin-muted:#718096;--admin-line:#e3eaf2;--admin-bg:#f4f7fb;}
*{box-sizing:border-box;}
body{min-height:100vh;margin:0;background:var(--admin-bg);color:var(--admin-ink);font-family:Inter,"Segoe UI",sans-serif;}
.admin-shell{min-height:100vh;display:grid;grid-template-columns:240px minmax(0,1fr);}
.admin-sidebar{position:sticky;top:0;height:100vh;padding:20px 12px 14px;background:#102a4c;color:#e5edf8;display:flex;flex-direction:column;}
.admin-brand{display:block;padding:0 8px 22px;border-bottom:1px solid rgba(255,255,255,.08);text-decoration:none;}
.admin-brand strong{display:block;color:#7db5ff;font-size:19px;letter-spacing:.04em;}
.admin-brand span{display:block;margin-top:3px;color:#8190a8;font-size:11px;}
.admin-brand small{display:block;margin-top:16px;color:#60708a;font-size:9px;font-weight:700;text-transform:uppercase;}
.admin-nav{padding-top:0;}
.admin-nav-label{margin:0 12px 11px;color:#7488a8;font-size:9px;font-weight:700;text-transform:uppercase;}
.admin-nav-group+.admin-nav-group{margin-top:21px;}
.admin-nav a,.admin-nav-item{display:flex;align-items:center;gap:10px;min-height:40px;margin:2px 0;padding:0 16px;border-radius:5px;color:#b2c1d6;font-size:13px;text-decoration:none;}
.admin-nav button.admin-nav-item{width:100%;border:0;background:transparent;text-align:left;font:inherit;cursor:pointer;}
.admin-nav a:hover,.admin-nav a:focus-visible,.admin-nav a[aria-current=page],.admin-nav button:hover,.admin-nav button:focus-visible,.admin-nav button[aria-pressed=true]{background:transparent;color:#7db5ff;text-decoration:underline;text-decoration-color:#7db5ff;text-decoration-thickness:2px;text-underline-offset:5px;}
.admin-nav-icon{width:16px;height:16px;flex:none;}
.admin-nav-item{color:#b2c1d6;}
.admin-side-footer{margin-top:auto;padding:12px 8px 0;border-top:1px solid rgba(255,255,255,.08);color:#7888a2;font-size:10px;text-align:center;}
.admin-main{min-width:0;}
.admin-topbar{height:66px;padding:0 24px;background:#fff;border-bottom:1px solid var(--admin-line);display:flex;align-items:center;justify-content:space-between;gap:16px;}
.admin-topbar-title{color:#4d5c72;font-size:14px;font-weight:600;}
.admin-user{display:flex;align-items:center;gap:12px;}
.admin-profile-menu{position:relative;}
.admin-profile-menu summary{display:flex;align-items:center;gap:12px;list-style:none;cursor:pointer;}
.admin-profile-menu summary::-webkit-details-marker{display:none;}
.admin-user-copy{text-align:right;}.admin-user-copy strong,.admin-user-copy span{display:block;}.admin-user-copy strong{font-size:12px;font-weight:600;}.admin-user-copy span{margin-top:3px;color:var(--admin-muted);font-size:10px;}
.admin-profile-chevron{width:14px;height:14px;color:#64748b;transition:transform .15s;}.admin-profile-menu[open] .admin-profile-chevron{transform:rotate(180deg);}
.admin-profile-popover{position:absolute;top:calc(100% + 12px);right:-8px;z-index:40;width:192px;padding:6px 0;border:1px solid #e5e7eb;border-radius:8px;background:#fff;box-shadow:0 8px 20px rgba(16,24,40,.14);}
.admin-profile-popover a,.admin-profile-popover button{display:block;width:100%;padding:10px 14px;border:0;background:transparent;color:#526075;text-align:left;text-decoration:none;font:inherit;font-size:12px;cursor:pointer;}
.admin-profile-popover a:hover,.admin-profile-popover button:hover{background:#f5f7fa;color:#1f2937;}
.admin-content{max-width:1600px;margin:0 auto;padding:12px 28px 18px;}
.admin-panel{min-width:0;border:1px solid var(--admin-line);border-radius:12px;background:#fff;box-shadow:0 1px 2px rgba(16,24,40,.03);}
.overview-panel{padding:14px 20px 12px;}.overview-heading{margin:0 0 3px;font-size:17px;font-weight:700;}.overview-subtitle{margin:0;color:var(--admin-muted);font-size:10px;}
.metric-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-top:12px;}
.metric-card{min-width:0;min-height:72px;padding:11px 12px;border:1px solid #edf0f5;border-radius:10px;}
.metric-card-head{display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:7px;}
.metric-label{overflow:hidden;color:#438bff;font-size:9px;font-weight:700;text-overflow:ellipsis;text-transform:uppercase;white-space:nowrap;}
.metric-icon{display:grid;width:19px;height:19px;flex:none;place-items:center;border-radius:5px;background:#eaf2ff;color:#2864e8;}
.metric-icon svg{width:12px;height:12px;}
.metric-card.is-draft .metric-label,.metric-card.is-draft .metric-icon{color:#7c8798;}.metric-card.is-draft .metric-icon{background:#f0f2f5;}
.metric-card.is-review .metric-label,.metric-card.is-review .metric-icon{color:#e18a12;}.metric-card.is-review .metric-icon{background:#fff5d9;}
.metric-card.is-revision .metric-label,.metric-card.is-revision .metric-icon{color:#df5963;}.metric-card.is-revision .metric-icon{background:#fff0ee;}
.metric-card.is-locked .metric-label,.metric-card.is-locked .metric-icon{color:#e04444;}.metric-card.is-locked .metric-icon{background:#ffe9e9;}
.metric-value{font-size:18px;font-weight:700;line-height:1.2;}.metric-unit{margin-left:5px;color:var(--admin-muted);font-size:9px;text-transform:uppercase;}
.metric-progress{height:6px;margin-top:6px;overflow:hidden;border-radius:99px;background:#e9edf2;}
.metric-progress span{display:block;height:100%;border-radius:inherit;background:#2864e8;}
.dashboard-grid{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(280px,.9fr);gap:12px;margin-top:12px;align-items:start;}
.dashboard-stack{display:grid;gap:12px;min-width:0;}
.dashboard-panel{padding:15px 16px;}
.section-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:12px;}
.section-heading h2{margin:0;font-size:13px;font-weight:700;}
.section-heading p{margin:4px 0 0;color:var(--admin-muted);font-size:10px;line-height:1.5;}
.section-heading a,.action-link{color:#1268ee;font-size:10px;font-weight:600;text-decoration:none;white-space:nowrap;}
.section-heading a:hover,.action-link:hover{text-decoration:underline;}
.action-group+.action-group{margin-top:12px;padding-top:11px;border-top:1px solid #edf1f6;}
.action-group-heading{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:5px;}
.action-group-heading h3{margin:0;color:#344256;font-size:11px;}
.action-count{min-width:22px;padding:3px 7px;border-radius:99px;background:#fff2c8;color:#8a6500;font-size:10px;font-weight:700;text-align:center;}
.action-row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:9px 0;border-bottom:1px solid #f0f2f5;color:inherit;text-decoration:none;}
.action-row:last-child{border-bottom:0;}
.action-row:hover .action-title{color:#1268ee;}
.action-copy{min-width:0;}
.action-title{display:block;overflow:hidden;color:#344256;font-size:10px;font-weight:600;text-overflow:ellipsis;white-space:nowrap;}
.action-description{display:block;overflow:hidden;margin-top:3px;color:var(--admin-muted);font-size:9px;text-overflow:ellipsis;white-space:nowrap;}
.action-button{flex:none;padding:5px 9px;border-radius:6px;background:#1268ee;color:#fff;font-size:9px;font-weight:600;}
.empty-note{margin:8px 0 0;color:var(--admin-muted);font-size:10px;line-height:1.5;}
.period-list{display:grid;gap:8px;}
.period-item{padding:9px 10px;border:1px solid #edf0f5;border-radius:8px;}
.period-item-head{display:flex;justify-content:space-between;align-items:flex-start;gap:8px;}
.period-item strong{display:block;color:#344256;font-size:10px;}
.period-item small{display:block;margin-top:3px;color:var(--admin-muted);font-size:9px;}
.period-deadline{flex:none;padding:4px 6px;border-radius:99px;background:#edf5ff;color:#2864e8;font-size:8px;font-weight:600;}
.period-progress,.compliance-progress{height:6px;margin-top:8px;overflow:hidden;border-radius:99px;background:#e9edf2;}
.period-progress span,.compliance-progress span{display:block;height:100%;border-radius:inherit;background:#2864e8;}
.period-foot{margin-top:5px;color:var(--admin-muted);font-size:9px;}
.compliance-panel{min-width:0;}
.compliance-tools{display:flex;align-items:center;gap:8px;}
.organization-search{width:116px;height:29px;padding:0 8px;border:1px solid var(--admin-line);border-radius:7px;background:#f8fafc;color:#344054;font:inherit;font-size:10px;}
.compliance-list{display:grid;gap:8px;max-height:470px;overflow:auto;}
.organization-row{padding:10px;border:1px solid #edf0f5;border-radius:9px;}
.organization-row[hidden]{display:none;}
.organization-row-head{display:flex;justify-content:space-between;align-items:center;gap:8px;}
.organization-name{overflow:hidden;color:#344256;font-size:10px;font-weight:600;text-overflow:ellipsis;white-space:nowrap;}
.organization-percent{flex:none;color:#536178;font-size:9px;font-weight:600;}
.organization-row .compliance-progress span{background:#f5bd22;}
.organization-row.is-complete .compliance-progress span{background:#2dc76d;}
.organization-row.is-empty .compliance-progress span{background:#cbd5e1;}
.organization-status{display:block;margin-top:5px;color:var(--admin-muted);font-size:9px;}
.organization-empty{padding:18px 8px;color:var(--admin-muted);text-align:center;font-size:10px;line-height:1.5;}
.compliance-legend{display:grid;gap:5px;margin-top:12px;color:var(--admin-muted);font-size:9px;}
.legend-item{display:flex;align-items:center;gap:6px;}
.legend-dot{width:8px;height:8px;border-radius:50%;background:#2dc76d;}
.legend-dot.is-pending{background:#f5bd22;}
.legend-dot.is-empty{background:#cbd5e1;}
@media(max-width:1100px){.admin-content{padding-right:18px;padding-left:18px;}.metric-grid{grid-template-columns:repeat(3,minmax(0,1fr));}.dashboard-grid{grid-template-columns:minmax(0,1.3fr) minmax(260px,.9fr);}}
@media(max-width:760px){.admin-shell{grid-template-columns:1fr;}.admin-sidebar{position:static;height:auto;padding:14px 12px 10px;}.admin-brand{padding-bottom:12px;}.admin-brand small,.admin-side-footer{display:none;}.admin-nav{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px;overflow:visible;padding-top:10px;}.admin-nav-group{display:contents;}.admin-nav-label{display:none;}.admin-nav a,.admin-nav-item{min-width:0;min-height:44px;margin:0;padding:8px 10px;border-radius:8px;background:rgba(255,255,255,.04);font-size:12px;line-height:1.3;white-space:normal;}.admin-nav a[aria-current=page]{background:#1b3a64;color:#fff;text-decoration:none;}.admin-topbar{position:sticky;top:0;z-index:20;height:56px;padding:0 16px;}.admin-topbar-title{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}.admin-profile-menu summary{min-height:44px;gap:6px;}.admin-user-copy{max-width:42vw;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}.admin-user-copy strong,.admin-user-copy span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}.admin-profile-chevron{flex:none;}.admin-content{padding:12px;}.overview-panel{padding:14px;}.metric-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;}.dashboard-grid{grid-template-columns:1fr;}.compliance-list{max-height:none;}}
@media(max-width:420px){.admin-topbar{padding:0 12px;}.admin-topbar-title{font-size:12px;}.admin-content{padding:10px;}.overview-heading{font-size:15px;}.dashboard-panel{padding:13px;}.metric-card{padding:9px;}.section-heading{gap:7px;}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('admin.partials.navigation', ['activePage' => null])

  <div class="admin-main">
    @include('admin.partials.topbar', ['title' => 'Dashboard Monitoring'])
    <main class="admin-content">
      <section class="admin-panel overview-panel" aria-labelledby="overview-title">
        <h1 class="overview-heading" id="overview-title">Dashboard Monitoring Data Statistik</h1>
        <p class="overview-subtitle">Portal Satu Data Provinsi Sulawesi Tengah</p>
        <div class="metric-grid" aria-label="Ringkasan status pengumpulan">
          <div class="metric-card">
            <div class="metric-card-head">
              <span class="metric-label">Capaian Terbit</span>
              <span class="metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg></span>
            </div>
            <span class="metric-value">{{ $publishedPercentage }}%</span>
            <div class="metric-progress" role="progressbar" aria-label="Capaian data terbit" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $publishedPercentage }}"><span style="width: {{ $publishedPercentage }}%"></span></div>
          </div>
          <div class="metric-card is-draft">
            <div class="metric-card-head">
              <span class="metric-label">Draf</span>
              <span class="metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m16 4 4 4L8 20H4v-4L16 4Z"/><path d="m14 6 4 4"/></svg></span>
            </div>
            <span class="metric-value">{{ number_format($draftTasksCount, 0, ',', '.') }}</span><span class="metric-unit">Tugas</span>
          </div>
          <div class="metric-card is-review">
            <div class="metric-card-head">
              <span class="metric-label">Menunggu Review</span>
              <span class="metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
            </div>
            <span class="metric-value">{{ number_format($pendingReviewCount, 0, ',', '.') }}</span><span class="metric-unit">Tugas</span>
          </div>
          <div class="metric-card is-revision">
            <div class="metric-card-head">
              <span class="metric-label">Perlu Revisi</span>
              <span class="metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12a8 8 0 0 1 14-5l2 2"/><path d="M20 4v5h-5"/><path d="M20 12a8 8 0 0 1-14 5l-2-2"/><path d="M4 20v-5h5"/></svg></span>
            </div>
            <span class="metric-value">{{ number_format($revisionTasksCount, 0, ',', '.') }}</span><span class="metric-unit">Tugas</span>
          </div>
          <div class="metric-card is-locked">
            <div class="metric-card-head">
              <span class="metric-label">Terkunci</span>
              <span class="metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span>
            </div>
            <span class="metric-value">{{ number_format($lockedTasksCount, 0, ',', '.') }}</span><span class="metric-unit">Tugas</span>
          </div>
        </div>
      </section>

      <section class="dashboard-grid" aria-label="Tindakan admin dan kepatuhan OPD">
        <div class="dashboard-stack">
          <section class="admin-panel dashboard-panel" aria-labelledby="admin-actions-title">
            <div class="section-heading">
              <div><h2 id="admin-actions-title">Perlu tindakan Admin</h2><p>Permintaan dari Perangkat Daerah yang menunggu tinjauan.</p></div>
            </div>

            <div class="action-group">
              <div class="action-group-heading">
                <h3>Pengiriman data dari OPD</h3>
                <span class="action-count">{{ $pendingSubmissionsCount }}</span>
              </div>
              @forelse ($pendingSubmissions as $submission)
                @php
                  $task = $submission->collectionTask;
                @endphp
                <a class="action-row" href="{{ route('admin.data-statistics.index') }}">
                  <span class="action-copy">
                    <span class="action-title">{{ $task->organization->name }} · {{ $task->collectionPeriod->dataMaster->name }}</span>
                    <span class="action-description">{{ filled($submission->metadata['proposal'] ?? null) ? $submission->metadata['proposal'] : 'Pengiriman data menunggu tinjauan Admin.' }}</span>
                  </span>
                  <span class="action-button">Lihat</span>
                </a>
              @empty
                <p class="empty-note">Belum ada pengiriman data yang menunggu tinjauan.</p>
              @endforelse
            </div>

            <div class="action-group">
              <div class="action-group-heading">
                <h3>Rekomendasi data dari OPD</h3>
                <span class="action-count">{{ $recommendationRequestsCount }}</span>
              </div>
              @forelse ($recommendationRequests as $recommendation)
                <a class="action-row" href="{{ route('admin.recommendations.index') }}">
                  <span class="action-copy">
                    <span class="action-title">{{ $recommendation->organization->name }} · {{ $recommendation->table_name }}</span>
                    <span class="action-description">{{ $recommendation->justification }}</span>
                  </span>
                  <span class="action-button">Tinjau</span>
                </a>
              @empty
                <p class="empty-note">Belum ada rekomendasi data yang menunggu tinjauan.</p>
              @endforelse
            </div>
          </section>

          <section class="admin-panel dashboard-panel" aria-labelledby="active-periods-title">
            <div class="section-heading">
              <div><h2 id="active-periods-title">Periode pengumpulan aktif</h2><p>Periode yang sedang berjalan hari ini.</p></div>
              <a href="{{ route('admin.collection-periods.index') }}">Semua periode</a>
            </div>
            <div class="period-list">
              @forelse ($activePeriods as $period)
                @php
                  $completion = $period->tasks_count > 0
                      ? (int) round($period->submitted_tasks_count / $period->tasks_count * 100)
                      : 0;
                @endphp
                <article class="period-item">
                  <div class="period-item-head">
                    <div>
                      <strong>{{ $period->name }}</strong>
                      <small>{{ $period->dataMaster->name }} · batas {{ $period->ends_on->translatedFormat('d M Y') }}</small>
                    </div>
                    <span class="period-deadline">{{ $completion }}% terkirim</span>
                  </div>
                  <div class="period-progress" role="progressbar" aria-label="Capaian {{ $period->name }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $completion }}">
                    <span style="width: {{ $completion }}%"></span>
                  </div>
                  <div class="period-foot">{{ $period->submitted_tasks_count }} dari {{ $period->tasks_count }} tugas sudah mengirim data</div>
                </article>
              @empty
                <p class="empty-note">Tidak ada periode pengumpulan yang aktif saat ini.</p>
              @endforelse
            </div>
          </section>
        </div>

        <aside class="admin-panel dashboard-panel compliance-panel" aria-labelledby="compliance-title">
          <div class="section-heading">
            <div><h2 id="compliance-title">Matriks Kepatuhan OPD</h2><p>Diurutkan dari capaian pengiriman terendah.</p></div>
            <input id="organizationSearch" class="organization-search" type="search" placeholder="Cari OPD" aria-label="Cari OPD">
          </div>
          <div class="compliance-list" id="organizationList">
            @forelse ($organizations as $organization)
              @php
                $organizationStatus = $organization['task_count'] === 0
                    ? 'Belum ada tugas'
                    : ($organization['completion_percentage'] === 100 ? 'Semua tugas terkirim' : 'Menunggu data');
              @endphp
              <article class="organization-row {{ $organization['task_count'] === 0 ? 'is-empty' : ($organization['completion_percentage'] === 100 ? 'is-complete' : '') }}" data-organization-name="{{ strtolower($organization['name']) }}">
                <div class="organization-row-head">
                  <span class="organization-name">{{ $organization['name'] }}</span>
                  <span class="organization-percent">{{ $organization['completion_percentage'] }}%</span>
                </div>
                <div class="compliance-progress" role="progressbar" aria-label="Capaian {{ $organization['name'] }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $organization['completion_percentage'] }}">
                  <span style="width: {{ $organization['completion_percentage'] }}%"></span>
                </div>
                <span class="organization-status">{{ $organizationStatus }} · {{ $organization['submitted_count'] }} dari {{ $organization['task_count'] }} tugas</span>
              </article>
            @empty
              <div class="organization-empty">Belum ada data perangkat daerah untuk ditampilkan.</div>
            @endforelse
          </div>
          <div class="compliance-legend" aria-label="Keterangan capaian">
            <span class="legend-item"><span class="legend-dot"></span> Semua tugas terkirim</span>
            <span class="legend-item"><span class="legend-dot is-pending"></span> Masih menunggu data</span>
            <span class="legend-item"><span class="legend-dot is-empty"></span> Belum ada tugas</span>
          </div>
        </aside>
      </section>
    </main>
  </div>
</div>
@endsection

@section('scripts')
@vite('resources/js/app.js')
<script nonce="{{ $cspNonce }}">
document.querySelector('.admin-nav')?.addEventListener('click', (event) => {
  const selectedItem = event.target.closest('button.admin-nav-item');
  if (!selectedItem) return;

  document.querySelectorAll('.admin-nav button.admin-nav-item').forEach((item) => {
    item.setAttribute('aria-pressed', item === selectedItem ? 'true' : 'false');
  });
});

const organizationSearch = document.getElementById('organizationSearch');
organizationSearch?.addEventListener('input', () => {
  const searchTerm = organizationSearch.value.trim().toLocaleLowerCase();
  document.querySelectorAll('.organization-row').forEach((row) => {
    row.hidden = !row.dataset.organizationName.includes(searchTerm);
  });
});
</script>
@endsection

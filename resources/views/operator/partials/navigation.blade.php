<style>
.operator-sidebar .admin-nav-group:first-child .admin-nav-label{margin-top:16px;}
</style>
<aside class="admin-sidebar operator-sidebar" aria-label="Navigasi operator OPD">
  <a class="admin-brand" href="{{ route('operator.dashboard') }}">
    <strong>SATU DATA</strong>
    <span>Portal Data Statistik</span>
    <small>Operator OPD</small>
  </a>
  <nav class="admin-nav">
    <div class="admin-nav-group">
      <p class="admin-nav-label">Menu Utama</p>
      <a class="admin-nav-item" href="{{ route('operator.dashboard') }}" @if(request()->routeIs('operator.dashboard')) aria-current="page" @endif>
        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
        <span>Dashboard</span>
      </a>
      <a class="admin-nav-item" href="{{ route('operator.data-statistics.index') }}" @if(($activePage ?? null) === 'data-statistik') aria-current="page" @endif>
        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg>
        <span>Data Statistik</span>
      </a>
      <a class="admin-nav-item" href="{{ route('operator.recommendations.index') }}" @if(($activePage ?? null) === 'rekomendasi') aria-current="page" @endif>
        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.74V17h8v-2.26A7 7 0 0 0 12 2Z"/></svg>
        <span>Rekomendasi</span>
      </a>
    </div>
    <div class="admin-nav-group">
      <p class="admin-nav-label">Lainnya</p>
      <a class="admin-nav-item" href="{{ route('operator.activity-logs.index') }}" @if(($activePage ?? null) === 'log-aktivitas') aria-current="page" @endif>
        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        <span>Log Aktivitas</span>
      </a>
    </div>
  </nav>
  <div class="admin-side-footer">© {{ date('Y') }} Satu Data Sulteng</div>
</aside>

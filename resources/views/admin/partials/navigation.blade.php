<aside class="admin-sidebar" aria-label="Navigasi administrator">
  <a class="admin-brand" href="{{ route('admin.dashboard') }}">
    <strong>SATU DATA</strong>
    <span>Portal Data Statistik</span>
    <small>Administrator</small>
  </a>
  <nav class="admin-nav">
    <div class="admin-nav-group">
      <p class="admin-nav-label">Menu Utama</p>
      <a class="admin-nav-item" href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
        <span>Dashboard</span>
      </a>
      <a class="admin-nav-item" href="{{ route('admin.data-statistics.index') }}" @if(($activePage ?? null) === 'data-statistik') aria-current="page" @endif>
        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg>
        <span>Data Statistik</span>
      </a>
      <a class="admin-nav-item" href="{{ route('admin.recommendations.index') }}" @if(($activePage ?? null) === 'rekomendasi') aria-current="page" @endif>
        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.74V17h8v-2.26A7 7 0 0 0 12 2Z"/></svg>
        <span>Rekomendasi</span>
      </a>
    </div>
    <div class="admin-nav-group">
      <p class="admin-nav-label">Master Data</p>
      <a class="admin-nav-item" href="{{ route('admin.collection-periods.index') }}" @if(($activePage ?? null) === 'periode-pengumpulan') aria-current="page" @endif>
        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
        <span>Periode Pengumpulan</span>
      </a>
      <a class="admin-nav-item" href="{{ route('admin.pages.show', 'kategori') }}" @if(($activePage ?? null) === 'kategori') aria-current="page" @endif>
        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z"/><circle cx="7" cy="7" r="1"/></svg>
        <span>Kategori</span>
      </a>
      @if (($activePage ?? null) === 'sumber-data')
        <a class="admin-nav-item" href="{{ route('admin.pages.show', 'sumber-data') }}" aria-current="page">
          <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6 3h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>
          <span>Sumber Data</span>
        </a>
      @endif
      <a class="admin-nav-item" href="{{ route('admin.data-masters.index') }}" @if(($activePage ?? null) === 'daftar-data-induk') aria-current="page" @endif>
        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/><path d="M3 12c0 1.66 4 3 9 3s9-1.34 9-3"/></svg>
        <span>Daftar Data Induk</span>
      </a>
      <a class="admin-nav-item" href="{{ route('admin.organizations.index') }}" @if(request()->routeIs('admin.organizations.*')) aria-current="page" @endif>
        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 9h1M9 13h1M9 17h1M14 9h1M14 13h1M14 17h1"/></svg>
        <span>Perangkat Daerah</span>
      </a>
    </div>
    <div class="admin-nav-group">
      <p class="admin-nav-label">Laporan</p>
      <a class="admin-nav-item" href="{{ route('admin.pages.show', 'cetak-laporan') }}" @if(($activePage ?? null) === 'cetak-laporan') aria-current="page" @endif>
        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg>
        <span>Cetak Laporan</span>
      </a>
    </div>
    <div class="admin-nav-group">
      <p class="admin-nav-label">Lainnya</p>
      <a class="admin-nav-item" href="{{ route('admin.users.index') }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif>
        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        <span>Pengguna</span>
      </a>
      <a class="admin-nav-item" href="{{ route('admin.activity-logs.index') }}" @if(($activePage ?? null) === 'log-aktivitas') aria-current="page" @endif>
        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        <span>Log Aktivitas</span>
      </a>
    </div>
  </nav>
  <div class="admin-side-footer">© {{ date('Y') }} Satu Data Sulteng</div>
</aside>

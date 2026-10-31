<style>
.site-header .wrap{
  min-height:56px;
  height:56px;
  gap:24px;
}
.site-header .brand{gap:8px;}
.site-header .brand .logo-mark-wrap{width:32px;height:36px;}
.main-nav{flex:1;justify-content:center;gap:2px;}
.main-nav a{min-height:40px;padding:7px 10px;font-size:12px;}
.main-nav a:focus-visible,.navbar-login:focus-visible,.theme-switch button:focus-visible{outline:2px solid #7da4ff;outline-offset:2px;}
.header-actions{display:flex;align-items:center;gap:10px;}
.navbar-login{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  gap:6px;
  min-height:26px;
  padding:0 10px;
  border-radius:6px;
  background:#164ff0;
  color:#fff;
  font-size:10px;
  font-weight:700;
  white-space:nowrap;
  transition:background .18s ease;
}
.navbar-login:hover{background:#1242ce;}
.navbar-login svg{width:13px;height:13px;}
.theme-switch{
  display:flex;
  align-items:center;
  gap:1px;
  padding:3px;
  border-radius:999px;
  background:#edf1f9;
}
.theme-switch button{
  display:grid;
  width:25px;
  height:25px;
  place-items:center;
  padding:0;
  border:0;
  border-radius:50%;
  background:transparent;
  color:#667085;
  cursor:pointer;
}
.theme-switch button[aria-pressed="true"]{background:#fff;color:#101828;box-shadow:0 1px 3px #1018281a;}
.theme-switch svg{width:15px;height:15px;}
body.dark .site-header{background:#0b1020;border-color:#1e2a47;}
body.dark .brand .brand-text span{color:#8998b6;}
body.dark .main-nav a{color:#aab6cc;}
body.dark .main-nav a:hover{background:#172443;color:#dbeafe;}
body.dark .main-nav a.active{background:#164ff0;color:#fff;}
body.dark .theme-switch{background:#1a2540;}
body.dark .theme-switch button{color:#8998b6;}
body.dark .theme-switch button[aria-pressed="true"]{background:#263451;color:#f8fafc;}
@media(max-width:760px){
  .site-header .wrap{height:auto;min-height:56px;flex-wrap:wrap;gap:6px 12px;padding-top:8px;padding-bottom:8px;}
  .main-nav{order:3;flex:1 0 100%;justify-content:flex-start;overflow-x:auto;overscroll-behavior-x:contain;scrollbar-width:thin;scroll-snap-type:x proximity;-webkit-overflow-scrolling:touch;}
  .main-nav a{flex:0 0 auto;padding:7px 9px;}
  .header-actions{margin-left:auto;}
}
@media(max-width:420px){
  .site-header .wrap{padding-left:12px;padding-right:12px;}
  .brand .brand-text span{font-size:8px;}
  .main-nav a{font-size:11px;}
}
</style>
<header class="site-header">
  <div class="wrap">
    <a href="{{ route('dashboard') }}" class="brand">
      <span class="logo-mark-wrap">
        <img src="{{ asset('image/logo-sulteng.png') }}" alt="Logo Sulawesi Tengah">
      </span>
      <div class="brand-text"><b>SATU DATA</b><span>PROVINSI SULAWESI TENGAH</span></div>
    </a>
    <nav class="main-nav" aria-label="Navigasi utama">
      <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')]) @if(request()->routeIs('dashboard')) aria-current="page" @endif>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>
        </svg>
        Home
      </a>
      <a href="{{ route('dataset') }}" @class(['active' => request()->routeIs('dataset*')]) @if(request()->routeIs('dataset*')) aria-current="page" @endif>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>
        </svg>
        Datasets
      </a>
      <a href="{{ route('organisasi') }}" @class(['active' => request()->routeIs('organisasi*')]) @if(request()->routeIs('organisasi*')) aria-current="page" @endif>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="10" width="7" height="11"/><rect x="14" y="4" width="7" height="17"/>
        </svg>
        Organizations
      </a>
      <a href="{{ asset('file/panduan_api.pdf') }}" download="panduan_api.pdf">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M16 18l6-6-6-6M8 6l-6 6 6 6"/>
        </svg>
        Panduan API
      </a>
    </nav>
    <div class="header-actions">
      @auth
        <form action="{{ route('logout') }}" method="POST">
          @csrf
          <button class="navbar-login" type="submit">KELUAR</button>
        </form>
      @else
        <a class="navbar-login" href="{{ route('login') }}">
          <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm0 2c-4.42 0-8 2.24-8 5v1h16v-1c0-2.76-3.58-5-8-5Z"/>
          </svg>
          MASUK
        </a>
      @endauth
      <div class="theme-switch" role="group" aria-label="Pilih tema">
        <button type="button" data-theme-choice="light" aria-label="Mode terang" aria-pressed="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
            <circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>
          </svg>
        </button>
        <button type="button" data-theme-choice="dark" aria-label="Mode malam" aria-pressed="false">
          <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M20.2 15.6A8.6 8.6 0 0 1 8.4 3.8 8.7 8.7 0 1 0 20.2 15.6Z"/>
          </svg>
        </button>
      </div>
    </div>
  </div>
</header>
<script nonce="{{ $cspNonce }}">
(() => {
  const buttons = document.querySelectorAll('[data-theme-choice]');
  const applyTheme = (theme) => {
    document.body.classList.toggle('dark', theme === 'dark');
    localStorage.setItem('sd_theme', theme);
    buttons.forEach((button) => {
      button.setAttribute('aria-pressed', String(button.dataset.themeChoice === theme));
    });
  };

  const savedTheme = localStorage.getItem('sd_theme') === 'dark' ? 'dark' : 'light';
  applyTheme(savedTheme);
  buttons.forEach((button) => {
    button.addEventListener('click', () => applyTheme(button.dataset.themeChoice));
  });
})();
</script>
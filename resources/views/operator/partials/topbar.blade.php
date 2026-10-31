<header class="admin-topbar">
  <span class="admin-topbar-title">{{ $title }}</span>
  <div class="admin-user">
    <details class="admin-profile-menu">
      <summary aria-label="Buka menu akun">
        <div class="admin-user-copy">
          <strong>{{ auth()->user()->name }}</strong>
          <span>{{ auth()->user()->organization?->name ?: auth()->user()->role }}</span>
        </div>
        <svg class="admin-profile-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
      </summary>
      <div class="admin-profile-popover">
        <a href="{{ route('operator.profile.edit') }}">Profil</a>
        <form method="POST" action="{{ route('operator.logout') }}">@csrf<button type="submit">Keluar</button></form>
      </div>
    </details>
  </div>
</header>

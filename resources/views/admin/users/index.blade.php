@extends('layouts.app')

@section('title', 'Pengguna — Satu Data Sulteng')

@section('styles')
@include('admin.partials.styles')
<style>
.users-content{padding:16px 18px;}
.users-heading{min-height:69px;padding:14px 18px;border-radius:9px;background:#fff;display:flex;align-items:center;justify-content:space-between;gap:16px;}
.users-heading h1{margin:0;font-size:16px;font-weight:600;}.users-heading p{margin:3px 0 0;color:#7a7a7a;font-size:10px;}
.users-toolbar{display:flex;align-items:center;gap:9px;}
.users-search{width:190px;height:31px;padding:0 10px;border:0;border-radius:8px;background:#eee;color:#344054;font:inherit;font-size:10px;}
.users-add{height:31px;padding:0 12px;border:0;border-radius:7px;background:#164ff0;color:#fff;font:inherit;font-size:10px;font-weight:600;cursor:pointer;white-space:nowrap;}.users-add:hover{background:#1242ce;}
.users-notice{margin:10px 0 0;padding:10px 13px;border:1px solid #b7e2cf;border-radius:6px;background:#effaf4;color:#176b46;font-size:12px;}.users-notice-warning{border-color:#f0d69c;background:#fff8e8;color:#805b11;}
.users-table-wrap{margin-top:15px;overflow-x:auto;border-radius:8px;background:#fff;}.users-table{width:100%;border-collapse:collapse;text-align:left;}.users-table th{height:34px;padding:0 18px;background:#edf3ff;color:#252b38;font-size:10px;font-weight:700;text-transform:uppercase;}.users-table td{min-height:40px;padding:9px 18px;border-bottom:1px solid #ededed;color:#777;font-size:10px;}.users-table tr:last-child td{border-bottom:0;}.users-table th:nth-child(1){width:18%;}.users-table th:nth-child(2){width:22%;}.users-table th:nth-child(3){width:15%;}.users-table th:nth-child(4){width:18%;}.users-table th:nth-child(5){width:12%;}.users-empty{text-align:center!important;padding:26px!important;color:#858585!important;}
.user-password{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;color:#273142;}
.user-status{display:inline-flex;align-items:center;gap:7px;padding:4px 9px;border-radius:999px;font-size:10px;white-space:nowrap;}.user-status::before{width:9px;height:9px;border-radius:50%;background:currentColor;content:"";}.user-status-active{background:#bce8ca;color:#397345;}.user-status-inactive{background:#dedede;color:#777;}
.user-status-form{margin:0;}.user-status-button{min-height:27px;padding:0 9px;border:1px solid #e4e5e8;border-radius:7px;background:#fff;color:#273142;font:inherit;font-size:10px;cursor:pointer;white-space:nowrap;}.user-status-button:hover{background:#f6f7f8;}
.users-pagination{padding:12px 16px;background:#fff;}
.user-modal{width:min(calc(100% - 32px),420px);max-height:calc(100% - 32px);overflow-y:auto;padding:0;border:0;border-radius:18px;background:#fff;color:#202124;box-shadow:0 18px 55px rgba(20,30,50,.22);}.user-modal::backdrop{background:rgba(28,35,48,.42);}.user-modal-header{min-height:44px;padding:10px 18px;background:#164ff0;display:flex;align-items:center;justify-content:space-between;}.user-modal-header h2{margin:0;color:#fff;font-size:13px;font-weight:600;}.user-modal-close{width:25px;height:25px;padding:0;border:0;background:transparent;color:#fff;font-size:25px;line-height:1;cursor:pointer;}
.user-form{padding:15px 22px 19px;}.user-field{margin-bottom:10px;}.user-field label{display:block;margin-bottom:4px;color:#657084;font-size:10px;font-weight:500;}.user-field input,.user-field select{width:100%;height:34px;padding:0 10px;border:1px solid transparent;border-radius:6px;background:#e8e8e8;color:#202124;font:inherit;font-size:12px;}.user-field input:focus,.user-field select:focus{outline:2px solid #9db3ff;outline-offset:1px;border-color:#6684ff;background:#fff;}.user-error{margin:4px 0 0;color:#c43d49;font-size:10px;}.user-form-actions{padding-top:5px;}.user-save{width:100%;height:34px;border:0;border-radius:999px;background:#164ff0;color:#fff;font:inherit;font-size:11px;cursor:pointer;}.user-save:disabled{background:#aab8dc;cursor:not-allowed;}
.user-coordinate-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}.user-coordinate-fields .user-field{min-width:0;}
@media(max-width:700px){.users-content{padding:12px;}.users-heading{align-items:flex-start;flex-direction:column;}.users-toolbar{width:100%;}.users-search{flex:1;min-width:0;}.users-table th,.users-table td{padding-right:12px;padding-left:12px;}.users-table{min-width:670px;}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('admin.partials.navigation', ['activePage' => 'pengguna'])
  <div class="admin-main">
    @include('admin.partials.topbar', ['title' => 'Pengguna'])
    <main class="users-content">
      <section class="users-heading" aria-labelledby="users-title">
        <div>
          <h1 id="users-title">Pengguna</h1>
          <p>Akun Operator OPD dibuat oleh Admin dan terhubung ke satu OPD</p>
        </div>
        <div class="users-toolbar">
          <form method="GET" action="{{ route('admin.users.index') }}">
            <input class="users-search" type="search" name="search" value="{{ $search }}" placeholder="Cari nama atau opd..." aria-label="Cari nama, email, atau OPD">
          </form>
          <button class="users-add" type="button" id="addUser">+ Tambah Pengguna</button>
        </div>
      </section>

      @if (session('status'))
        <p class="users-notice" role="status">{{ session('status') }}</p>
      @endif
      @if (session('portal_access_warning'))
        <p class="users-notice users-notice-warning" role="alert">Akun belum mendapat akses portal. Pastikan akun operator aktif dan terhubung ke Perangkat Daerah.</p>
      @endif
      @if ($organizations->isEmpty())
        <p class="users-notice users-notice-warning" role="status">Belum ada Perangkat Daerah. Tambahkan OPD terlebih dahulu sebelum membuat akun operator.</p>
      @endif

      <div class="users-table-wrap">
        <table class="users-table">
          <thead>
            <tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Password</th><th scope="col">OPD</th><th scope="col">Status</th><th scope="col">Aksi</th></tr>
          </thead>
          <tbody>
            @forelse ($users as $user)
              <tr>
                <td>{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td><span class="user-password">{{ $user->password_visible ?? '—' }}</span></td>
                <td>{{ $user->organization?->name ?? '—' }}</td>
                <td><span class="user-status {{ $user->is_active ? 'user-status-active' : 'user-status-inactive' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td>
                  <form class="user-status-form" method="POST" action="{{ route('admin.users.status', $user) }}">
                    @csrf
                    @method('PATCH')
                    <button class="user-status-button" type="submit">{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td class="users-empty" colspan="6">Belum ada akun operator.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if ($users->hasPages())
        <div class="users-pagination">{{ $users->links() }}</div>
      @endif
    </main>
  </div>
</div>

<dialog class="user-modal" id="userModal" aria-labelledby="userModalTitle">
  <div class="user-modal-header">
    <h2 id="userModalTitle">Tambah Pengguna</h2>
    <button class="user-modal-close" type="button" data-close-user-modal aria-label="Tutup">&times;</button>
  </div>
  <form class="user-form" method="POST" action="{{ route('admin.users.store') }}">
    @csrf
    <div class="user-field">
      <label for="userOrganization">Perangkat Daerah</label>
      <select id="userOrganization" name="organization_id" required>
        <option value="">Pilih Perangkat Daerah</option>
        @foreach ($organizations as $organization)
          <option value="{{ $organization->getKey() }}" data-email-source="{{ $organization->alias ?: $organization->name }}" @selected((string) old('organization_id') === (string) $organization->getKey())>{{ $organization->name }}</option>
        @endforeach
      </select>
      @error('organization_id')<p class="user-error">{{ $message }}</p>@enderror
    </div>
    <div class="user-field">
      <label for="userEmail">Email</label>
      <input id="userEmail" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required>
      @error('email')<p class="user-error">{{ $message }}</p>@enderror
    </div>
    <div class="user-field">
      <label for="userPassword">Password</label>
      <input id="userPassword" name="password" type="password" minlength="8" maxlength="255" autocomplete="new-password" required>
      @error('password')<p class="user-error">{{ $message }}</p>@enderror
    </div>
    <div class="user-coordinate-fields"></div>
    <div class="user-form-actions">
      <button class="user-save" type="submit" @disabled($organizations->isEmpty())>Tambah Pengguna</button>
    </div>
  </form>
</dialog>
@endsection

@section('scripts')
<script nonce="{{ $cspNonce }}">
const userModal = document.getElementById('userModal');
const userEmail = document.getElementById('userEmail');
const userOrganization = document.getElementById('userOrganization');

function suggestOrganizationEmail() {
  const emailSource = userOrganization.selectedOptions[0]?.dataset.emailSource;
  const emailPrefix = emailSource?.toLowerCase().replace(/[^a-z0-9]/g, '');

  if (emailPrefix) {
    userEmail.value = `${emailPrefix}@opd.com`;
  }
}

userOrganization.addEventListener('change', suggestOrganizationEmail);
document.getElementById('addUser').addEventListener('click', () => userModal.showModal());
document.querySelectorAll('[data-close-user-modal]').forEach((button) => {
  button.addEventListener('click', () => userModal.close());
});
if (@json($errors->any())) {
  if (!userEmail.value) {
    suggestOrganizationEmail();
  }
  userModal.showModal();
}
</script>
@endsection

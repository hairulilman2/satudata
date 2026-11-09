@extends('layouts.app')

@section('title', 'Profil Operator — Satu Data Sulteng')

@section('styles')
@include('admin.partials.styles')
<style>
.profile-page{width:min(100% - 40px,900px);margin:0 auto;padding:36px 0 48px;}
.profile-heading{margin-bottom:22px;padding:20px 22px;border-radius:12px;background:#fff;}
.profile-heading h1{margin:0;color:#172235;font-size:22px;line-height:1.3;}
.profile-heading p,.profile-section>p{margin:6px 0 0;color:#65748b;font-size:13px;line-height:1.5;}
.profile-form{display:grid;gap:16px;}
.profile-card{padding:22px 24px;border:1px solid #e3eaf2;border-radius:12px;background:#fff;}
.profile-section h2{margin:0;color:#172235;font-size:16px;font-weight:600;}
.profile-fields{display:grid;gap:17px;width:min(100%,576px);margin-top:20px;}
.profile-field label{display:block;margin-bottom:6px;color:#46546a;font-size:13px;font-weight:500;}
.profile-field input,.profile-field select,.profile-field textarea{display:block;width:100%;padding:0 12px;border:1px solid #d8e0ea;border-radius:7px;background:#fff;color:#172235;font:inherit;font-size:14px;box-shadow:0 1px 2px rgba(16,24,40,.04);}
.profile-field input,.profile-field select{height:42px;}
.profile-field textarea{min-height:112px;padding:11px 12px;resize:vertical;line-height:1.5;}
.profile-field input:focus,.profile-field select:focus,.profile-field textarea:focus{outline:2px solid #6684ff;outline-offset:1px;border-color:#6684ff;}
.profile-password{position:relative;}
.profile-password input{padding-right:44px;}
.profile-password-toggle{position:absolute;top:50%;right:6px;display:flex;align-items:center;justify-content:center;width:32px;height:32px;transform:translateY(-50%);border:0;border-radius:7px;background:transparent;color:#7a879b;cursor:pointer;}
.profile-password-toggle:hover{background:#eef2f8;color:#2864e8;}
.profile-password-toggle svg{width:18px;height:18px;}
.profile-password-toggle .icon-eye{display:none;}
.profile-password-toggle.is-visible .icon-eye{display:block;}
.profile-password-toggle.is-visible .icon-eye-off{display:none;}
body.dark .profile-password-toggle:hover{background:#1e2a47;color:#8fb0ff;}
body.dark .profile-field input,body.dark .profile-field select,body.dark .profile-field textarea{border-color:#34415d;background:#0b1429;color:#e4eaf5;}
.profile-error{margin:5px 0 0;color:#c43d49;font-size:12px;}
.profile-feedback-success{margin:5px 0 0;color:#176b46;font-size:12px;}
.profile-photo{display:flex;align-items:center;gap:18px;}
.profile-photo-preview{display:flex;flex:none;align-items:center;justify-content:center;width:76px;height:76px;overflow:hidden;border-radius:50%;background:#e4ebf6;color:#2864e8;}
.profile-photo-preview img{width:100%;height:100%;object-fit:cover;}
.profile-photo-initial{font-size:28px;font-weight:700;line-height:1;}
.profile-photo-input input{display:block;width:100%;height:auto;padding:9px 12px;border:1px dashed #c3cfe0;border-radius:7px;background:#fff;color:#172235;font:inherit;font-size:13px;cursor:pointer;}
.profile-hint{margin:6px 0 0;color:#65748b;font-size:12px;line-height:1.4;}
body.dark .profile-photo-preview{background:#1e2a47;color:#8fb0ff;}
body.dark .profile-photo-input input{border-color:#34415d;background:#0b1429;color:#e4eaf5;}
.profile-status,.profile-notice{margin:0 0 16px;padding:11px 14px;border-radius:7px;font-size:13px;}
.profile-status{border:1px solid #b7e2cf;background:#effaf4;color:#176b46;}
.profile-notice{border:1px solid #cbd9ff;background:#f0f5ff;color:#284b9b;}
.profile-actions{display:flex;justify-content:flex-start;padding:0 24px;}
.profile-submit{min-height:40px;padding:0 18px;border:0;border-radius:7px;background:#2864e8;color:#fff;font-size:12px;font-weight:700;letter-spacing:.04em;cursor:pointer;}
.profile-submit:hover{background:#1f55ca;}
.profile-submit:disabled{background:#aebbd0;color:#f5f7fb;cursor:not-allowed;opacity:.8;}
body.dark .profile-submit:disabled{background:#3a4863;color:#aab6cb;}
body.dark .profile-heading,body.dark .profile-card{border-color:#1e2a47;background:#111b35;}
body.dark .profile-heading h1,body.dark .profile-section h2{color:#e4eaf5;}
body.dark .profile-heading p,body.dark .profile-section>p{color:#8998b6;}
@media(max-width:600px){.profile-page{width:min(100% - 24px,900px);padding-top:24px;}.profile-heading{padding:18px;}.profile-card{padding:19px 17px;}.profile-actions{padding:0 17px;}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('operator.partials.navigation', ['activePage' => null])
  <div class="admin-main">
    @include('operator.partials.topbar', ['title' => 'Profil'])
    <main class="profile-page">
      <header class="profile-heading">
        <h1>PROFIL</h1>
        <p>Kelola informasi akun dan keamanan</p>
      </header>

      @if ($requiresCompletion)
        <p class="profile-notice" role="status">Lengkapi profil dan deskripsi OPD Anda sebelum melanjutkan ke halaman lainnya.</p>
      @endif
      @if (session('status'))
        <p class="profile-status" role="status">{{ session('status') }}</p>
      @endif

      <form class="profile-form" method="POST" action="{{ route('operator.profile.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <section class="profile-card profile-section" aria-labelledby="profile-information-title">
          <h2 id="profile-information-title">Informasi Profil</h2>
          <p>Perbarui informasi profil, deskripsi OPD, dan alamat email Anda.</p>

          <div class="profile-fields">
            <div class="profile-field">
              <label for="profile_photo">Foto Profil</label>
              <div class="profile-photo">
                <span class="profile-photo-preview" id="profilePhotoPreview">
                  @if ($user->profile_photo_path)
                    <img src="{{ Storage::disk('public')->url($user->profile_photo_path) }}" alt="Foto profil {{ $user->name }}">
                  @else
                    <img src="{{ asset('image/logo-sulteng.png') }}" alt="Logo Sulawesi Tengah">
                  @endif
                </span>
                <div class="profile-photo-input">
                  <input id="profile_photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp">
                  <p class="profile-hint">Format JPG, PNG, atau WebP. Maksimal 2 MB.</p>
                </div>
              </div>
              @error('profile_photo')<p class="profile-error">{{ $message }}</p>@enderror
            </div>
            @if ($organization)
              <div class="profile-field">
                <label for="organization_name">Nama Lengkap Satuan</label>
                <input id="organization_name" name="organization_name" type="text" value="{{ old('organization_name', $organization->name) }}" autocomplete="organization" maxlength="255" required>
                <p class="profile-hint">Tuliskan nama resmi satuan secara lengkap, bukan singkatan.</p>
                @error('organization_name')<p class="profile-error">{{ $message }}</p>@enderror
              </div>
            @endif
            <div class="profile-field">
              <label for="email">Email</label>
              <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" required>
              @error('email')<p class="profile-error">{{ $message }}</p>@enderror
            </div>
            <div class="profile-field">
              <label for="profile_description">Deskripsi Profil / OPD</label>
              <textarea id="profile_description" name="profile_description" maxlength="2000" required>{{ old('profile_description', $user->profile_description) }}</textarea>
              @error('profile_description')<p class="profile-error">{{ $message }}</p>@enderror
            </div>
            <div class="profile-field">
              <label for="organization_category">Kategori</label>
              <select id="organization_category" name="organization_category">
                <option value="">Pilih kategori</option>
                <option value="Organisasi" @selected(old('organization_category', $organization?->organization_category) === 'Organisasi')>Organisasi</option>
                <option value="Pemerintahan" @selected(old('organization_category', $organization?->organization_category) === 'Pemerintahan')>Pemerintahan</option>
                <option value="Sekretariat" @selected(old('organization_category', $organization?->organization_category) === 'Sekretariat')>Sekretariat</option>
                <option value="Inspektorat" @selected(old('organization_category', $organization?->organization_category) === 'Inspektorat')>Inspektorat</option>
                <option value="Unsur Badan" @selected(old('organization_category', $organization?->organization_category) === 'Unsur Badan')>Unsur Badan</option>
                <option value="Unsur Dinas" @selected(old('organization_category', $organization?->organization_category) === 'Unsur Dinas')>Unsur Dinas</option>
              </select>
              @error('organization_category')<p class="profile-error">{{ $message }}</p>@enderror
            </div>
            <div class="profile-field">
              <label for="head_name">Kepala Dinas/Ketua Organiasi</label>
              <input id="head_name" name="head_name" type="text" value="{{ old('head_name', $organization?->head_name) }}" maxlength="255">
              @error('head_name')<p class="profile-error">{{ $message }}</p>@enderror
            </div>
            <div class="profile-field">
              <label for="address">Alamat</label>
              <textarea id="address" name="address" maxlength="1000">{{ old('address', $organization?->address) }}</textarea>
              @error('address')<p class="profile-error">{{ $message }}</p>@enderror
            </div>
            <div class="profile-field">
              <label for="website">Website (Opsional)</label>
              <input id="website" name="website" type="url" value="{{ old('website', $organization?->website) }}" maxlength="255" placeholder="https://contoh.go.id">
              <p class="profile-hint">Kosongkan jika OPD belum memiliki website.</p>
              @error('website')<p class="profile-error">{{ $message }}</p>@enderror
            </div>
            <div class="profile-field">
              <label for="organization_email">Email resmi</label>
              <input id="organization_email" name="organization_email" type="email" value="{{ old('organization_email', $organization?->organization_email) }}" maxlength="255">
              @error('organization_email')<p class="profile-error">{{ $message }}</p>@enderror
            </div>
            <div class="profile-field">
              <label for="phone">Telepon OPD</label>
              <input id="phone" name="phone" type="text" inputmode="numeric" pattern="[0-9]*" value="{{ old('phone', $organization?->phone) }}" maxlength="50">
              @error('phone')<p class="profile-error">{{ $message }}</p>@enderror
            </div>
          </div>
        </section>

        <section class="profile-card profile-section" aria-labelledby="profile-password-title">
          <h2 id="profile-password-title">Ubah Password</h2>
          <p>Isi bagian ini hanya jika ingin mengganti password.</p>

          <div class="profile-fields">
            <div class="profile-field">
              <label for="new_password">Password Baru</label>
              <div class="profile-password">
                <input id="new_password" name="new_password" type="password" autocomplete="new-password">
                <button type="button" class="profile-password-toggle" data-password-toggle aria-label="Tampilkan password">
                  <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                  <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </button>
              </div>
              @error('new_password')<p class="profile-error">{{ $message }}</p>@enderror
              <p class="profile-hint" data-password-feedback aria-live="polite" hidden></p>
            </div>
            <div class="profile-field">
              <label for="new_password_confirmation">Konfirmasi Password</label>
              <div class="profile-password">
                <input id="new_password_confirmation" name="new_password_confirmation" type="password" autocomplete="new-password">
                <button type="button" class="profile-password-toggle" data-password-toggle aria-label="Tampilkan password">
                  <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                  <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </button>
              </div>
              <p class="profile-error" data-password-match-feedback role="status" aria-live="polite" hidden></p>
            </div>
          </div>
        </section>

        <div class="profile-actions">
          <button class="profile-submit" type="submit">SIMPAN</button>
        </div>
      </form>
    </main>
  </div>
</div>
@endsection

@section('scripts')
<script nonce="{{ $cspNonce }}">
(function () {
  var input = document.getElementById('profile_photo');
  var preview = document.getElementById('profilePhotoPreview');
  if (!input || !preview) return;

  input.addEventListener('change', function () {
    var file = input.files && input.files[0];
    if (!file) return;
    var reader = new FileReader();
    reader.onload = function (event) {
      preview.innerHTML = '<img src="' + event.target.result + '" alt="Pratinjau foto profil">';
    };
    reader.readAsDataURL(file);
  });
})();

(function () {
  var input = document.getElementById('phone');
  if (!input) return;

  input.addEventListener('input', function () {
    input.value = input.value.replace(/[^0-9]/g, '');
  });
})();

document.querySelectorAll('[data-password-toggle]').forEach(function (toggle) {
  toggle.addEventListener('click', function () {
    var input = toggle.parentElement.querySelector('input');
    if (!input) return;

    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    toggle.classList.toggle('is-visible', show);
    toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
  });
});

(function () {
  var password = document.getElementById('new_password');
  var confirmation = document.getElementById('new_password_confirmation');
  var requirements = document.querySelector('[data-password-feedback]');
  var matchFeedback = document.querySelector('[data-password-match-feedback]');
  var saveButton = document.querySelector('.profile-submit');
  if (!password || !confirmation || !requirements || !matchFeedback || !saveButton) return;

  function updatePasswordFeedback() {
    var value = password.value;
    if (!value) {
      requirements.hidden = true;
      requirements.textContent = '';
    } else {
      var missing = [];
      if (!/[0-9]/.test(value)) missing.push('angka');
      if (!/[^A-Za-z0-9]/.test(value)) missing.push('simbol');

      requirements.hidden = false;
      requirements.classList.toggle('profile-feedback-success', missing.length === 0);
      requirements.classList.toggle('profile-error', missing.length > 0);
      requirements.textContent = missing.length
        ? 'Password harus mengandung minimal 1 ' + missing.join(' dan 1 ') + '.'
        : 'Password sudah memenuhi syarat angka dan simbol.';
    }

    var hasConfirmation = confirmation.value.length > 0;
    var hasPasswordInput = value.length > 0 || hasConfirmation;
    matchFeedback.hidden = !value || !hasConfirmation;
    matchFeedback.classList.toggle('profile-feedback-success', password.value === confirmation.value);
    matchFeedback.classList.toggle('profile-error', password.value !== confirmation.value);
    matchFeedback.textContent = password.value === confirmation.value
      ? 'Konfirmasi password cocok.'
      : 'Konfirmasi password tidak cocok.';
    saveButton.disabled = hasPasswordInput && password.value !== confirmation.value;
  }

  password.addEventListener('input', updatePasswordFeedback);
  confirmation.addEventListener('input', updatePasswordFeedback);
  updatePasswordFeedback();
})();
</script>
@endsection

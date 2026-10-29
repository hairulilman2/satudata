@extends('layouts.app')

@section('title', 'Profil — Satu Data Sulteng')

@section('styles')
<style>
:root{--profile-ink:#172235;--profile-muted:#65748b;--profile-line:#d8e0ea;--profile-bg:#f0f4f8;--profile-blue:#2864e8;}
*{box-sizing:border-box;}
body{min-height:100vh;margin:0;background:var(--profile-bg);color:var(--profile-ink);font-family:Inter,"Segoe UI",sans-serif;}
.profile-page{width:min(100% - 40px,900px);margin:0 auto;padding:76px 0 36px;}
.profile-back{position:fixed;top:20px;left:20px;z-index:100;display:inline-flex;align-items:center;gap:8px;height:40px;padding:0 16px;border-radius:999px;background:var(--profile-blue);color:#fff;font-size:13px;font-weight:600;text-decoration:none;box-shadow:0 6px 16px rgba(40,100,232,.28);transition:background .2s ease,transform .2s ease;}
.profile-back:hover{background:#1f55ca;transform:translateX(-3px);}
.profile-back svg{width:16px;height:16px;}
.profile-heading{margin-bottom:24px;}
.profile-heading h1{margin:0;font-size:22px;line-height:1.3;font-weight:700;}
.profile-heading p,.profile-section p{margin:6px 0 0;color:var(--profile-muted);font-size:13px;line-height:1.5;}
.profile-form{display:grid;gap:24px;}
.profile-card{padding:26px 24px;border:1px solid rgba(21,38,64,.04);border-radius:16px;background:#fff;box-shadow:0 2px 8px rgba(28,48,78,.04);}
.profile-section h2{margin:0;font-size:17px;font-weight:600;}
.profile-fields{display:grid;gap:20px;width:min(100%,576px);margin-top:24px;}
.profile-field label{display:block;margin-bottom:6px;color:#46546a;font-size:13px;font-weight:500;}
.profile-field input{display:block;width:100%;height:44px;padding:0 12px;border:1px solid var(--profile-line);border-radius:7px;background:#fff;color:var(--profile-ink);font:inherit;font-size:14px;box-shadow:0 1px 2px rgba(16,24,40,.04);}
.profile-field input:focus{outline:2px solid #6684ff;outline-offset:1px;border-color:#6684ff;}
.profile-password{position:relative;}
.profile-password input{padding-right:44px;}
.profile-password-toggle{position:absolute;top:50%;right:6px;display:flex;align-items:center;justify-content:center;width:32px;height:32px;transform:translateY(-50%);border:0;border-radius:7px;background:transparent;color:#7a879b;cursor:pointer;}
.profile-password-toggle:hover{background:#eef2f8;color:#2864e8;}
.profile-password-toggle svg{width:18px;height:18px;}
.profile-password-toggle .icon-eye{display:none;}
.profile-password-toggle.is-visible .icon-eye{display:block;}
.profile-password-toggle.is-visible .icon-eye-off{display:none;}
.profile-error{margin:5px 0 0;color:#c43d49;font-size:12px;}
.profile-feedback-success{margin:5px 0 0;color:#176b46;font-size:12px;}
.profile-photo{display:flex;align-items:center;gap:18px;}
.profile-photo-preview{display:flex;flex:none;align-items:center;justify-content:center;width:76px;height:76px;overflow:hidden;border-radius:50%;background:#e4ebf6;color:var(--profile-blue);}
.profile-photo-preview img{width:100%;height:100%;object-fit:cover;}
.profile-photo-initial{font-size:28px;font-weight:700;line-height:1;}
.profile-photo-input input{display:block;width:100%;height:auto;padding:9px 12px;border:1px dashed #c3cfe0;border-radius:7px;background:#fff;color:var(--profile-ink);font:inherit;font-size:13px;cursor:pointer;}
.profile-hint{margin:6px 0 0;color:var(--profile-muted);font-size:12px;line-height:1.4;}
.profile-status{margin:0 0 20px;padding:11px 14px;border:1px solid #b7e2cf;border-radius:7px;background:#effaf4;color:#176b46;font-size:13px;}
.profile-actions{display:flex;justify-content:flex-start;padding:0 24px;}
.profile-submit{min-height:42px;padding:0 18px;border:0;border-radius:7px;background:var(--profile-blue);color:#fff;font-size:12px;font-weight:700;letter-spacing:.04em;cursor:pointer;}
.profile-submit:hover{background:#1f55ca;}
@media(max-width:600px){.profile-page{width:min(100% - 24px,900px);padding-top:72px;}.profile-back{top:14px;left:14px;height:36px;padding:0 14px;font-size:12px;}.profile-heading{margin-bottom:18px;}.profile-card{padding:21px 18px;border-radius:12px;}.profile-fields{gap:17px;margin-top:20px;}.profile-actions{padding:0 18px;}}
</style>
@endsection

@section('content')
<main class="profile-page">
  <a class="profile-back" href="{{ route('admin.dashboard') }}" aria-label="Kembali ke Dashboard Admin">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg>
    <span>Kembali</span>
  </a>
  <header class="profile-heading">
    <h1>PROFIL</h1>
    <p>Kelola informasi akun dan keamanan</p>
  </header>

  @if (session('status'))
    <p class="profile-status" role="status">{{ session('status') }}</p>
  @endif

  <form class="profile-form" method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <section class="profile-card profile-section" aria-labelledby="profile-information-title">
      <h2 id="profile-information-title">Informasi Profil</h2>
      <p>Perbarui informasi profil akun dan alamat email Anda.</p>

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
        <div class="profile-field">
          <label for="name">Nama</label>
          <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" autocomplete="name" required>
          @error('name')<p class="profile-error">{{ $message }}</p>@enderror
        </div>
        <div class="profile-field">
          <label for="email">Email</label>
          <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" required>
          @error('email')<p class="profile-error">{{ $message }}</p>@enderror
        </div>
      </div>
    </section>

    <section class="profile-card profile-section" aria-labelledby="profile-password-title">
      <h2 id="profile-password-title">Ubah Password</h2>
      <p>Pastikan akun Anda menggunakan password yang panjang dan acak agar tetap aman.</p>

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
  if (!password || !confirmation || !requirements || !matchFeedback) return;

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
    matchFeedback.hidden = !value || !hasConfirmation;
    matchFeedback.classList.toggle('profile-feedback-success', password.value === confirmation.value);
    matchFeedback.classList.toggle('profile-error', password.value !== confirmation.value);
    matchFeedback.textContent = password.value === confirmation.value
      ? 'Konfirmasi password cocok.'
      : 'Konfirmasi password tidak cocok.';
  }

  password.addEventListener('input', updatePasswordFeedback);
  confirmation.addEventListener('input', updatePasswordFeedback);
})();
</script>
@endsection
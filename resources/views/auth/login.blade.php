<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Satu Data Sulteng</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0;}
html{width:100%;height:100%;}
body{
  font-family:"Inter","Segoe UI",sans-serif;
  background:#fff;
  height:100vh;
  height:100svh;
  position:relative;
  overflow:hidden;
}

body::before{
  content:"";
  position:fixed;inset:0;
  background:linear-gradient(180deg,rgba(30,92,240,.12) 0%,rgba(30,92,240,.2) 100%);
  z-index:0;pointer-events:none;
}

/* ── TOMBOL KEMBALI (PANAH) ── */
.back-btn{
  position:fixed;top:22px;left:22px;z-index:100;
  display:inline-flex;align-items:center;gap:9px;
  height:48px;padding:0 16px;
  background:rgba(255,255,255,.94);
  border:none;
  border-radius:999px;
  color:#1c5cf0;
  font-family:inherit;font-size:14px;font-weight:600;
  text-decoration:none;
  box-shadow:0 8px 24px rgba(16,24,40,.18);
  transition:all .3s ease;
  overflow:hidden;
  width:48px;
}
.back-btn:hover{
  background:#fff;
  transform:translateX(-2px);
  width:auto;
  padding:0 20px 0 16px;
}
.back-btn svg{
  width:20px;height:20px;
  stroke:#1c5cf0;
  fill:none;
  stroke-width:2.5;
  stroke-linecap:round;
  stroke-linejoin:round;
  flex-shrink:0;
}
.back-btn-text{
  white-space:nowrap;
  opacity:0;
  max-width:0;
  transition:opacity .3s ease, max-width .3s ease;
  overflow:hidden;
}
.back-btn:hover .back-btn-text{
  opacity:1;
  max-width:100px;
}

/* ── CONTAINER UTAMA ── */
.login-container{
  position:relative;z-index:5;
  display:grid;
  grid-template-columns:minmax(0,1fr) minmax(0,1fr);
  width:100%;
  height:100vh;
  height:100svh;
  overflow:hidden;
}

/* ── PANEL BRAND ── */
.login-header{
  position:relative;
  isolation:isolate;
  min-width:0;
  padding:40px;
  display:flex;
  flex-direction:column;
  align-items:center;
  justify-content:center;
  text-align:center;
  overflow:hidden;
  background-image:linear-gradient(145deg,rgba(6,24,57,.76),rgba(7,75,153,.65) 52%,rgba(4,105,202,.72)),url('{{ asset("image/gubenur 2.jpg") }}');
  background-position:center;
  background-size:cover;
  background-repeat:no-repeat;
}
.login-header::before,
.login-header::after{
  content:"";
  position:absolute;
  z-index:-1;
  width:min(38vw,440px);
  aspect-ratio:1;
  border:1px solid rgba(255,255,255,.2);
  border-radius:50%;
  pointer-events:none;
}
.login-header::before{
  top:-22%;
  left:-18%;
  box-shadow:0 0 0 34px rgba(255,255,255,.035),0 0 0 68px rgba(255,255,255,.025);
}
.login-header::after{
  right:-24%;
  bottom:-38%;
  width:min(46vw,520px);
  border-color:rgba(255,255,255,.14);
  box-shadow:0 0 0 38px rgba(255,255,255,.03);
}
.login-logo{
  position:relative;
  z-index:1;
  width:88px;height:88px;
  margin:0 auto 20px;
  padding:12px;
  border:1px solid rgba(255,255,255,.62);
  border-radius:24px;
  background:rgba(255,255,255,.94);
  box-shadow:0 16px 36px rgba(0,0,0,.18);
}
.login-logo img{
  width:100%;height:100%;object-fit:contain;
}
.brand-label{
  position:relative;
  z-index:1;
  display:inline-flex;
  align-items:center;
  gap:9px;
  margin-bottom:22px;
  padding:8px 13px;
  border:1px solid rgba(255,255,255,.28);
  border-radius:999px;
  background:rgba(255,255,255,.12);
  color:rgba(255,255,255,.94);
  font-size:10px;
  font-weight:700;
  letter-spacing:1.35px;
  text-transform:uppercase;
  backdrop-filter:blur(8px);
  -webkit-backdrop-filter:blur(8px);
}
.brand-label::before{
  content:"";
  width:7px;
  height:7px;
  border-radius:50%;
  background:#91f2c5;
  box-shadow:0 0 0 4px rgba(145,242,197,.16),0 0 12px rgba(145,242,197,.7);
}
.login-header h1{
  position:relative;
  z-index:1;
  font-size:clamp(22px,2.4vw,32px);font-weight:800;
  letter-spacing:1.8px;color:#fff;
  margin-bottom:10px;
  text-shadow:0 2px 14px rgba(0,0,0,.2);
}
.login-header p{
  position:relative;
  z-index:1;
  max-width:320px;
  font-size:14px;font-weight:500;
  color:rgba(255,255,255,.86);
  line-height:1.7;
  letter-spacing:.2px;
}
.brand-tagline{
  position:relative;
  z-index:1;
  max-width:350px;
  margin-top:26px;
  padding-top:22px;
  color:rgba(255,255,255,.8);
  font-size:13px;
  font-weight:400;
  line-height:1.75;
}
.brand-tagline::before{
  content:"";
  position:absolute;
  top:0;
  left:50%;
  width:42px;
  height:2px;
  transform:translateX(-50%);
  border-radius:2px;
  background:linear-gradient(90deg,rgba(255,255,255,.28),#fff,rgba(255,255,255,.28));
}

/* ── PANEL LOGIN ── */
.login-panel{
  min-width:0;
  padding:40px;
  display:flex;
  align-items:center;
  justify-content:center;
  background:#fff;
}

/* ── CARD ── */
.login-card{
  position:relative;
  width:min(100%,420px);
  padding:40px;
  border:1px solid #eef2f7;
  border-radius:20px;
  background:#fff;
  box-shadow:0 24px 70px rgba(16,24,40,.08),0 3px 10px rgba(16,24,40,.035);
}

/* ── JUDUL CARD ── */
.login-title{
  font-size:25px;font-weight:800;
  color:#101828;text-align:left;
  letter-spacing:-.7px;
  margin-bottom:8px;
}
.login-subtitle{
  margin-bottom:26px;
  color:#667085;
  font-size:14px;
  line-height:1.5;
}

/* ── FORM GROUP ── */
.form-group{margin-bottom:18px;}
.form-label{
  display:block;
  font-size:12px;font-weight:600;
  color:#344054;margin-bottom:8px;
}
.login-error{
  margin-bottom:14px;padding:10px 12px;
  border:1px solid #fecaca;border-radius:8px;
  background:#fef2f2;color:#b91c1c;font-size:12px;line-height:1.5;
}

/* ── INPUT ── */
.input-wrapper{position:relative;}
.input-icon{
  position:absolute;left:16px;top:50%;
  transform:translateY(-50%);
  width:17px;height:17px;color:#98a2b3;z-index:2;
}
.form-input{
  width:100%;height:52px;
  padding:0 44px 0 44px;
  border:1px solid #d0d5dd;
  border-radius:12px;
  background:#fff;
  color:#101828;
  font-family:inherit;font-size:13px;
  outline:none;transition:.2s ease;
}
.form-input::placeholder{color:#98a2b3;}
.form-input:focus{
  border-color:#1c5cf0;
  box-shadow:0 0 0 4px rgba(28,92,240,.1);
  background:#fff;
}
.input-wrapper:focus-within .input-icon{color:#1c5cf0;}

/* ── PASSWORD ── */
.password-wrapper{position:relative;}
.toggle-password{
  position:absolute;right:12px;top:50%;
  transform:translateY(-50%);
  border:none;background:transparent;
  color:#98a2b3;cursor:pointer;
  padding:4px;z-index:5;
  display:flex;align-items:center;
}
.toggle-password:hover{color:#1c5cf0;}
.toggle-password svg{width:17px;height:17px;}

/* ── OPTIONS ROW ── */
.form-options{
  display:flex;align-items:center;
  justify-content:space-between;
  gap:12px;flex-wrap:wrap;
  margin:4px 0 16px;
}
.remember-me{display:flex;align-items:center;gap:7px;}
.remember-me input[type="checkbox"]{
  width:17px;height:17px;
  accent-color:#1c5cf0;cursor:pointer;
}
.remember-me label{font-size:13px;color:#475467;cursor:pointer;}
.forgot-link{
  font-size:13px;color:#1c5cf0;
  text-decoration:none;font-weight:600;
}
.forgot-link:hover{text-decoration:underline;}

/* ── LOGIN BUTTON ── */
.btn-login{
  width:100%;height:50px;
  border:none;border-radius:12px;
  background:linear-gradient(100deg,#1458df,#0879e8);color:#fff;
  font-family:inherit;font-size:14px;font-weight:600;
  cursor:pointer;
  display:flex;align-items:center;justify-content:center;gap:8px;
  box-shadow:0 10px 22px rgba(8,92,220,.22);
  transition:.25s ease;
  margin-bottom:14px;
}
.btn-login:hover{background:linear-gradient(100deg,#1049c4,#0668cb);transform:translateY(-1px);box-shadow:0 12px 26px rgba(8,92,220,.28);}
.btn-login svg{width:17px;height:17px;}

/* ── SECURITY ── */
.security-info{
  display:flex;align-items:center;justify-content:space-between;gap:10px;
  padding:12px 14px;
  background:#f6f9ff;
  border:1px solid #e4ecfb;
  border-radius:12px;
  color:#667085;
  font-size:11.5px;line-height:1.5;
}
.security-left{display:flex;align-items:center;gap:10px;}
.security-info > .security-left > svg{width:20px;height:20px;color:#1c5cf0;flex-shrink:0;}
.security-info strong{
  display:block;color:#1d4ed8;
  margin-bottom:2px;font-size:12.5px;font-weight:700;
}
.security-check{
  width:30px;height:30px;border-radius:50%;
  background:#e4edff;display:flex;
  align-items:center;justify-content:center;flex-shrink:0;
}
.security-check svg{width:15px;height:15px;color:#1c5cf0;stroke-width:2.5;}

/* ── RESPONSIVE ── */
@media(max-width:760px){
  .login-container{
    grid-template-columns:1fr;
  }
  .login-header{
    display:none;
  }
  .login-panel{
    height:100%;
    padding:24px 20px;
    border-radius:0;
  }
  .login-card{padding:26px 22px;border-radius:18px;}
  .login-title{font-size:22px;}
  .back-btn{padding:0 16px 0 13px;height:44px;font-size:13px;top:16px;left:16px;}
}
@media(max-height:700px){
  .login-panel{padding-top:16px;padding-bottom:16px;}
  .login-card{padding-top:20px;padding-bottom:20px;}
  .login-subtitle{margin-bottom:16px;}
  .form-group{margin-bottom:12px;}
  .form-input{height:44px;}
  .form-options{margin-bottom:12px;}
  .btn-login{height:42px;margin-bottom:10px;}
  .security-info{padding:8px 10px;}
}
</style>
</head>
<body>

<!-- TOMBOL KEMBALI (PANAH) -->
<a href="{{ url('/') }}" class="back-btn" title="Kembali ke Dashboard">
  <svg viewBox="0 0 24 24" aria-hidden="true">
    <path d="M19 12H5"/>
    <path d="M12 19l-7-7 7-7"/>
  </svg>
  <span class="back-btn-text">Kembali</span>
</a>

<!-- CONTAINER -->
<div class="login-container">

  <!-- PANEL BRAND -->
  <div class="login-header">
    <span class="brand-label">Portal Data Sulawesi Tengah</span>
    <div class="login-logo">
      <img src="{{ asset('image/logo-sulteng.png') }}" alt="Logo Sulawesi Tengah">
    </div>
    <h1>SATU DATA</h1>
    <p>Provinsi Sulawesi Tengah</p>
    <div class="brand-tagline">Mengenal Sulawesi Tengah melalui data yang terpadu dan mudah diakses.</div>
  </div>

  <!-- PANEL LOGIN -->
  <main class="login-panel">
    <div class="login-card">
    <h2 class="login-title">Halo!</h2>
    <p class="login-subtitle">Masuk untuk melanjutkan ke Satu Data Sulteng.</p>

    @if ($errors->any())
      <div class="login-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('login') }}" method="POST">
      @csrf

      <!-- EMAIL -->
      <div class="form-group">
        <label class="form-label" for="email">Email</label>
        <div class="input-wrapper">
          <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="5" width="18" height="14" rx="2"/>
            <path d="m3 7 9 6 9-6"/>
          </svg>
             <input type="email" id="email" name="email" class="form-input"
               value="{{ old('email') }}" placeholder="Alamat email" autocomplete="username" required>
        </div>
      </div>

      <!-- PASSWORD -->
      <div class="form-group">
        <label class="form-label" for="password">Kata Sandi</label>
        <div class="password-wrapper">
          <div class="input-wrapper">
            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="3" y="11" width="18" height="11" rx="2"/>
              <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
                 <input type="password" id="password" name="password" class="form-input"
                   placeholder="Kata sandi" autocomplete="current-password" required>
          </div>
          <button type="button" class="toggle-password" id="toggle-password" aria-label="Tampilkan kata sandi">
            <svg id="eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
          </button>
        </div>
      </div>

      <!-- OPTIONS -->
      <div class="form-options">
        <div class="remember-me">
          <input type="checkbox" id="remember" name="remember">
          <label for="remember">Ingat saya</label>
        </div>
        <a href="#" class="forgot-link">Lupa kata sandi?</a>
      </div>

      <!-- LOGIN BUTTON -->
      <button type="submit" class="btn-login">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
          <path d="M10 17l5-5-5-5"/>
          <path d="M15 12H3"/>
        </svg>
        Masuk
      </button>
    </form>

    <!-- SECURITY -->
    <div class="security-info">
      <div class="security-left">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
        </svg>
        <div>
          <strong>Akses aman dengan akun terverifikasi</strong>
          <span>Hanya pengguna berwenang yang dapat masuk.</span>
        </div>
      </div>
      <div class="security-check">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
        </svg>
      </div>
    </div>

    </div><!-- /card -->
  </main><!-- /panel login -->
</div><!-- /container -->

<script nonce="{{ $cspNonce }}">
document.getElementById('toggle-password').addEventListener('click', function () {
  const password = document.getElementById('password');
  const eyeIcon = document.getElementById('eye-icon');
  const showPassword = password.type === 'password';

  password.type = showPassword ? 'text' : 'password';
  this.setAttribute('aria-label', showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
  eyeIcon.innerHTML = showPassword
    ? '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>'
    : '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>';
});
</script>
</body>
</html>
@extends('layouts.app')

@section('title', 'Dashboard Admin — Satu Data Sulteng')

@section('styles')
<style>
.portal-dashboard{max-width:1240px;margin:0 auto;padding:44px 24px 72px;}
.portal-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;margin-bottom:28px;}
.portal-eyebrow{margin:0 0 8px;color:#2563eb;font-size:12px;font-weight:700;text-transform:uppercase;}
.portal-heading h1{margin:0;color:#101828;font-size:30px;}
.portal-heading p{margin:8px 0 0;color:#667085;font-size:14px;}
.portal-role{padding:7px 12px;border-radius:999px;background:#e8f0fe;color:#1c5cf0;font-size:12px;font-weight:700;}
.portal-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;}
.portal-card{display:block;padding:22px;border:1px solid #e4e9f2;border-radius:12px;background:#fff;color:inherit;transition:border-color .2s,transform .2s;}
.portal-card:hover{transform:translateY(-2px);border-color:#7ea2ff;}
.portal-card-icon{display:grid;width:40px;height:40px;place-items:center;border-radius:10px;background:#e8f0fe;color:#1c5cf0;}
.portal-card-icon svg{width:20px;height:20px;}
.portal-card h2{margin:18px 0 6px;color:#101828;font-size:17px;}
.portal-card p{margin:0;color:#667085;font-size:13px;line-height:1.6;}
.portal-card-link{display:inline-block;margin-top:16px;color:#1c5cf0;font-size:12px;font-weight:700;}
body.dark .portal-heading h1,body.dark .portal-card h2{color:#e4eaf5;}
body.dark .portal-heading p,body.dark .portal-card p{color:#8998b6;}
body.dark .portal-card{background:#111b35;border-color:#1e2a47;}
body.dark .portal-card-icon{background:#1b2d50;color:#79a6ff;}
body.dark .portal-role{background:#1b2d50;color:#9db9ff;}
@media(max-width:760px){.portal-grid{grid-template-columns:1fr;}.portal-heading{align-items:flex-start;flex-direction:column;}.portal-heading h1{font-size:25px;}}
</style>
@endsection

@section('content')
<main class="portal-dashboard">
  <div class="portal-heading">
    <div>
      <p class="portal-eyebrow">Ruang administrasi</p>
      <h1>Dashboard Admin</h1>
      <p>Selamat datang, {{ auth()->user()->name }}. Kelola portal Satu Data Sulawesi Tengah.</p>
    </div>
    <span class="portal-role">Administrator</span>
  </div>
  <div class="portal-grid">
    <a class="portal-card" href="{{ route('dataset') }}">
      <span class="portal-card-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/></svg></span>
      <h2>Dataset</h2><p>Lihat halaman dataset publik dan persiapkan pengelolaan katalog.</p><span class="portal-card-link">Buka dataset &rarr;</span>
    </a>
    <a class="portal-card" href="{{ route('organisasi') }}">
      <span class="portal-card-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="10" width="7" height="11"/><rect x="14" y="4" width="7" height="17"/></svg></span>
      <h2>Organisasi</h2><p>Lihat daftar produsen data dan halaman organisasi publik.</p><span class="portal-card-link">Buka organisasi &rarr;</span>
    </a>
    <div class="portal-card">
      <span class="portal-card-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
      <h2>Akun aktif</h2><p>{{ auth()->user()->email }}</p><span class="portal-card-link">Akses administrator</span>
    </div>
  </div>
</main>
@endsection


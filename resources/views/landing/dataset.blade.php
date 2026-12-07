<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $organization ? 'Dataset '.$organization->name.' - Satu Data Sulawesi Tengah' : 'Dataset - Satu Data Sulawesi Tengah' }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{
  --blue-900:#0a2472;
  --blue-800:#0e3aa3;
  --blue-700:#1447c9;
  --blue-600:#1c5cf0;
  --blue-500:#2f6fed;
  --blue-400:#5b8bff;
  --blue-100:#e8f0fe;
  --blue-50:#f2f7ff;
  --ink-900:#101828;
  --ink-700:#344054;
  --ink-500:#667085;
  --ink-300:#d0d5dd;
  --ink-100:#eef1f6;
  --white:#ffffff;
  --ease:cubic-bezier(.22,.61,.36,1);
}

*{box-sizing:border-box;}
html{scroll-behavior:smooth;}
body{
  margin:0;
  font-family:"Inter","Segoe UI",system-ui,-apple-system,sans-serif;
  color:var(--ink-900);
  background:#f7f9fc;
  -webkit-font-smoothing:antialiased;
}
body.dark{background:#0b1220; color:#e7ecf5;}
a{color:inherit;text-decoration:none;}
button{font-family:inherit;}
img{max-width:100%;display:block;}

.wrap{max-width:1240px;margin:0 auto;padding:0 24px;}

/* NAVBAR */
.site-header{
  position:sticky;
  top:0;
  z-index:50;
  background:#fff;
  border-bottom:1px solid #e5e7eb;
  box-shadow:0 1px 2px rgba(0,0,0,0.02);
}
.site-header .wrap{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:20px;
  height:68px;
}
.brand{
  display:flex;
  align-items:center;
  gap:12px;
  flex-shrink:0;
}
.brand .logo-mark-wrap{
  width:40px;
  height:40px;
  flex-shrink:0;
}
.brand .logo-mark-wrap img{
  width:100%;
  height:100%;
  object-fit:contain;
  border-radius:8px;
}
.brand .brand-text{line-height:1.15;}
.brand .brand-text b{
  display:block;
  font-size:14px;
  color:#2563eb;
  font-weight:800;
  letter-spacing:0;
  margin:0;
}
.brand .brand-text span{
  display:block;
  font-size:10px;
  color:#64748b;
  letter-spacing:.02em;
  font-weight:500;
}

.main-nav{
  display:flex;
  align-items:center;
  gap:4px;
  flex:0 0 auto;
}
.main-nav a{
  display:flex;
  align-items:center;
  gap:6px;
  padding:8px 14px;
  border-radius:8px;
  font-size:13.5px;
  font-weight:600;
  color:#475569;
  transition:all .2s cubic-bezier(.4,0,.2,1);
  white-space:nowrap;
}
.main-nav a:hover{
  background:#eff6ff;
  color:#2563eb;
}
.main-nav a.active{
  background:#2563eb;
  color:#fff;
  box-shadow:0 2px 8px rgba(37,99,235,.3);
}
.main-nav a.active:hover{
  background:#1d4ed8;
}
.main-nav svg{
  width:15px;
  height:15px;
  flex-shrink:0;
}

.header-actions{
  display:flex;
  align-items:center;
  gap:8px;
  flex-shrink:0;
}
.icon-btn{
  width:36px;
  height:36px;
  border-radius:8px;
  border:1px solid #e2e8f0;
  background:#fff;
  display:flex;
  align-items:center;
  justify-content:center;
  cursor:pointer;
  color:#64748b;
  transition:all .2s ease;
}
.icon-btn:hover{
  background:#f8fafc;
  border-color:#cbd5e1;
  color:#1e293b;
}
.icon-btn svg{
  width:18px;
  height:18px;
}

.btn{
  height:36px;
  padding:0 16px;
  border-radius:8px;
  border:none;
  cursor:pointer;
  font-size:12.5px;
  font-weight:700;
  display:inline-flex;
  align-items:center;
  gap:6px;
  transition:all .2s ease;
  text-transform:uppercase;
  letter-spacing:.02em;
}
.btn:active{
  transform:scale(.98);
}
.btn-primary{
  background:#2563eb;
  color:#fff;
  box-shadow:0 2px 8px rgba(37,99,235,.25);
}
.btn-primary:hover{
  background:#1d4ed8;
  box-shadow:0 4px 12px rgba(37,99,235,.35);
}

/* HERO DATASET */
.dataset-hero{
  position:relative;overflow:hidden;
  margin:22px auto 0;width:calc(100% - 48px);max-width:1192px;
  border-radius:20px;
  background:linear-gradient(120deg,#eaf2ff 0%,#dbe9ff 55%,#cfe1ff 100%);
  border:1px solid #d7e6ff;
}
.hero-inner{
  position:relative;z-index:2;
  display:flex;align-items:center;gap:32px;
  padding:38px 40px;min-height:304px;
}
.hero-text{max-width:480px;}
.hero-icon{
  width:56px;height:56px;border-radius:14px;
  background:rgba(37,99,235,0.12);
  display:flex;align-items:center;justify-content:center;
  margin-bottom:18px;color:#1c5cf0;
}
.hero-icon svg{width:28px;height:28px;}
.hero-text h1{
  margin:0 0 10px;font-size:30px;font-weight:700;color:var(--blue-800);
}
.hero-text h1 b{font-weight:800;}
.hero-text p{margin:0;color:var(--ink-700);font-size:16.5px;line-height:1.6;}
.hero-photo{
  position:absolute;right:0;top:0;bottom:0;width:46%;z-index:1;
}
.hero-photo img{width:100%;height:100%;object-fit:cover;}
.hero-fade{
  position:absolute;left:0;top:0;width:160px;height:100%;
  background:linear-gradient(90deg,#dbe9ff 35%,rgba(219,233,255,0) 100%);
}
.hero-stripe{position:absolute;top:0;height:100%;}
.hero-stripe.dark{
  left:32px;width:112px;z-index:0;
  background:rgba(21,93,252,.8);
  clip-path:polygon(60% 0,100% 0,40% 100%,0 100%);
}
.hero-stripe.light{
  left:-24px;width:144px;z-index:10;
  background:rgba(84,162,255,.4);
  clip-path:polygon(48% 0,100% 0,52% 100%,0 100%);
}
.hero-corner{
  position:absolute;right:0;bottom:0;z-index:10;
  background:rgba(48,128,255,.4);
  clip-path:polygon(100% 0,100% 100%,0 100%);
}
.hero-corner.c1{width:72px;height:72px;}
.hero-corner.c2{width:112px;height:112px;}
.hero-corner.c3{width:152px;height:152px;}

.hero-shape{
  position:absolute;border-radius:50%;opacity:.35;filter:blur(2px);
  animation:float-y 7s ease-in-out infinite;
}
.hero-shape.s1{width:70px;height:70px;background:var(--blue-400);left:6%;top:18%;animation-delay:0s;}
.hero-shape.s2{width:34px;height:34px;background:#f59e0b;left:34%;top:70%;animation-delay:1.2s;}
.hero-shape.s3{width:20px;height:20px;background:#12b76a;left:44%;top:22%;animation-delay:2.1s;}
@keyframes float-y{0%,100%{transform:translateY(0);}50%{transform:translateY(-14px);}}

/* DATASET CONTENT */
.dataset-content{
  max-width:1240px;
  margin:37px auto;
  padding:0 24px;
}

/* FILTER BAR */
.filter-bar{
  background:#fff;
  border:1px solid var(--ink-100);
  border-radius:12px;
  padding:16px 20px;
  margin-bottom:24px;
  box-shadow:0 1px 3px rgba(0,0,0,.04);
}

.filter-label{
  font-size:13px;
  font-weight:600;
  color:#344054;
  margin-bottom:12px;
}

.filter-controls{
  display:flex;
  align-items:center;
  gap:12px;
}

.filter-controls select{
  height:38px;
  border:1px solid var(--ink-300);
  border-radius:8px;
  padding:0 12px;
  font-size:13px;
  background:#fff;
  color:#344054;
  font-weight:500;
  cursor:pointer;
  transition:all .2s ease;
}

.filter-controls select:hover{
  border-color:#7ea2ff;
}

.filter-controls select:focus{
  outline:none;
  border-color:#1c5cf0;
  box-shadow:0 0 0 3px rgba(28,92,240,.1);
}

.search-input{
  flex:1;
  height:38px;
  border:1px solid var(--ink-300);
  border-radius:8px;
  padding:0 14px;
  font-size:13px;
  background:#fff;
  color:#344054;
  font-weight:400;
  transition:all .2s ease;
  min-width:200px;
}

.search-input:focus{
  outline:none;
  border-color:#1c5cf0;
  box-shadow:0 0 0 3px rgba(28,92,240,.1);
}

.search-input::placeholder{
  color:#9ca3af;
  font-weight:400;
}

.nav-btn{
  width:38px;
  height:38px;
  border:1px solid var(--ink-300);
  border-radius:8px;
  background:#1c5cf0;
  display:flex;
  align-items:center;
  justify-content:center;
  cursor:pointer;
  color:#fff;
  transition:all .2s ease;
  flex-shrink:0;
}

.nav-btn:hover{
  background:#1447c9;
  transform:translateY(-1px);
}

.nav-btn svg{
  width:18px;
  height:18px;
}

.section-title{
  font-size:22px;
  font-weight:700;
  color:#101828;
  margin-bottom:24px;
}

.dataset-grid{
  display:grid;
  grid-template-columns:repeat(3,minmax(0,1fr));
  gap:14px;
}

.dataset-card{
  background:#fff;
  border:1px solid #d9dee8;
  border-radius:16px;
  padding:14px;
  transition:transform .25s var(--ease),box-shadow .25s var(--ease),border-color .25s var(--ease);
}
.dataset-card:hover{
  transform:translateY(-2px);
  box-shadow:0 6px 18px rgba(20,71,201,.12);
  border-color:#7ea2ff;
}

.card-header{
  display:flex;
  align-items:center;
  gap:9px;
  margin-bottom:10px;
}
.card-icon{
  width:29px;height:29px;
  border:1px solid #e1e7f0;
  border-radius:9px;
  background:#f5f8fd;
  display:flex;align-items:center;justify-content:center;
  flex-shrink:0;
  box-shadow:0 1px 2px rgba(16,24,40,.08);
}
.card-icon svg{width:16px;height:16px;color:#1c5cf0;}

.card-content{flex:1;min-width:0;}
.card-title{
  font-size:12px;
  font-weight:700;
  color:#101828;
  margin:0;
  line-height:1.35;
}
.card-desc{
  display:-webkit-box;
  overflow:hidden;
  -webkit-box-orient:vertical;
  -webkit-line-clamp:3;
  min-height:42px;
  font-size:10px;
  color:#667085;
  line-height:1.4;
  margin:0 0 9px;
}
.card-meta{
  display:flex;
  align-items:flex-start;
  flex-wrap:wrap;
  gap:5px;
  font-size:9px;
  color:#1746a2;
}
.card-meta span{
  display:inline-flex;
  align-items:center;
  gap:4px;
  min-height:19px;
  padding:2px 7px;
  border-radius:6px;
  background:#e8f0fe;
  font-weight:600;
  line-height:1.2;
}
.card-meta svg{width:11px;height:11px;flex-shrink:0;}
.card-tags{display:flex;flex-wrap:wrap;gap:5px;}
.card-tag{display:inline-flex;align-items:center;gap:4px;min-height:19px;padding:2px 7px;border-radius:6px;background:#e8f0fe;color:#1746a2;font-size:9px;font-weight:600;line-height:1.2;}
.card-tag svg{width:11px;height:11px;flex-shrink:0;}
.dataset-card-details{margin-top:10px;border-top:1px solid #eef1f6;padding-top:8px;}
.dataset-card-details summary{width:fit-content;color:#1746a2;cursor:pointer;font-size:10px;font-weight:700;list-style:none;}
.dataset-card-details summary::-webkit-details-marker{display:none;}
.dataset-card-details summary::after{content:" +";color:#1c5cf0;}
.dataset-card-details[open] summary::after{content:" −";}
.dataset-card-content{padding-top:8px;}
.dataset-card-content > .card-meta{margin-top:12px;}
.dataset-map{
  height:220px;
  margin-top:16px;
  overflow:hidden;
  border:1px solid var(--ink-100);
  border-radius:10px;
  background:#eef4fb;
}
.dataset-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:14px;}
.dataset-actions a{
  display:inline-flex;
  align-items:center;
  min-height:34px;
  padding:0 12px;
  border:1px solid #cbd8eb;
  border-radius:7px;
  color:#1746a2;
  font-size:12px;
  font-weight:700;
}
.dataset-actions a:hover{background:#eff6ff;border-color:#7ea2ff;}

/* EMPTY STATE */
.empty-state{
  display:flex;
  flex-direction:column;
  align-items:center;
  justify-content:center;
  padding:80px 24px;
  text-align:center;
}
.empty-state svg{
  width:80px;
  height:80px;
  color:#cbd5e1;
  margin-bottom:24px;
}
.empty-state h3{
  font-size:20px;
  font-weight:700;
  color:#475569;
  margin:0 0 8px;
}
.empty-state p{
  font-size:14px;
  color:#94a3b8;
  margin:0;
}
.public-chart{margin-top:18px;padding-top:16px;border-top:1px solid #eef1f6;}
.public-chart svg{display:block;width:100%;height:auto;min-height:190px;overflow:visible;}
.public-chart text{fill:#526075;font-family:inherit;font-size:11px;}
.public-chart .public-chart-grid{stroke:#e8edf4;stroke-width:1;}
.public-chart .public-chart-axis{stroke:#b9c4d2;stroke-width:1;}
.public-chart .public-chart-line{fill:none;stroke:#2864e8;stroke-width:4;stroke-linecap:round;stroke-linejoin:round;}
.public-chart .public-chart-point{fill:#2864e8;stroke:#fff;stroke-width:3;}
.public-chart .public-chart-bar{fill:#3f66e8;}
.public-chart .public-chart-value{fill:#344256;font-size:11px;font-weight:600;}
.public-chart-legend{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:7px;margin:12px 0 0;padding:0;list-style:none;}
.public-chart-legend li{display:flex;align-items:center;gap:7px;min-width:0;color:#526075;font-size:10px;}
.public-chart-swatch{flex:none;width:9px;height:9px;border-radius:50%;}
.public-chart-total{fill:#344256;font-size:12px;font-weight:700;}
body.dark .public-chart{border-color:#263653;}
body.dark .public-chart text,body.dark .public-chart-legend li{fill:#c5d0e2;color:#c5d0e2;}
body.dark .public-chart .public-chart-grid{stroke:#263552;}
body.dark .public-chart .public-chart-axis{stroke:#52617a;}
body.dark .public-chart .public-chart-value,body.dark .public-chart .public-chart-total{fill:#e4eaf5;}

/* FOOTER */
.site-footer{
  background:linear-gradient(135deg,#0a2472 0%,#1447c9 100%);
  color:#fff;
  padding:60px 0 0;
  margin-top:80px;
}

.footer-grid{
  display:grid;
  grid-template-columns:1.2fr 1fr 1fr 0.9fr;
  gap:40px;
  padding-bottom:40px;
  border-bottom:1px solid rgba(255,255,255,0.15);
}

.footer-col h3{
  font-size:18px;
  margin:0 0 4px;
  font-weight:800;
  letter-spacing:0.5px;
}

.footer-col h4{
  font-size:15px;
  margin:0 0 16px;
  font-weight:700;
  color:#fff;
}

.footer-brand{
  display:flex;
  align-items:center;
  gap:14px;
  margin-bottom:16px;
}

.footer-brand img{
  width:48px;
  height:48px;
  object-fit:contain;
}

.footer-brand span{
  font-size:10px;
  color:rgba(255,255,255,0.75);
  display:block;
  margin-top:2px;
  letter-spacing:0.3px;
}

.footer-desc{
  font-size:13px;
  line-height:1.7;
  color:rgba(255,255,255,0.85);
  margin:0;
}

.footer-links{
  list-style:none;
  padding:0;
  margin:0;
  display:flex;
  flex-direction:column;
  gap:12px;
}

.footer-links li{
  display:flex;
  align-items:flex-start;
  gap:10px;
  font-size:13px;
  line-height:1.5;
  color:rgba(255,255,255,0.85);
}

.footer-links li svg{
  width:16px;
  height:16px;
  flex-shrink:0;
  margin-top:2px;
  color:rgba(255,255,255,0.6);
}

.footer-links li a{
  color:rgba(255,255,255,0.85);
  text-decoration:none;
  transition:color .2s ease;
}

.footer-links li a:hover{
  color:#fff;
  text-decoration:underline;
}

.footer-map{
  border-radius:10px;
  overflow:hidden;
  box-shadow:0 4px 12px rgba(0,0,0,0.2);
  height:180px;
}

.footer-map iframe{
  width:100%;
  height:100%;
  border:0;
}

.footer-bottom{
  display:flex;
  align-items:center;
  justify-content:space-between;
  padding:24px 0;
  gap:20px;
  flex-wrap:wrap;
}

.footer-logo-diskominfo{
  display:flex;
  align-items:center;
  gap:12px;
}

.footer-logo-diskominfo img{
  width:40px;
  height:40px;
  object-fit:contain;
}

.footer-logo-diskominfo div{
  display:flex;
  flex-direction:column;
  gap:2px;
}

.footer-logo-diskominfo strong{
  font-size:12px;
  font-weight:700;
  color:#fff;
  letter-spacing:0.3px;
}

.footer-logo-diskominfo span{
  font-size:9px;
  color:rgba(255,255,255,0.75);
  letter-spacing:0.5px;
}

.footer-copyright{
  display:flex;
  align-items:center;
  gap:16px;
  font-size:12px;
  color:rgba(255,255,255,0.75);
}

.back-to-top{
  width:38px;
  height:38px;
  flex:0 0 auto;
  display:flex;
  align-items:center;
  justify-content:center;
  border:1px solid rgba(255,255,255,0.2);
  border-radius:10px;
  background:rgba(255,255,255,0.1);
  color:#fff;
  cursor:pointer;
  transition:all .25s ease;
}
.back-to-top:hover{
  background:rgba(255,255,255,0.2);
  border-color:rgba(255,255,255,0.4);
  transform:translateY(-3px);
}
.back-to-top svg{width:18px;height:18px;}

@media(max-width:1080px){
  .dataset-grid{grid-template-columns:repeat(2,minmax(0,1fr));}
  .footer-grid{grid-template-columns:1fr 1fr;}
}

@media(max-width:768px){
  .hero-inner{flex-direction:column;padding:32px 24px;}
  .hero-text h1{font-size:24px;}
  .hero-photo{display:none;}
  .dataset-content{margin:32px auto;padding:0 16px;}
  .filter-bar{padding:16px;}
  .filter-controls{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}
  .filter-controls select{width:100%;min-width:0;min-height:44px;}
  .search-input{grid-column:1/-1;width:100%;min-width:0;min-height:44px;}
  .filter-controls .nav-btn{grid-column:2;justify-self:end;width:44px;height:44px;}
  .footer-grid{grid-template-columns:1fr;}
  .footer-bottom{flex-direction:column;align-items:flex-start;}
}
@media(max-width:560px){
  .dataset-grid{grid-template-columns:1fr;}
}
@media(max-width:420px){
  .filter-controls{grid-template-columns:1fr;}
  .filter-controls .search-input,.filter-controls .nav-btn{grid-column:1;}
  .filter-controls .nav-btn{justify-self:stretch;width:100%;}
}

.page-fade{animation:page-in .5s var(--ease);}
@keyframes page-in{from{opacity:0;}to{opacity:1;}}
body.dark .dataset-hero{
  background:linear-gradient(120deg,#111b35 0%,#142344 55%,#17294b 100%);
  border-color:#263653;
}
body.dark .dataset-hero .hero-icon{background:#1b2d50;color:#79a6ff;}
body.dark .dataset-hero .hero-text h1{color:#9db9ff;}
body.dark .dataset-hero .hero-text p{color:#c1cbe0;}
body.dark .dataset-hero .hero-fade{
  background:linear-gradient(90deg,#142344 35%,rgba(20,35,68,0) 100%);
}
body.dark .filter-bar,
body.dark .dataset-card{
  background:#111b35;
  border-color:#1e2a47;
  box-shadow:0 2px 12px rgba(0,0,0,.12);
}
body.dark .filter-label,
body.dark .section-title,
body.dark .card-title{color:#e4eaf5;}
body.dark .filter-controls select,
body.dark .search-input{
  background:#0b1020;
  border-color:#354362;
  color:#e4eaf5;
  color-scheme:dark;
}
body.dark .filter-controls select option{background:#111b35;color:#e4eaf5;}
body.dark .search-input::placeholder{color:#8998b6;}
body.dark .card-desc{color:#aab6cc;}
body.dark .card-meta{color:#8998b6;}
body.dark .card-tag{background:#1b2d50;color:#b9ccff;}
body.dark .card-icon{border-color:#354362;background:#162544;}
body.dark .dataset-card-details{border-color:#263653;}
body.dark .dataset-card-details summary{color:#b9ccff;}
body.dark .dataset-map{border-color:#354362;background:#0b1020;}
body.dark .dataset-actions a{border-color:#354362;color:#b9ccff;}
body.dark .card-icon{background:#1b2d50;}
body.dark .empty-state h3{color:#c1cbe0;}
body.dark .empty-state p{color:#8998b6;}
body.dark .empty-state svg{color:#50617f;}
body.dark .site-footer{background:linear-gradient(135deg,#08132e 0%,#102750 100%);}
@media(max-width:600px){.public-chart svg{min-height:160px;}}
[data-scroll-reveal]{
  opacity:0;
  transform:translateY(18px);
  transition:opacity .55s var(--ease),transform .55s var(--ease);
}
[data-scroll-reveal].is-visible{
  opacity:1;
  transform:translateY(0);
}
.dataset-card[data-scroll-reveal].is-visible:hover{transform:translateY(-2px);}
.dataset-grid [data-scroll-reveal]:nth-child(2){transition-delay:90ms;}
.dataset-grid [data-scroll-reveal]:nth-child(3){transition-delay:160ms;}
@media(prefers-reduced-motion:reduce){
  [data-scroll-reveal]{opacity:1;transform:none;transition:none;}
}
</style>
</head>
<body class="page-fade">

{{-- Loading Screen --}}
@include('loading_screen.loading_screen')

<div id="content">

@include('components.landing.navigation')

{{-- HERO --}}
<section class="dataset-hero">
  <div class="hero-shape s1"></div>
  <div class="hero-shape s2"></div>
  <div class="hero-shape s3"></div>
  <div class="hero-inner">
    <div class="hero-text">
      <div class="hero-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <ellipse cx="12" cy="5" rx="8" ry="3"/>
          <path d="M4 5v14c0 1.66 3.58 3 8 3s8-1.34 8-3V5"/>
          <path d="M4 12c0 1.66 3.58 3 8 3s8-1.34 8-3"/>
        </svg>
      </div>
      <h1><b>Dataset</b></h1>
      <p>Akses data pemerintah menjadi lebih mudah. Cari informasi spesifik, filter berdasarkan topik yang relevan, dan unduh dataset terverifikasi.</p>
    </div>
  </div>
    <div class="hero-photo">
    <img src="{{ asset('image/kantor gubernur.jpeg') }}" alt="Kantor Gubernur Sulawesi Tengah">
    <div class="hero-fade"></div>
    <div class="hero-stripe dark"></div>
    <div class="hero-stripe light"></div>
    <div class="hero-corner c1"></div>
    <div class="hero-corner c2"></div>
    <div class="hero-corner c3"></div>
  </div>
</section>

{{-- CONTENT --}}
<section class="dataset-content">
  
  {{-- FILTER BAR --}}
  <div class="filter-bar">
    <div class="filter-label">Kategori</div>
    <div class="filter-controls">
      <select>
        <option value="">Daerah</option>
        <option value="palu">Kota Palu</option>
        <option value="donggala">Kab. Donggala</option>
        <option value="parimo">Kab. Parigi Moutong</option>
        <option value="tolitoli">Kab. Toli-Toli</option>
      </select>
      
      <select>
        <option value="">Kategori</option>
        @foreach ($categories as $category)
          <option value="{{ $category->id }}">{{ $category->name }}</option>
        @endforeach
      </select>
      
      <select>
        <option value="">2025</option>
        <option value="2024">2024</option>
        <option value="2023">2023</option>
        <option value="2022">2022</option>
      </select>
      
      <input type="text" class="search-input" placeholder="Cari dataset...">
      
      <button class="nav-btn" title="Navigasi">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M3 11l19-9-9 19-2-8-8-2z"/>
        </svg>
      </button>
    </div>
  </div>
  
  <h2 class="section-title">{{ $organization ? 'Dataset '.$organization->name : 'Dataset Tersedia' }}</h2>
  
  @if ($publishedIndicators->isEmpty())
    <div class="empty-state">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M9 2v6h6V2M9 16v6h6v-6M3 9v6h6V9M15 9v6h6V9"/>
      </svg>
      <h3>Belum Ada Dataset</h3>
      <p>Dataset akan segera tersedia. Silakan kembali lagi nanti.</p>
    </div>
  @else
    <div class="dataset-grid">
      @foreach ($publishedIndicators as $indicator)
        <article class="dataset-card">
          <div class="card-header">
            <div class="card-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 15v-4"/><path d="M12 15V8"/><path d="M16 15v-6"/>
              </svg>
            </div>
            <div class="card-content">
              <h3 class="card-title"><a href="{{ route('dataset.show', $indicator['id']) }}">{{ $indicator['name'] }}</a></h3>
            </div>
          </div>
          <p class="card-desc">{{ $indicator['description'] ?: $indicator['organization'].' · '.$indicator['period'] }}</p>
          <div class="card-tags">
            <span class="card-tag"><svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M3 1h10v14H3zM5 4h6v1H5zm0 3h6v1H5zm0 3h4v1H5z"/></svg>Data {{ $indicator['year'] }}</span>
            @if ($indicator['category'])
              <span class="card-tag"><svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M2 2h5v5H2zm7 0h5v5H9zM2 9h5v5H2zm7 0h5v5H9z"/></svg>{{ $indicator['category'] }}</span>
            @endif
          </div>
          <details class="dataset-card-details">
            <summary>Lihat data dan visualisasi</summary>
            <div class="dataset-card-content">
              <div class="public-chart" data-public-chart data-chart-type="{{ $indicator['chart_type'] }}" data-chart="{{ json_encode(['history' => $indicator['history'], 'regions' => $indicator['regions'], 'unit' => $indicator['unit']], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}">
                <svg viewBox="0 0 900 300" role="img" aria-label="Grafik {{ $indicator['name'] }}"></svg>
                <ul class="public-chart-legend" aria-label="Keterangan grafik"></ul>
              </div>
              <div class="dataset-map" data-public-map
                data-boundaries="{{ asset('data/sulawesi-tengah-adm2.geojson') }}"
                data-values="{{ json_encode($indicator['regions'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
                role="img" aria-label="Peta nilai {{ $indicator['name'] }}"></div>
              <p class="card-meta">Grafik {{ ['line' => 'garis', 'bar' => 'batang', 'donut' => 'donat'][$indicator['chart_type']] }} · Nilai {{ $indicator['unit'] ?: 'satuan tidak dicantumkan' }}</p>
              @if ($indicator['access_level'] === 'public')
                <div class="dataset-actions">
                  <a href="{{ route('api.datasets.download', $indicator['id']) }}">Unduh CSV</a>
                  <a href="{{ route('api.datasets.show', $indicator['id']) }}" target="_blank" rel="noopener">REST API (JSON)</a>
                </div>
              @endif
            </div>
          </details>
          <div class="dataset-actions">
            <a href="{{ route('dataset.show', $indicator['id']) }}">Lihat Detail Dataset</a>
          </div>
        </article>
      @endforeach
    </div>
  @endif
</section>

{{-- FOOTER --}}
<footer class="site-footer">
  <div class="wrap">
    <div class="footer-grid">
      {{-- Brand & Description --}}
      <div class="footer-col">
        <div class="footer-brand-block">
          <div class="footer-brand">
            <img src="{{ asset('image/logo-sulteng.png') }}" alt="Logo Sulawesi Tengah" width="48" height="48">
            <div>
              <h3>SATU DATA</h3>
              <span>PROVINSI SULAWESI TENGAH</span>
            </div>
          </div>
          <p class="footer-desc">Mewujudkan data yang akurat, mutakhir, terpadu, dapat dipertanggungjawabkan, serta mudah diakses untuk mendukung pembangunan Provinsi Sulawesi Tengah.</p>
        </div>
      </div>

      {{-- Kontak Kami --}}
      <div class="footer-col">
        <h4>Kontak Kami</h4>
        <ul class="footer-links">
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
              <circle cx="12" cy="10" r="3"/>
            </svg>
            Jl. R.A. Kartini No. 106 94117
          </li>
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
            </svg>
            04513459909
          </li>
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
              <polyline points="22,6 12,13 2,6"/>
            </svg>
            <a href="mailto:dinsa@diskominfo.sultengprov.go.id">dinsa@diskominfo.sultengprov.go.id</a>
          </li>
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10"/>
              <path d="M12 16v-4M12 8h.01"/>
            </svg>
            <a href="https://www.kominfo.sultengprov.go.id" target="_blank">www.kominfo.sultengprov.go.id</a>
          </li>
        </ul>
      </div>

      {{-- Peta Lokasi --}}
      <div class="footer-col">
        <h4>Peta Lokasi</h4>
        <div class="footer-map">
          <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3989.675234567890!2d119.8736!3d-0.8985!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2d8bec3c12345678%3A0x1234567890abcdef!2sDiskominfo%20Sulteng!5e0!3m2!1sid!2sid!4v1234567890123!5m2!1sid!2sid" width="100%" height="180" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
        </div>
      </div>

      {{-- Informasi --}}
      <div class="footer-col">
        <h4>Informasi</h4>
        <ul class="footer-links">
          <li><a href="#">Kebijakan Privasi</a></li>
          <li><a href="#">Syarat dan Ketentuan</a></li>
          <li><a href="#">Kontak Kami</a></li>
        </ul>
      </div>
    </div>

    {{-- Footer Bottom --}}
    <div class="footer-bottom">
      <div class="footer-logo-diskominfo">
        <img src="{{ asset('image/logo-sulteng.png') }}" alt="Logo Sulteng" width="40" height="40">
        <div>
          <strong>PEMERINTAH PROVINSI SULAWESI TENGAH</strong>
          <span>DINAS KOMUNIKASI, INFORMATIKA, PERSANDIAN DAN STATISTIK</span>
        </div>
      </div>
      <div class="footer-copyright">
        © 2026 Dinas Komunikasi, Informatika, Persandian dan Statistik Provinsi Sulawesi Tengah
        <button class="back-to-top" id="backToTop" type="button" aria-label="Kembali ke atas">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M12 19V5M5 12l7-7 7 7"/>
          </svg>
        </button>
      </div>
    </div>
  </div>
</footer>

</div>

<script nonce="{{ $cspNonce }}">
document.getElementById('backToTop')?.addEventListener('click', () => {
  window.scrollTo({ top: 0, behavior: 'smooth' });
});
</script>

<script nonce="{{ $cspNonce }}">
(() => {
  if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    return;
  }

  const revealElements = document.querySelectorAll([
    '.dataset-hero',
    '.dataset-content > .filter-bar',
    '.dataset-content > .section-title',
    '.dataset-grid .dataset-card',
    '.dataset-content > .empty-state',
  ].join(','));

  const observer = new IntersectionObserver((entries, currentObserver) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        currentObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -36px 0px' });

  revealElements.forEach((element) => {
    element.setAttribute('data-scroll-reveal', '');
    observer.observe(element);
  });
})();
</script>

@vite('resources/js/app.js')
</body>
</html>

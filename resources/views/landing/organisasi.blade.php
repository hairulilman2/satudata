<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Organisasi - Satu Data Sulawesi Tengah</title>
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

/* HERO ORGANISASI */
.organisasi-hero{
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
.hero-text{max-width:520px;}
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
  position:absolute;
  border-radius:50%;
  opacity:.3;
  filter:blur(2px);
  animation:float-y 7s ease-in-out infinite;
}

.hero-shape.s1{
  width:80px;
  height:80px;
  background:#5b8bff;
  left:7%;
  top:15%;
  animation-delay:0s;
}

.hero-shape.s2{
  width:42px;
  height:42px;
  background:#fbbf24;
  left:38%;
  top:72%;
  animation-delay:1.4s;
}

.hero-shape.s3{
  width:24px;
  height:24px;
  background:#10b981;
  left:46%;
  top:18%;
  animation-delay:2.3s;
}

@keyframes float-y{
  0%,100%{transform:translateY(0);}
  50%{transform:translateY(-16px);}
}

/* ORGANISASI CONTENT */
.organisasi-content{
  max-width:1240px;
  margin:30px auto 48px;
  padding:0 24px;
}

.section-title{
  font-size:22px;
  font-weight:700;
  color:#101828;
  margin-bottom:24px;
}

/* Filter Bar */
.filter-bar{
  background:#fff;
  border:1px solid var(--ink-100);
  border-radius:14px;
  padding:20px 24px;
  margin-bottom:28px;
  box-shadow:0 2px 8px rgba(0,0,0,0.04);
}

.filter-labels-row{
  display:grid;
  grid-template-columns:200px 200px 1fr;
  gap:12px;
  margin-bottom:10px;
}

.filter-label-col{
  display:flex;
  align-items:center;
}

.filter-label{
  font-size:14px;
  font-weight:600;
  color:#101828;
}

.filter-controls-row{
  display:grid;
  grid-template-columns:200px 200px 1fr auto;
  gap:12px;
  align-items:center;
}

.filter-dropdown{
  position:relative;
}

.filter-dropdown select{
  width:100%;
  height:44px;
  padding:0 36px 0 14px;
  border:1px solid #d0d5dd;
  border-radius:8px;
  background:#fff;
  font-size:14px;
  font-weight:500;
  color:#344054;
  cursor:pointer;
  transition:all .2s ease;
  appearance:none;
  background-image:url("data:image/svg+xml,%3Csvg width='12' height='8' viewBox='0 0 12 8' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M1 1.5L6 6.5L11 1.5' stroke='%23667085' stroke-width='1.67' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
  background-repeat:no-repeat;
  background-position:right 12px center;
}

.filter-dropdown select:hover{
  border-color:#2563eb;
}

.filter-dropdown select:focus{
  outline:none;
  border-color:#2563eb;
  box-shadow:0 0 0 3px rgba(37,99,235,0.1);
}

.search-box{
  position:relative;
}

.search-box input{
  width:100%;
  height:44px;
  padding:0 44px 0 16px;
  border:1px solid #d0d5dd;
  border-radius:8px;
  font-size:14px;
  color:#1f2937;
  transition:all .2s ease;
}

.search-box input:focus{
  outline:none;
  border-color:#2563eb;
  box-shadow:0 0 0 3px rgba(37,99,235,0.1);
}

.search-box input::placeholder{
  color:#9ca3af;
}

.search-icon{
  position:absolute;
  right:14px;
  top:50%;
  transform:translateY(-50%);
  color:#9ca3af;
  pointer-events:none;
}

.search-icon svg{
  width:18px;
  height:18px;
}

.filter-actions{
  display:flex;
  gap:8px;
}

.btn-filter{
  height:44px;
  padding:0 20px;
  border-radius:8px;
  border:none;
  background:#2563eb;
  color:#fff;
  font-size:13.5px;
  font-weight:600;
  cursor:pointer;
  display:inline-flex;
  align-items:center;
  gap:8px;
  transition:all .2s ease;
  box-shadow:0 2px 6px rgba(37,99,235,0.25);
}

.btn-filter:hover{
  background:#1d4ed8;
  box-shadow:0 4px 10px rgba(37,99,235,0.35);
}

.btn-filter svg{
  width:16px;
  height:16px;
}

.btn-reset{
  height:44px;
  padding:0 18px;
  border-radius:8px;
  border:1px solid #d0d5dd;
  background:#fff;
  color:#667085;
  font-size:13.5px;
  font-weight:600;
  cursor:pointer;
  display:inline-flex;
  align-items:center;
  gap:8px;
  transition:all .2s ease;
}

.btn-reset:hover{
  background:#f9fafb;
  border-color:#2563eb;
  color:#2563eb;
}

.btn-reset svg{
  width:16px;
  height:16px;
}

/* Organisasi Grid */
.organisasi-grid{
  display:grid;
  grid-template-columns:repeat(auto-fill,minmax(200px,1fr));
  gap:10px;
}
.organisasi-grid.is-list{grid-template-columns:1fr;}
.organisasi-grid.is-list .org-card{min-height:52px;padding:7px 12px;}
.organisasi-grid.is-list .org-icon{width:36px;height:36px;}

.org-card{
  display:flex;
  align-items:center;
  gap:10px;
  min-width:0;
  min-height:66px;
  background:#fff;
  border:1px solid #e3eaf2;
  border-radius:9px;
  padding:9px 11px;
  color:inherit;
  text-decoration:none;
  transition:box-shadow .25s var(--ease),border-color .25s var(--ease);
  cursor:pointer;
}
.org-card[hidden]{display:none;}

.org-card:hover{
  box-shadow:0 4px 14px rgba(20,71,201,.12);
  border-color:#7ea2ff;
}

.organization-filter-bar{
  display:flex;
  align-items:center;
  flex-wrap:wrap;
  gap:10px;
  margin:0 0 16px;
}
.organization-filter-actions{
  display:flex;
  align-items:center;
  gap:8px;
  margin-left:auto;
}
.organization-filter-control{
  position:relative;
  display:flex;
  align-items:center;
  flex:0 0 auto;
  color:#667085;
}
.organization-filter-control svg{
  position:absolute;
  left:11px;
  width:15px;
  height:15px;
  pointer-events:none;
}
.organization-filter-control input,
.organization-filter-control select{
  height:36px;
  border:1px solid #d5dbe5;
  border-radius:7px;
  background:#fff;
  color:#475467;
  font:inherit;
  font-size:11px;
}
.organization-filter-control input{
  width:210px;
  padding:0 12px 0 34px;
}
.organization-filter-control select{
  min-width:100px;
  padding:0 28px 0 33px;
  cursor:pointer;
}
.organization-filter-control input:focus,
.organization-filter-control select:focus{
  outline:2px solid rgba(22,136,248,.25);
  border-color:#1688f8;
}
.organization-filter-empty{
  padding:18px 12px;
  color:#667085;
  font-size:12px;
  text-align:center;
  border:1px dashed #d5dbe5;
  border-radius:9px;
}
.organization-filter-empty[hidden]{display:none;}

.org-header{
  display:flex;
  align-items:center;
  gap:9px;
  flex:1;
  min-width:0;
}

.org-icon{
  display:flex;
  align-items:center;
  justify-content:center;
  flex:none;
  width:34px;
  height:34px;
  border-radius:8px;
  background:#f5f8fc;
}

.org-icon svg{
  width:24px;
  height:24px;
  color:#1c5cf0;
}

.org-icon img{
  width:100%;
  height:100%;
  border-radius:8px;
  object-fit:contain;
  padding:2px;
}

.org-icon img.is-fallback{
  padding:4px;
}

.org-content{
  flex:1;
  min-width:0;
}

.org-title{
  overflow:hidden;
  font-size:10px;
  font-weight:700;
  color:#101828;
  margin:0;
  line-height:1.35;
  text-overflow:ellipsis;
  display:-webkit-box;
  -webkit-line-clamp:2;
  -webkit-box-orient:vertical;
}

.org-type{
  display:none;
}
.org-card-dataset-count{
  display:inline-flex;
  align-items:center;
  gap:5px;
  flex:none;
  color:#1769e8;
  font-size:9px;
  font-weight:700;
  white-space:nowrap;
}
.org-card-dataset-count svg{width:13px;height:13px;}
.org-card-arrow{
  display:grid;
  flex:none;
  place-items:center;
  width:25px;
  height:25px;
  border-radius:50%;
  background:#e8f0fe;
  color:#1769e8;
  font-size:15px;
  line-height:1;
}
.org-card:hover .org-card-arrow{background:#1769e8;color:#fff;}
.organization-toolbar{
  display:grid;
  grid-template-columns:minmax(0,1fr);
  align-items:center;
  gap:12px;
  margin:0 0 12px;
}
.organization-toolbar .section-title{
  margin:0;
  font-size:14px;
}
.organization-toolbar-count{grid-column:1;grid-row:2;color:#667085;font-size:10px;text-align:left;white-space:nowrap;}
.organization-toolbar-count strong{color:#344054;}
.organization-sort{
  color:#667085;
  font-size:10px;
  white-space:nowrap;
}
.organization-sort strong{color:#344054;}
.organization-view-toggle{
  display:inline-flex;
  align-items:center;
  gap:3px;
  padding:2px;
  border:1px solid #e3eaf2;
  border-radius:6px;
  background:#fff;
}
.organization-view-button{
  display:grid;
  place-items:center;
  width:25px;
  height:24px;
  padding:0;
  border:0;
  border-radius:4px;
  background:transparent;
  color:#667085;
  cursor:pointer;
}
.organization-view-button svg{width:14px;height:14px;}
.organization-view-button[aria-pressed="true"]{background:#1688f8;color:#fff;}
.organization-view-button:focus-visible,.organization-sort-select:focus-visible{outline:2px solid #1688f8;outline-offset:2px;}
.organization-sort-select{
  min-height:29px;
  padding:4px 7px;
  border:1px solid #e3eaf2;
  border-radius:6px;
  background:#fff;
  color:#475569;
  font:inherit;
  font-size:10px;
  cursor:pointer;
}
.organization-empty{
  padding:4px 0 14px;
  color:#667085;
  font-size:11px;
}
.organization-browser{min-width:0;}
.organization-browser.has-selection{
  display:grid;
  grid-template-columns:minmax(0,1.05fr) minmax(0,.95fr);
  grid-template-areas:"filters filters" "toolbar toolbar" "organizations detail";
  align-items:start;
  gap:10px 14px;
}
.organization-browser.has-selection .organization-filter-bar{grid-area:filters;margin:0;}
.organization-browser.has-selection .organization-toolbar{grid-area:toolbar;margin:0;}
.organization-browser.has-selection .organisasi-grid{grid-area:organizations;}
.organization-browser.has-selection .opd-detail{
  grid-area:detail;
  position:sticky;
  top:82px;
  max-width:none;
  margin:0;
  padding:14px;
}
.organization-browser.has-selection .opd-detail-stats{gap:6px;margin-top:12px;}
.organization-browser.has-selection .opd-detail-stat{min-height:48px;padding:7px;}
.organization-browser.has-selection .opd-detail-stat-icon{width:26px;height:26px;}
.organization-browser.has-selection .opd-detail-stat strong{font-size:13px;}
.organization-browser.has-selection .opd-detail-info{grid-template-columns:1fr;}
.organization-browser.has-selection .opd-detail-section{margin-top:12px;padding-top:10px;}
.organization-browser.has-selection .opd-detail-chart{min-height:105px;}
.organization-browser.has-selection .opd-detail-chart-item{height:90px;}
.organization-browser.has-selection .opd-detail-chart-bar{max-height:58px;}
.organization-browser.has-selection .opd-detail-dataset{padding:7px 0;}
.org-description{
  margin:6px 0 0;
  color:#667085;
  font-size:12px;
  line-height:1.45;
  display:-webkit-box;
  -webkit-line-clamp:2;
  -webkit-box-orient:vertical;
  overflow:hidden;
}
.org-profile-link{
  display:none;
}
.org-card[aria-current="true"]{border-color:#2f6fed;box-shadow:0 0 0 2px rgba(47,111,237,.12);}
.opd-detail{max-width:680px;margin:0 auto 26px;padding:18px;border:1px solid #e6ebf2;border-radius:14px;background:#fff;box-shadow:0 2px 10px rgba(16,40,80,.05);}
.opd-detail-header{display:flex;align-items:flex-start;gap:14px;}
.opd-detail-logo{display:grid;flex:none;place-items:center;width:48px;height:48px;border-radius:10px;background:#e8f0fe;color:#1c5cf0;overflow:hidden;}
.opd-detail-logo svg{width:25px;height:25px;}
.opd-detail-logo img{width:100%;height:100%;object-fit:cover;}
.opd-detail-logo img.is-fallback{object-fit:contain;padding:6px;}
.opd-detail-heading{flex:1;min-width:0;}
.opd-detail-heading h2{margin:0;color:#101828;font-size:18px;line-height:1.35;}
.opd-detail-heading p{margin:6px 0 0;color:#667085;font-size:12px;line-height:1.55;}
.opd-detail-close{color:#176fca;font-size:12px;font-weight:600;text-decoration:none;white-space:nowrap;}
.opd-detail-close:hover{text-decoration:underline;}
.opd-detail-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-top:18px;}
.opd-detail-stat{display:flex;align-items:center;gap:10px;min-height:58px;padding:10px;border:1px solid #e3edf8;border-radius:8px;background:#f7faff;}
.opd-detail-stat-icon{display:grid;flex:none;place-items:center;width:32px;height:32px;border-radius:7px;background:#e7f3ff;color:#1688f8;}
.opd-detail-stat-icon svg{width:17px;height:17px;}
.opd-detail-stat strong,.opd-detail-stat span{display:block;}
.opd-detail-stat strong{font-size:15px;line-height:1.2;}
.opd-detail-stat > div > span{margin-top:3px;color:#68778d;font-size:10px;}
.opd-detail-section{margin-top:18px;padding-top:15px;border-top:1px solid #edf0f4;}
.opd-detail-section-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px;}
.opd-detail-section h3{margin:0;color:#172235;font-size:13px;}
.opd-detail-link{color:#176fca;font-size:10px;font-weight:600;text-decoration:none;white-space:nowrap;}
.opd-detail-link:hover{text-decoration:underline;}
.opd-detail-info{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 22px;margin:0;}
.opd-detail-info-row{display:grid;grid-template-columns:125px minmax(0,1fr);gap:9px;padding:8px 0;border-top:1px solid #f0f2f5;font-size:11px;line-height:1.45;}
.opd-detail-info-row dt{color:#68778d;}
.opd-detail-info-row dd{margin:0;color:#27364b;overflow-wrap:anywhere;}
.opd-detail-info-row a{color:#176fca;}
.opd-detail-chart{display:flex;align-items:flex-end;gap:13px;min-height:128px;margin-top:10px;padding:8px 4px 0;border-bottom:1px solid #e6ebf2;}
.opd-detail-chart-item{display:flex;flex:1;flex-direction:column;align-items:center;justify-content:flex-end;gap:5px;min-width:0;height:110px;text-align:center;}
.opd-detail-chart-count,.opd-detail-chart-year{color:#68778d;font-size:9px;}
.opd-detail-chart-bar{width:min(100%,42px);min-height:8px;max-height:75px;border-radius:4px 4px 0 0;background:linear-gradient(180deg,#1688f8,#70bbff);}
.opd-detail-list{display:grid;}
.opd-detail-dataset{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:12px;padding:9px 0;border-top:1px solid #eff2f6;}
.opd-detail-dataset-name{display:block;color:#25344a;font-size:11px;font-weight:600;line-height:1.45;}
.opd-detail-dataset-category{display:block;margin-top:2px;color:#68778d;font-size:10px;}
.opd-detail-badge{display:inline-flex;margin-top:5px;padding:3px 7px;border-radius:20px;background:#e8f7ec;color:#218347;font-size:9px;font-weight:600;}
.opd-detail-date{color:#68778d;font-size:10px;white-space:nowrap;}
.opd-detail-empty{margin:0;padding:15px 0;color:#68778d;font-size:11px;}

.org-stats{
  display:flex;
  align-items:center;
  gap:18px;
  margin-top:14px;
  padding-top:14px;
  border-top:1px solid #eef1f6;
  font-size:13px;
  color:#667085;
}

.org-stats span{
  display:flex;
  align-items:center;
  gap:6px;
}

.org-stats svg{
  width:16px;
  height:16px;
  color:#9ca3af;
}

.org-stats strong{
  color:#101828;
  font-weight:700;
}

/* Empty State */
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
  .footer-grid{grid-template-columns:1fr 1fr;}
}

@media(max-width:768px){
  .hero-inner{flex-direction:column;padding:32px 24px;}
  .hero-text h1{font-size:24px;}
  .hero-photo{display:none;}
  .footer-grid{grid-template-columns:1fr;}
  .footer-bottom{flex-direction:column;align-items:flex-start;}
  .filter-labels-row{grid-template-columns:1fr;}
  .filter-controls-row{grid-template-columns:1fr;}
  .filter-actions{width:100%;justify-content:stretch;}
  .btn-filter,.btn-reset{flex:1;}
  .opd-detail-info{grid-template-columns:1fr;}
  .organization-browser.has-selection{grid-template-columns:minmax(0,1fr);grid-template-areas:"filters" "toolbar" "organizations" "detail";}
  .organization-browser.has-selection .opd-detail{position:static;}
}
@media(max-width:560px){
  .organization-filter-bar{align-items:stretch;flex-direction:column;}
  .organization-filter-actions{align-self:flex-end;margin-left:0;}
  .organization-filter-control,.organization-filter-control input,.organization-filter-control select{width:100%;}
  .organization-filter-control select{min-height:40px;}
  .organization-filter-control input{height:40px;}
  .organization-toolbar{grid-template-columns:minmax(0,1fr) auto;align-items:start;gap:8px;}
  .organization-toolbar .section-title{grid-column:1;grid-row:1;}
  .organization-toolbar-count{grid-column:1 / -1;grid-row:2;text-align:left;}
  .organization-sort{font-size:9px;}
  .opd-detail{padding:16px;}
  .opd-detail-stats{grid-template-columns:1fr;gap:7px;}
  .opd-detail-stat{min-height:50px;}
  .opd-detail-header{gap:10px;}
  .opd-detail-heading h2{font-size:16px;}
  .opd-detail-info-row{grid-template-columns:110px minmax(0,1fr);}
  .opd-detail-dataset{grid-template-columns:1fr;gap:3px;}
}

.page-fade{animation:page-in .5s var(--ease);}
@keyframes page-in{from{opacity:0;}to{opacity:1;}}
body.dark .organisasi-hero{
  background:linear-gradient(120deg,#111b35 0%,#142344 55%,#17294b 100%);
  border-color:#263653;
}
body.dark .organisasi-hero .hero-icon{background:#1b2d50;color:#79a6ff;}
body.dark .organisasi-hero .hero-text h1{color:#9db9ff;}
body.dark .organisasi-hero .hero-text p{color:#c1cbe0;}
body.dark .organisasi-hero .hero-fade{
  background:linear-gradient(90deg,#142344 35%,rgba(20,35,68,0) 100%);
}
body.dark .filter-bar,
body.dark .org-card{
  background:#111b35;
  border-color:#1e2a47;
  box-shadow:0 2px 12px rgba(0,0,0,.12);
}
body.dark .section-title,
body.dark .filter-label,
body.dark .org-title,
body.dark .org-stats strong{color:#e4eaf5;}
body.dark .filter-dropdown select,
body.dark .search-box input,
body.dark .btn-reset{
  background-color:#0b1020;
  border-color:#354362;
  color:#e4eaf5;
  color-scheme:dark;
}
body.dark .filter-dropdown select option{background:#111b35;color:#e4eaf5;}
body.dark .filter-dropdown select{background-image:url("data:image/svg+xml,%3Csvg width='12' height='8' viewBox='0 0 12 8' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M1 1.5L6 6.5L11 1.5' stroke='%23aab6cc' stroke-width='1.67' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");}
body.dark .search-box input::placeholder{color:#8998b6;}
body.dark .btn-reset:hover{background:#172443;border-color:#5b8bff;color:#9db9ff;}
body.dark .org-icon{background:#1b2d50;}
body.dark .org-title{color:#e4eaf5;}
body.dark .org-type{background:#202d49;color:#b5c1d8;}
body.dark .org-description{color:#aab6cc;}
body.dark .org-card-dataset-count,body.dark .organization-sort strong{color:#8fc7ff;}
body.dark .organization-sort{color:#9aa8c0;}
body.dark .org-card-arrow{background:#1b3457;color:#8fc7ff;}
body.dark .organization-view-toggle,body.dark .organization-sort-select{border-color:#354362;background:#0b1020;color:#e4eaf5;color-scheme:dark;}
body.dark .organization-view-button{color:#9aa8c0;}
body.dark .organization-view-button[aria-pressed="true"]{background:#1688f8;color:#fff;}
body.dark .organization-filter-control{color:#9aa8c0;}
body.dark .organization-filter-control input,
body.dark .organization-filter-control select{
  background:#0b1020;
  border-color:#354362;
  color:#e4eaf5;
  color-scheme:dark;
}
body.dark .organization-filter-control select option{background:#111b35;color:#e4eaf5;}
body.dark .organization-filter-empty{border-color:#354362;color:#9aa8c0;}
body.dark .org-stats{border-color:#263653;color:#aab6cc;}
body.dark .org-stats svg{color:#8998b6;}
body.dark .opd-detail{border-color:#1e2a47;background:#111b35;}
body.dark .opd-detail-heading h2,body.dark .opd-detail-section h3,body.dark .opd-detail-stat strong,body.dark .opd-detail-info-row dd,body.dark .opd-detail-dataset-name{color:#e4eaf5;}
body.dark .opd-detail-heading p,body.dark .opd-detail-stat > div > span,body.dark .opd-detail-info-row dt,body.dark .opd-detail-chart-count,body.dark .opd-detail-chart-year,body.dark .opd-detail-dataset-category,body.dark .opd-detail-date,body.dark .opd-detail-empty{color:#9aa8c0;}
body.dark .opd-detail-logo,body.dark .opd-detail-stat-icon{background:#1b3457;color:#8fc7ff;}
body.dark .opd-detail-stat{border-color:#293a5a;background:#14213b;}
body.dark .opd-detail-section,body.dark .opd-detail-info-row,body.dark .opd-detail-dataset,body.dark .opd-detail-chart{border-color:#26344f;}
body.dark .empty-state h3{color:#c1cbe0;}
body.dark .empty-state p{color:#8998b6;}
body.dark .empty-state svg{color:#50617f;}
body.dark .site-footer{background:linear-gradient(135deg,#08132e 0%,#102750 100%);}
[data-scroll-reveal]{
  opacity:0;
  transform:translateY(18px);
  transition:opacity .55s var(--ease),transform .55s var(--ease);
}
[data-scroll-reveal].is-visible{
  opacity:1;
  transform:translateY(0);
}
.organisasi-grid [data-scroll-reveal]:nth-child(2){transition-delay:90ms;}
.organisasi-grid [data-scroll-reveal]:nth-child(3){transition-delay:160ms;}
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
<section class="organisasi-hero">
  <div class="hero-shape s1"></div>
  <div class="hero-shape s2"></div>
  <div class="hero-shape s3"></div>
  <div class="hero-inner">
    <div class="hero-text">
      <div class="hero-icon">
        <svg viewBox="0 0 24 24" fill="currentColor">
          <path d="M21 19H23V21H1V19H3V4C3 3.44772 3.44772 3 4 3H14C14.5523 3 15 3.44772 15 4V19H17V11H17V9H20C20.5523 9 21 9.44772 21 10V19ZM5 5V19H13V5H5Z"/>
        </svg>
      </div>
      <h1><b>Produsen Data</b></h1>
      <p>Produsen Data adalah unit pada instansi pusat maupun instansi daerah yang menghasilkan data berdasarkan kewenangan sesuai dengan ketentuan peraturan perundang-undangan.</p>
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
<section class="organisasi-content">
  <div class="organization-browser @if ($selectedOrganization) has-selection @endif">
  @if ($selectedOrganization && $organizationSummary)
    <section class="opd-detail" aria-labelledby="selected-opd-title">
      <header class="opd-detail-header">
        @php
          $detailPhotoPath = $selectedOrganization->profilePhotoPath();
          /** @var \Illuminate\Filesystem\FilesystemAdapter $publicDisk */
          $publicDisk = Storage::disk('public');
        @endphp
        <span class="opd-detail-logo" aria-hidden="true">
          <img
            class="{{ $detailPhotoPath ? 'is-photo' : 'is-fallback' }}"
            src="{{ $detailPhotoPath ? $publicDisk->url($detailPhotoPath) : asset('image/logo-sulteng.png') }}"
            alt=""
          >
        </span>
        <div class="opd-detail-heading">
          <h2 id="selected-opd-title">{{ $selectedOrganization->name }}</h2>
          <p>{{ $selectedOrganization->description ?: 'Produsen data pada Portal Satu Data Sulawesi Tengah.' }}</p>
        </div>
        <a class="opd-detail-close" href="{{ route('organisasi') }}">Tutup</a>
      </header>

      <div class="opd-detail-stats" aria-label="Ringkasan dataset OPD">
        <div class="opd-detail-stat">
          <span class="opd-detail-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M4 3h16a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Zm2 4v2h12V7H6Zm0 4v2h12v-2H6Zm0 4v2h8v-2H6Z"/></svg></span>
          <div><strong>{{ number_format($organizationSummary['totalDatasetCount'], 0, ',', '.') }}</strong><span>Dataset publik</span></div>
        </div>
        <div class="opd-detail-stat">
          <span class="opd-detail-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Zm3 4v10h2V7H8Zm4 3v7h2v-7h-2Zm4-3v10h2V7h-2Z"/></svg></span>
          <div><strong>{{ number_format($organizationSummary['publishedDatasetCount'], 0, ',', '.') }}</strong><span>Terpublikasi</span></div>
        </div>
        <div class="opd-detail-stat">
          <span class="opd-detail-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M7 2h2v2h6V2h2v2h3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h3V2Zm13 8H4v10h16V10ZM6 13h3v3H6v-3Z"/></svg></span>
          <div>
            <strong>
              @if ($organizationSummary['firstReleaseAt'])
                {{ mb_strtolower($organizationSummary['firstReleaseAt']->copy()->timezone('Asia/Makassar')->locale('id')->translatedFormat('d-F-Y')) }}
              @else
                Belum ada
              @endif
            </strong>
            <span>Awal rilis</span>
          </div>
        </div>
      </div>

      <section class="opd-detail-section" aria-labelledby="opd-info-title">
        <h3 id="opd-info-title">Informasi Singkat</h3>
        <dl class="opd-detail-info">
          <div class="opd-detail-info-row"><dt>Kategori</dt><dd>{{ $selectedOrganization->organization_category ?: 'Belum diisi' }}</dd></div>
          <div class="opd-detail-info-row"><dt>Kepala Dinas</dt><dd>{{ $selectedOrganization->head_name ?: 'Belum diisi' }}</dd></div>
          <div class="opd-detail-info-row"><dt>Alamat</dt><dd>{{ $selectedOrganization->address ?: 'Belum diisi' }}</dd></div>
          @if ($selectedOrganization->website)
            <div class="opd-detail-info-row">
              <dt>Website</dt>
              <dd>
                @if ($organizationSummary['websiteUrl'])
                  <a href="{{ $organizationSummary['websiteUrl'] }}" target="_blank" rel="noopener noreferrer">{{ $selectedOrganization->website }}</a>
                @else
                  {{ $selectedOrganization->website }}
                @endif
              </dd>
            </div>
          @endif
          <div class="opd-detail-info-row"><dt>Email</dt><dd>{{ $selectedOrganization->organization_email ?: 'Belum diisi' }}</dd></div>
          <div class="opd-detail-info-row"><dt>Telepon</dt><dd>{{ $selectedOrganization->phone ?: 'Belum diisi' }}</dd></div>
        </dl>
      </section>

      <section class="opd-detail-section" aria-labelledby="opd-release-year-title">
        <h3 id="opd-release-year-title">Dataset Berdasarkan Tahun Rilis</h3>
        @if ($organizationSummary['publishedDatasetsByYear']->isEmpty())
          <p class="opd-detail-empty">Belum ada dataset yang dipublikasikan.</p>
        @else
          <div class="opd-detail-chart" role="img" aria-label="Dataset pertama kali dirilis berdasarkan tahun">
            @foreach ($organizationSummary['publishedDatasetsByYear'] as $year => $count)
              <div class="opd-detail-chart-item" aria-hidden="true">
                <span class="opd-detail-chart-count">{{ $count }} Dataset</span>
                <span class="opd-detail-chart-bar" style="height: {{ max(8, (int) round($count / $organizationSummary['yearChartMax'] * 75)) }}px"></span>
                <span class="opd-detail-chart-year">{{ $year }}</span>
              </div>
            @endforeach
          </div>
        @endif
      </section>

      <section class="opd-detail-section" aria-labelledby="opd-latest-title">
        <div class="opd-detail-section-heading">
          <h3 id="opd-latest-title">Dataset Terbaru (Milik Organisasi ini)</h3>
          <a class="opd-detail-link" href="{{ route('dataset', ['organization' => $selectedOrganization->getKey()]) }}">Lihat Semua &rarr;</a>
        </div>
        @if ($organizationSummary['publishedDatasets']->isEmpty())
          <p class="opd-detail-empty">Belum ada dataset publik yang dirilis OPD ini.</p>
        @else
          <div class="opd-detail-list">
            @foreach ($organizationSummary['publishedDatasets'] as $submission)
              @php
                $dataMaster = $submission->collectionTask->collectionPeriod->dataMaster;
                $releasedAt = $submission->reviewed_at ?? $submission->submitted_at;
              @endphp
              <article class="opd-detail-dataset">
                <div>
                  <span class="opd-detail-dataset-name">{{ $dataMaster->name }}</span>
                  <span class="opd-detail-dataset-category">{{ $dataMaster->category?->name ?: 'Kategori tidak dicantumkan' }}</span>
                  <span class="opd-detail-badge">Terpublikasi</span>
                </div>
                <time class="opd-detail-date" datetime="{{ $releasedAt->copy()->timezone('Asia/Makassar')->toDateString() }}">{{ $releasedAt->copy()->timezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y') }}</time>
              </article>
            @endforeach
          </div>
        @endif
      </section>
    </section>
  @endif

  <div class="organization-filter-bar" role="search" aria-label="Filter organisasi perangkat daerah">
    <label class="organization-filter-control">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
      <input id="organization-search" type="search" placeholder="Cari berdasarkan nama OPD" aria-label="Cari berdasarkan nama OPD">
    </label>
    <label class="organization-filter-control">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m20 13-7 7-10-10 7-7 10 10Z"/><circle cx="7.5" cy="7.5" r="1"/></svg>
      <select id="organization-category-filter" aria-label="Kategori organisasi">
        <option value="">Kategori</option>
        @foreach ($organizationCategories as $category)
          <option value="{{ $category }}">{{ $category }}</option>
        @endforeach
      </select>
    </label>
    <label class="organization-filter-control">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4v18M19 21V11l-7-4"/><path d="M8 9v1m0 3v1m0 3v1m8-3v1m0 3v1"/></svg>
      <select id="organization-type-filter" aria-label="Jenis OPD">
        <option value="">Jenis OPD</option>
        @foreach ($organizationTypes as $type)
          <option value="{{ $type }}">{{ $type }}</option>
        @endforeach
      </select>
    </label>
    <div class="organization-filter-actions">
      <div class="organization-view-toggle" role="group" aria-label="Tampilan organisasi">
        <button class="organization-view-button" type="button" data-organization-view="grid" aria-label="Tampilan grid" title="Tampilan grid" aria-pressed="true">
          <svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><rect x="1" y="1" width="6" height="6" rx="1"/><rect x="9" y="1" width="6" height="6" rx="1"/><rect x="1" y="9" width="6" height="6" rx="1"/><rect x="9" y="9" width="6" height="6" rx="1"/></svg>
        </button>
        <button class="organization-view-button" type="button" data-organization-view="list" aria-label="Tampilan daftar" title="Tampilan daftar" aria-pressed="false">
          <svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><rect x="1" y="2" width="2" height="2" rx=".4"/><rect x="5" y="2" width="10" height="2" rx=".6"/><rect x="1" y="7" width="2" height="2" rx=".4"/><rect x="5" y="7" width="10" height="2" rx=".6"/><rect x="1" y="12" width="2" height="2" rx=".4"/><rect x="5" y="12" width="10" height="2" rx=".6"/></svg>
        </button>
      </div>
      <label class="organization-sort" for="organization-sort">Urutkan:</label>
      <select class="organization-sort-select" id="organization-sort" aria-label="Urutkan organisasi">
        <option value="name-asc">A–Z</option>
        <option value="name-desc">Z–A</option>
        <option value="datasets-desc">Dataset terbanyak</option>
        <option value="datasets-asc">Dataset paling sedikit</option>
      </select>
    </div>
  </div>

  <div class="organization-toolbar">
    <h2 class="section-title">Daftar Organisasi Perangkat Daerah</h2>
    <span class="organization-toolbar-count">
      Menampilkan <strong id="organization-visible-count">{{ number_format($totalOrganisasi, 0, ',', '.') }}</strong>
      dari <span id="organization-total-count">{{ number_format($totalOrganisasi, 0, ',', '.') }}</span> organisasi
    </span>
  </div>

  @if ($organisasi->isEmpty())
    <div class="empty-state">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M21 19H23V21H1V19H3V4C3 3.44772 3.44772 3 4 3H14C14.5523 3 15 3.44772 15 4V19H17V11H17V9H20C20.5523 9 21 9.44772 21 10V19ZM5 5V19H13V5H5Z"/>
      </svg>
      <h3>Belum Ada Data Organisasi</h3>
      <p>Data organisasi akan muncul setelah ditambahkan ke portal.</p>
    </div>
  @else
    <div class="organisasi-grid" id="organization-grid">
      @foreach ($organisasi as $organization)
        <a
          class="org-card"
          href="{{ route('organisasi', ['organization' => $organization->getKey()]) }}#selected-opd-title"
          data-organization-name="{{ $organization->name }}"
          data-organization-alias="{{ $organization->alias }}"
          data-organization-category="{{ $organization->organization_category }}"
          data-organization-type="{{ $organization->organization_type }}"
          data-dataset-count="{{ $publishedDatasetCounts[$organization->getKey()] ?? 0 }}"
          @if($selectedOrganization?->is($organization)) aria-current="true" @endif
        >
          <div class="org-header">
            @php
              $cardPhotoPath = $organization->profilePhotoPath();
              /** @var \Illuminate\Filesystem\FilesystemAdapter $publicDisk */
              $publicDisk = Storage::disk('public');
            @endphp
            <div class="org-icon">
              <img
                class="{{ $cardPhotoPath ? 'is-photo' : 'is-fallback' }}"
                src="{{ $cardPhotoPath ? $publicDisk->url($cardPhotoPath) : asset('image/logo-sulteng.png') }}"
                alt=""
              >
            </div>
            <div class="org-content">
              <h3 class="org-title">{{ $organization->name }}</h3>
              <p class="org-description">{{ $organization->description }}</p>
            </div>
          </div>
          <span class="org-card-dataset-count" aria-label="{{ number_format($publishedDatasetCounts[$organization->getKey()] ?? 0, 0, ',', '.') }} dataset">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/></svg>
            {{ number_format($publishedDatasetCounts[$organization->getKey()] ?? 0, 0, ',', '.') }} Dataset
          </span>
          <span class="org-card-arrow" aria-hidden="true">&rarr;</span>
        </a>
      @endforeach
    </div>
    <p class="organization-filter-empty" id="organization-filter-empty" hidden>Tidak ada organisasi yang cocok dengan filter.</p>
  @endif
  </div>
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

const organizationGrid = document.getElementById('organization-grid');
const organizationBrowser = document.querySelector('.organization-browser');
const organizationViewButtons = document.querySelectorAll('[data-organization-view]');
const organizationSort = document.getElementById('organization-sort');
const organizationSearch = document.getElementById('organization-search');
const organizationCategoryFilter = document.getElementById('organization-category-filter');
const organizationTypeFilter = document.getElementById('organization-type-filter');
const organizationVisibleCount = document.getElementById('organization-visible-count');
const organizationFilterEmpty = document.getElementById('organization-filter-empty');
let organizationCloseTimer;

const normalizeOrganizationFilter = (value) => value.trim().toLocaleLowerCase('id');
const closeOrganizationProfile = () => {
  if (!organizationBrowser?.classList.contains('has-selection')) return;

  const detail = organizationBrowser.querySelector('.opd-detail');
  if (!detail) return;

  const loader = document.getElementById('loader');
  const content = document.getElementById('content');
  if (loader && content) {
    loader.classList.remove('hide');
    content.classList.remove('show');
    window.clearTimeout(organizationCloseTimer);
    organizationCloseTimer = window.setTimeout(() => {
      loader.classList.add('hide');
      content.classList.add('show');
    }, 1200);
  }

  organizationBrowser.classList.remove('has-selection');
  detail.remove();
  organizationGrid?.querySelector('[aria-current="true"]')?.removeAttribute('aria-current');

  const url = new URL(window.location.href);
  url.searchParams.delete('organization');
  window.history.replaceState(window.history.state, '', `${url.pathname}${url.search}${url.hash}`);
};

document.addEventListener('click', (event) => {
  if (!(event.target instanceof Element) || event.target.closest('#organization-grid')) return;
  closeOrganizationProfile();
}, true);

const applyOrganizationFilters = () => {
  if (!organizationGrid) return;

  const search = normalizeOrganizationFilter(organizationSearch?.value ?? '');
  const category = normalizeOrganizationFilter(organizationCategoryFilter?.value ?? '');
  const type = normalizeOrganizationFilter(organizationTypeFilter?.value ?? '');
  const cards = Array.from(organizationGrid.querySelectorAll('.org-card'));
  let visibleCount = 0;

  cards.forEach((card) => {
    const name = normalizeOrganizationFilter(card.dataset.organizationName ?? '');
    const alias = normalizeOrganizationFilter(card.dataset.organizationAlias ?? '');
    const cardCategory = normalizeOrganizationFilter(card.dataset.organizationCategory ?? '');
    const cardType = normalizeOrganizationFilter(card.dataset.organizationType ?? '');
    const matches = (!search || name.includes(search) || alias.includes(search))
      && (!category || cardCategory === category)
      && (!type || cardType === type);

    card.hidden = !matches;
    if (matches) visibleCount++;
  });

  if (organizationVisibleCount) {
    organizationVisibleCount.textContent = new Intl.NumberFormat('id-ID').format(visibleCount);
  }
  if (organizationFilterEmpty) organizationFilterEmpty.hidden = visibleCount > 0;
};

organizationSearch?.addEventListener('input', applyOrganizationFilters);
organizationCategoryFilter?.addEventListener('change', applyOrganizationFilters);
organizationTypeFilter?.addEventListener('change', applyOrganizationFilters);

organizationViewButtons.forEach((button) => {
  button.addEventListener('click', () => {
    if (!organizationGrid) return;

    const isList = button.dataset.organizationView === 'list';
    organizationGrid.classList.toggle('is-list', isList);
    organizationViewButtons.forEach((viewButton) => {
      viewButton.setAttribute('aria-pressed', String(viewButton === button));
    });
  });
});

organizationSort.addEventListener('change', () => {
  if (!organizationGrid) return;

  const [sortBy, direction] = organizationSort.value.split('-');
  const cards = Array.from(organizationGrid.querySelectorAll('.org-card'));
  const multiplier = direction === 'desc' ? -1 : 1;

  cards.sort((first, second) => {
    if (sortBy === 'datasets') {
      return (Number(first.dataset.datasetCount) - Number(second.dataset.datasetCount)) * multiplier;
    }

    return first.dataset.organizationName.localeCompare(second.dataset.organizationName, 'id', {
      sensitivity: 'base',
    }) * multiplier;
  });

  cards.forEach((card) => organizationGrid.append(card));
});
</script>

<script nonce="{{ $cspNonce }}">
(() => {
  if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    return;
  }

  const revealElements = document.querySelectorAll([
    '.organisasi-hero',
    '.opd-detail',
    '.organization-filter-bar',
    '.organization-toolbar',
    '.organisasi-grid .org-card',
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

</body>
</html>

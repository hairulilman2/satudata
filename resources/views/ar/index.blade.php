<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
<title>Peta AR - Satu Data Sulawesi Tengah</title>
<style>
:root{--biru:#0e3aa3;--biru-muda:#e8f0fe;--teks:#101828;--redup:#667085;--garis:#d0d5dd;--kuning:#f2a900;--hijau:#1d9e75;--abu:#8a96a8;--merah:#b42318}
*{box-sizing:border-box}
html,body{margin:0;height:100%;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--teks);overflow:hidden}
#ar-kamera{position:fixed;inset:0;z-index:0;width:100%;height:100%;object-fit:cover;background:#101828}
a-scene{position:fixed!important;inset:0;z-index:1;width:100%;height:100%}
a-scene canvas{background:transparent;touch-action:none;cursor:grab}
a-scene canvas.sedang-digeser{cursor:grabbing}
.hud{position:fixed;z-index:20;left:0;right:0;pointer-events:none}
.hud > *{pointer-events:auto}
.atas{top:0;padding:10px 12px;background:rgba(255,255,255,.94);border-bottom:1px solid var(--garis)}
.atas h1{margin:0 0 8px;font-size:15px;font-weight:700;color:var(--biru)}
#ar-status{position:fixed;z-index:20;left:50%;transform:translateX(-50%);top:128px;max-width:88%;padding:8px 14px;border-radius:999px;background:rgba(16,24,40,.85);color:#fff;font-size:13px;text-align:center}
#ar-status.galat{background:var(--merah)}
#ar-memuat{position:fixed;inset:0;z-index:30;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;background:#fff;color:var(--biru);font-size:15px;font-weight:600;text-align:center;padding:24px}
#ar-memuat small{display:block;margin-top:4px;color:var(--redup);font-weight:400;font-size:13px}
#ar-memuat a{color:var(--biru)}
#scan-prompt{position:fixed;z-index:20;left:50%;top:50%;transform:translate(-50%,-50%);width:min(360px,calc(100vw - 32px));padding:16px;border:1px solid rgba(255,255,255,.6);border-radius:14px;background:rgba(16,24,40,.82);color:#fff;text-align:center;box-shadow:0 8px 28px rgba(16,24,40,.22)}
#scan-prompt strong{display:block;font-size:16px}
#scan-prompt p{margin:7px 0 0;font-size:13px;line-height:1.45}
#scan-prompt a{display:inline-block;margin-top:10px;color:#dbeafe;font-size:12px;font-weight:700}
#peta-kontrol{position:fixed;right:12px;bottom:calc(18px + env(safe-area-inset-bottom));z-index:21;display:flex;flex-direction:column;align-items:flex-end;gap:8px}
#peta-kontrol[hidden]{display:none}
.kontrol-zoom,.kontrol-arah{display:grid;gap:4px;padding:4px;border:1px solid rgba(255,255,255,.55);border-radius:12px;background:rgba(16,24,40,.8);box-shadow:0 2px 8px rgba(16,24,40,.2)}
.kontrol-zoom{grid-template-columns:repeat(2,40px)}
.kontrol-arah{grid-template-columns:repeat(3,40px);grid-template-rows:repeat(3,40px)}
.peta-kontrol button{width:40px;height:40px;border:1px solid rgba(255,255,255,.25);border-radius:8px;background:#fff;color:var(--biru);font:700 20px/1 system-ui,sans-serif;cursor:pointer;touch-action:manipulation}
.peta-kontrol button:focus-visible{outline:3px solid var(--kuning);outline-offset:1px}
#peta-putar-atas{grid-column:2;grid-row:1}
#peta-putar-kiri{grid-column:1;grid-row:2}
#peta-reset{grid-column:2;grid-row:2}
#peta-putar-kanan{grid-column:3;grid-row:2}
#peta-putar-bawah{grid-column:2;grid-row:3}
.petunjuk-kontrol{margin:0;padding:5px 8px;border-radius:8px;background:rgba(16,24,40,.8);color:#fff;font-size:10px;text-align:right}
#ar-status[hidden],#ar-memuat[hidden],#scan-prompt[hidden]{display:none}
#dataset-panel{position:fixed;top:50%;right:16px;transform:translateY(-50%);z-index:22;width:min(360px,calc(100vw - 32px));max-height:72vh;overflow:auto;padding:14px;border:1px solid var(--garis);border-radius:14px;background:#fff;box-shadow:0 8px 28px rgba(16,24,40,.2)}
#dataset-panel[hidden]{display:none}
.panel-kepala{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px}
.panel-kepala p{margin:0 0 3px;color:var(--redup);font-size:11px}
.panel-kepala h2{margin:0;font-size:16px}
#dataset-tutup{flex:0 0 auto;border:1px solid var(--garis);background:#fff;border-radius:8px;height:32px;padding:0 12px;font:inherit;font-size:13px;cursor:pointer}
.dataset-card{border:1px solid #d9dee8;border-radius:12px;padding:12px;background:#fff}
.dataset-card+.dataset-card{margin-top:9px}
.dataset-card-header{display:flex;align-items:center;gap:9px;margin-bottom:8px}
.dataset-card-icon{width:30px;height:30px;flex:0 0 auto;display:flex;align-items:center;justify-content:center;border:1px solid #e1e7f0;border-radius:9px;background:#f5f8fd;color:#1c5cf0}
.dataset-card-icon svg{width:16px;height:16px}
.dataset-card h3{margin:0;font-size:13px;line-height:1.35}
.dataset-card p{margin:0 0 9px;color:var(--redup);font-size:11px;line-height:1.45}
.dataset-tags{display:flex;flex-wrap:wrap;gap:5px}
.dataset-tag{display:inline-flex;align-items:center;gap:4px;min-height:20px;padding:2px 7px;border-radius:6px;background:var(--biru-muda);color:var(--biru);font-size:10px;font-weight:600}
.dataset-actions{display:flex;flex-wrap:wrap;align-items:center;gap:14px;margin-top:10px}
.dataset-link{padding:0;border:0;background:transparent;color:var(--biru);font:700 11px system-ui,sans-serif;cursor:pointer}
.dataset-detail-link{color:var(--biru);font-size:11px;font-weight:700}
.dataset-kosong{margin:8px 0;color:var(--redup);font-size:13px}
#dataset-chart-view{position:fixed;inset:0;z-index:25;pointer-events:none}
#dataset-chart-view[hidden]{display:none}
.dataset-chart-toolbar{position:absolute;top:76px;left:12px;right:12px;display:flex;flex-wrap:wrap;align-items:flex-start;gap:8px;pointer-events:none}
.dataset-chart-header{display:flex;flex:1 1 270px;align-items:flex-start;gap:8px;min-width:0}
#dataset-chart-back{flex:0 0 auto;padding:9px 12px;border:1px solid rgba(255,255,255,.55);border-radius:8px;background:rgba(16,24,40,.86);color:#fff;font:600 13px system-ui,sans-serif;cursor:pointer;pointer-events:auto}
#dataset-chart-back:focus-visible{outline:3px solid var(--kuning);outline-offset:2px}
.dataset-chart-heading{min-width:0;padding:8px 10px;border:1px solid rgba(255,255,255,.3);border-radius:8px;background:rgba(16,24,40,.78);color:#fff;pointer-events:auto}
.dataset-chart-heading h2{margin:0;font-size:14px;line-height:1.35}
.dataset-chart-heading p{margin:4px 0 0;color:#e4e7ec;font-size:10px}
.dataset-chart-types{display:flex;gap:5px;margin-left:auto;pointer-events:auto}
.dataset-chart-type{padding:9px 11px;border:1px solid rgba(255,255,255,.5);border-radius:8px;background:rgba(16,24,40,.78);color:#fff;font:700 11px system-ui,sans-serif;cursor:pointer}
.dataset-chart-type[aria-pressed="true"]{border-color:#f2a900;background:#0e3aa3}
#dataset-chart-status{flex:1 0 100%;width:max-content;max-width:100%;margin:0 auto;padding:7px 12px;border-radius:8px;background:rgba(16,24,40,.82);color:#fff;font-size:12px;text-align:center;pointer-events:auto}
#dataset-chart-status[hidden]{display:none}
@media(max-width:760px){
  #dataset-panel{top:auto;right:12px;bottom:calc(12px + env(safe-area-inset-bottom));left:12px;transform:none;width:auto;max-height:34vh}
  .dataset-chart-toolbar{top:72px;left:8px;right:8px}
  .dataset-chart-header{flex-basis:100%}
  .dataset-chart-types{margin-left:auto}
}
</style>
<script src="https://cdn.jsdelivr.net/npm/aframe@1.5.0/dist/aframe-v1.5.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/mind-ar@1.2.5/dist/mindar-image-aframe.prod.js"></script>
</head>
<body>
<div id="ar-memuat">
  <div>Menyiapkan kamera AR…
    <small>Izinkan akses kamera saat diminta.</small>
  </div>
</div>

<header class="hud atas">
  <h1>Satu Data Sulawesi Tengah · Peta AR</h1>
</header>
<div id="ar-status" role="status" hidden></div>
<div id="scan-prompt" role="status">
  <strong>Pindai penanda satu kali</strong>
  <p>Arahkan kamera ke gambar peta Sulteng. Setelah dikenali, peta tetap tampil tanpa perlu memindai ulang.</p>
  <a href="{{ asset('ar-assets/peta-target.png') }}" target="_blank" rel="noopener">Lihat gambar penanda</a>
</div>

<aside id="dataset-panel" aria-live="polite" hidden>
  <div class="panel-kepala">
    <div><p>Dataset wilayah</p><h2 id="dataset-panel-judul"></h2></div>
    <button type="button" id="dataset-tutup">Tutup</button>
  </div>
  <div id="dataset-panel-list"></div>
</aside>

<section id="dataset-chart-view" aria-labelledby="dataset-chart-title" hidden>
  <div class="dataset-chart-toolbar">
    <header class="dataset-chart-header">
      <button type="button" id="dataset-chart-back">← Kembali ke peta</button>
      <div class="dataset-chart-heading">
        <h2 id="dataset-chart-title"></h2>
        <p id="dataset-chart-meta"></p>
      </div>
    </header>
    <div id="dataset-chart-types" class="dataset-chart-types" role="group" aria-label="Pilih grafik 3D" hidden>
      <button type="button" class="dataset-chart-type" data-chart-mode="bar" aria-pressed="true">Batang 3D</button>
      <button type="button" class="dataset-chart-type" data-chart-mode="donut" aria-pressed="false">Donat 3D</button>
    </div>
    <p id="dataset-chart-status" role="status" hidden></p>
  </div>
</section>

<nav id="peta-kontrol" aria-label="Kontrol peta 3D" hidden>
  <div class="kontrol-zoom" role="group" aria-label="Perbesar atau perkecil peta">
    <button type="button" id="peta-zoom-in" aria-label="Perbesar peta">+</button>
    <button type="button" id="peta-zoom-out" aria-label="Perkecil peta">−</button>
  </div>
  <div class="kontrol-arah" role="group" aria-label="Putar peta">
    <button type="button" id="peta-putar-atas" aria-label="Putar peta ke atas">↑</button>
    <button type="button" id="peta-putar-kiri" aria-label="Putar peta ke kiri">←</button>
    <button type="button" id="peta-reset" aria-label="Atur ulang tampilan peta">↺</button>
    <button type="button" id="peta-putar-kanan" aria-label="Putar peta ke kanan">→</button>
    <button type="button" id="peta-putar-bawah" aria-label="Putar peta ke bawah">↓</button>
  </div>
  <p class="petunjuk-kontrol">Geser untuk putar · Cubit untuk zoom</p>
</nav>

<a-scene embedded
         mindar-image="imageTargetSrc: {{ asset('ar-assets/peta-target.mind') }}; autoStart: true; uiLoading: no; uiScanning: no; uiError: no; maxTrack: 1"
         color-space="sRGB" renderer="alpha: true; antialias: true; colorManagement: true; physicallyCorrectLights: true"
         vr-mode-ui="enabled: false" device-orientation-permission-ui="enabled: false">
  <a-camera id="kamera-ar" position="0 0 0" look-controls="enabled: false" cursor="fuse: false; rayOrigin: mouse;" raycaster="far: 10000; objects: .klik">
    <a-entity id="dataset-chart-3d" visible="false"></a-entity>
  </a-camera>
  <a-entity light="type: ambient; intensity: 0.9"></a-entity>
  <a-entity light="type: directional; intensity: 0.9" position="0.5 -0.6 1"></a-entity>
  <a-entity id="target-peta" mindar-image-target="targetIndex: 0">
    <a-entity id="peta-3d" peta-3d visible="false"></a-entity>
  </a-entity>
</a-scene>

<script nonce="{{ $cspNonce }}">
window.AR_CONFIG = {
  peta: @json(route('ar.map')),
  wilayah: @json(route('ar.region', ['code' => '__KODE__'])),
  dataset: @json(route('ar.dataset', ['dataMasterId' => '__ID__'])),
  geojson: @json(asset('data/sulawesi-tengah-adm2.geojson')),
  layout: @json(asset('ar-assets/peta-layout.json')),
  aspect: 420 / 438,
  tinggiMaks: 0.12
};
</script>
<script src="{{ asset('ar-assets/peta-geo.js') }}?v={{ filemtime(public_path('ar-assets/peta-geo.js')) }}"></script>
<script src="{{ asset('ar-assets/ar.js') }}?v={{ filemtime(public_path('ar-assets/ar.js')) }}"></script>
</body>
</html>

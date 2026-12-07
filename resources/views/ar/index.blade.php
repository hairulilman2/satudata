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
.hud{position:fixed;z-index:20;left:0;right:0;pointer-events:none}
.hud > *{pointer-events:auto}
.atas{top:0;padding:10px 12px;background:rgba(255,255,255,.94);border-bottom:1px solid var(--garis)}
.atas h1{margin:0 0 8px;font-size:15px;font-weight:700;color:var(--biru)}
.baris{display:flex;gap:8px}
.baris select{flex:1;min-width:0;height:36px;border:1px solid var(--garis);border-radius:8px;background:#fff;padding:0 8px;font:inherit;font-size:13px}
.baris select#pilih-tahun{flex:0 0 92px}
.info{margin:8px 0 0;font-size:12px;color:var(--redup)}
.legenda{display:flex;flex-wrap:wrap;gap:10px;margin-top:6px;font-size:11px;color:var(--redup)}
.legenda i{display:inline-block;width:10px;height:10px;border-radius:2px;margin-right:4px;vertical-align:-1px}
#ar-status{position:fixed;z-index:20;left:50%;transform:translateX(-50%);top:128px;max-width:88%;padding:8px 14px;border-radius:999px;background:rgba(16,24,40,.85);color:#fff;font-size:13px;text-align:center}
#ar-status.galat{background:var(--merah)}
#ar-memuat{position:fixed;inset:0;z-index:30;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;background:#fff;color:var(--biru);font-size:15px;font-weight:600;text-align:center;padding:24px}
#ar-memuat small{display:block;margin-top:4px;color:var(--redup);font-weight:400;font-size:13px}
#ar-memuat a{color:var(--biru)}
#ar-panel{bottom:0;max-height:52vh;overflow:auto;background:#fff;border-top:1px solid var(--garis);border-radius:16px 16px 0 0;padding:12px 14px 18px}
#ar-panel[hidden],#ar-status[hidden],#ar-memuat[hidden]{display:none}
.panel-kepala{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px}
.panel-kepala h2{margin:0;font-size:16px}
#ar-tutup{border:1px solid var(--garis);background:#fff;border-radius:8px;height:32px;padding:0 12px;font:inherit;font-size:13px;cursor:pointer}
.kartu{border:1px solid var(--garis);border-radius:12px;padding:10px 12px;margin-bottom:8px}
.kartu h3{margin:0;font-size:14px}
.kartu p{margin:4px 0 0;font-size:12px}
.kartu .meta{color:var(--redup)}
.kartu .nilai{font-size:22px;font-weight:700;color:var(--biru);margin-top:6px}
.tren.naik{color:var(--hijau)}.tren.turun{color:var(--merah)}.tren.tetap{color:var(--redup)}
.bukti{color:var(--redup)}.bukti.ok{color:var(--hijau);font-weight:600}
.kartu a{color:var(--biru);font-size:12px}
.kartu .buka{display:inline-block;margin-top:8px;padding:6px 12px;border-radius:8px;background:var(--biru);color:#fff;text-decoration:none}
.kosong{margin:8px 0;color:var(--redup);font-size:13px}
</style>
</head>
<body>
<div id="ar-memuat">
  <div>Memuat kamera dan peta AR…
    <small>Izinkan akses kamera saat diminta.<br>Belum punya penanda? <a href="{{ asset('ar-assets/penanda-sulteng.png') }}" target="_blank" rel="noopener">Buka gambar penanda</a></small>
  </div>
</div>

<header class="hud atas">
  <h1>Satu Data Sulawesi Tengah · Peta AR</h1>
  <div class="baris">
    <select id="pilih-indikator" aria-label="Indikator"></select>
    <select id="pilih-tahun" aria-label="Tahun"></select>
  </div>
  <p class="info" id="ar-info"></p>
  <div class="legenda" aria-label="Keterangan warna">
    <span><i style="background:#f2a900"></i>Tertinggi</span>
    <span><i style="background:#1d9e75"></i>Sedang</span>
    <span><i style="background:#8a96a8"></i>Rendah</span>
    <span><i style="background:#cfd6e4"></i>Tidak ada data</span>
  </div>
</header>
<div id="ar-status" role="status" hidden></div>

<section id="ar-panel" class="hud" aria-live="polite" hidden>
  <div class="panel-kepala"><h2 id="ar-panel-judul"></h2><button type="button" id="ar-tutup">Tutup</button></div>
  <div id="ar-panel-isi"></div>
</section>

<a-scene mindar-image="imageTargetSrc: {{ asset('ar-assets/targets.mind') }}; maxTrack: 1; uiLoading: no; uiScanning: no; uiError: no;"
         color-space="sRGB" renderer="colorManagement: true, physicallyCorrectLights"
         vr-mode-ui="enabled: false" device-orientation-permission-ui="enabled: false">
  <a-camera position="0 0 0" look-controls="enabled: false" cursor="fuse: false; rayOrigin: mouse;" raycaster="far: 10000; objects: .klik"></a-camera>
  <a-entity light="type: ambient; intensity: 0.9"></a-entity>
  <a-entity light="type: directional; intensity: 0.9" position="0.5 -0.6 1"></a-entity>
  <a-entity mindar-image-target="targetIndex: 0">
    <a-entity peta-3d></a-entity>
  </a-entity>
</a-scene>

<script>
window.AR_CONFIG = {
  peta: @json(route('ar.map')),
  wilayah: @json(route('ar.region', ['code' => '__KODE__'])),
  geojson: @json(asset('data/sulawesi-tengah-adm2.geojson')),
  layout: @json(asset('ar-assets/penanda.json')),
  tinggiMaks: 0.12
};
</script>
<script src="https://cdn.jsdelivr.net/npm/aframe@1.5.0/dist/aframe.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/mind-ar@1.2.5/dist/mindar-image-aframe.prod.js"></script>
<script src="{{ asset('ar-assets/peta-geo.js') }}"></script>
<script src="{{ asset('ar-assets/ar.js') }}"></script>
</body>
</html>

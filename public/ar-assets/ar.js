/*
 * Pindai penanda sekali untuk membuka peta AR dan grafik dataset 3D.
 * Sentuh wilayah untuk memilih dataset terbit dari /ar/wilayah/{kode}.
 */
(function () {
  const cfg = window.AR_CONFIG;

  // Tampilkan sebab di layar pemuatan agar tidak menggantung tanpa penjelasan.
  function tampilkanMasalah(judul, petunjuk) {
    const el = document.getElementById('ar-memuat');
    if (!el) { return; }
    el.hidden = false;
    el.innerHTML = '<div>' + judul + '<small>' + petunjuk + '</small></div>';
  }

  if (typeof AFRAME === 'undefined' || !AFRAME.components['mindar-image-target']) {
    tampilkanMasalah(
      'Pustaka AR gagal dimuat.',
      'Periksa koneksi internet dan muat ulang halaman.'
    );
    return;
  }

  if (!window.isSecureContext || !navigator.mediaDevices) {
    tampilkanMasalah(
      'Kamera hanya bisa dipakai lewat HTTPS atau localhost.',
      'Buka halaman ini lewat alamat https:// dari tunnel (bukan http:// dan bukan alamat IP).'
    );
    return;
  }

  const THREE = AFRAME.THREE;
  const WARNA_WILAYAH = {
    banggai: 0xef4444,
    banggaikepulauan: 0xf87171,
    banggailaut: 0xfb923c,
    buol: 0x4f80f5,
    donggala: 0x22c55e,
    palu: 0x0ea5a4,
    morowali: 0x8b5cf6,
    morowaliutara: 0xc084fc,
    parigimoutong: 0xf28c1d,
    poso: 0xf59e0b,
    sigi: 0x14b8a6,
    tojounauna: 0xfacc15,
    tolitoli: 0x6d93f8,
  };
  const KOREKSI_LABEL = {
    parigimoutong: [0.05, -0.04],
    banggaikepulauan: [-0.035, 0.025],
    banggailaut: [0.04, -0.025],
  };
  const TINGGI_DASAR = 0.04;
  const WARNA_GRAFIK = ['#1769d2', '#f59e0b', '#10a37f', '#e34b6f', '#8158c9', '#19a7ce', '#8b9b1e', '#e47728'];
  const state = {
    data: null,
    terpilih: null,
    siap: false,
    scanSelesai: false,
    chartOpen: false,
    chartMode: 'bar',
    chartData: null,
    chartGroup: null,
    chartRequest: 0,
    wilayah: new Map(),
    view: { zoom: 1, rotationX: -0.22, rotationY: 0, baseScale: 0 },
  };

  const $ = function (id) { return document.getElementById(id); };
  const esc = function (teks) {
    return String(teks === null || teks === undefined ? '' : teks).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };

  function status(pesan, galat) {
    const el = $('ar-status');
    el.textContent = pesan || '';
    el.hidden = !pesan;
    el.classList.toggle('galat', !!galat);
  }

  function buatLabel(nama) {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 128;
    const context = canvas.getContext('2d');
    let ukuran = 72;
    context.textAlign = 'center';
    context.textBaseline = 'middle';
    context.font = '700 ' + ukuran + 'px Arial, sans-serif';
    ukuran = Math.max(24, Math.min(96, Math.floor(ukuran * 460 / context.measureText(nama).width)));
    context.font = '700 ' + ukuran + 'px Arial, sans-serif';
    context.lineJoin = 'round';
    context.lineWidth = 12;
    context.strokeStyle = 'rgba(255,255,255,0.98)';
    context.strokeText(nama, canvas.width / 2, canvas.height / 2, 480);
    context.fillStyle = '#101828';
    context.fillText(nama, canvas.width / 2, canvas.height / 2, 480);

    const texture = new THREE.CanvasTexture(canvas);
    const material = new THREE.MeshBasicMaterial({
      map: texture,
      transparent: true,
      depthTest: false,
      depthWrite: false,
      toneMapped: false,
      side: THREE.DoubleSide,
    });
    const mesh = new THREE.Mesh(new THREE.PlaneGeometry(0.13, 0.032), material);
    mesh.renderOrder = 10;

    return mesh;
  }

  function aturUkuranPeta(scene) {
    const peta = $('peta-3d');
    if (!scene.camera || !peta) { return; }

    const jarak = 1.5;
    const tinggiTampilan = 2 * jarak * Math.tan(scene.camera.fov * Math.PI / 360);
    const lebarTampilan = tinggiTampilan * window.innerWidth / window.innerHeight;
    const tinggiHeader = document.querySelector('.atas').getBoundingClientRect().height;
    const panelTerbuka = !$('dataset-panel').hidden;
    const desktop = window.innerWidth > 760;
    const lebarPanel = panelTerbuka && desktop ? Math.min(360, window.innerWidth - 32) : 0;
    const tinggiPanel = panelTerbuka && !desktop ? Math.min(window.innerHeight * 0.34, 280) : 0;
    const marginSamping = lebarPanel ? 28 : 0;
    const insetAtas = tinggiHeader + 16;
    const insetBawah = tinggiPanel + 16;
    const lebarArea = lebarTampilan * Math.max(120, window.innerWidth - lebarPanel - marginSamping) / window.innerWidth;
    const tinggiArea = tinggiTampilan * Math.max(120, window.innerHeight - insetAtas - insetBawah) / window.innerHeight;
    const skala = Math.min(lebarArea, tinggiArea / cfg.aspect) * 0.88;
    const geserX = lebarPanel ? (lebarPanel + marginSamping) / 2 * lebarTampilan / window.innerWidth : 0;
    const geserY = (insetBawah - insetAtas) / 2 * tinggiTampilan / window.innerHeight;

    peta.object3D.position.set(-geserX, geserY, -jarak);
    state.view.baseScale = skala;
    if (state.chartOpen) {
      $('dataset-chart-3d').object3D.position.copy(peta.object3D.position);
      terapkanTampilanPeta($('dataset-chart-3d'));
    } else {
      terapkanTampilanPeta(peta);
    }
  }

  function kunciPemindaian(scene) {
    if (state.scanSelesai) { return; }

    const target = $('target-peta');
    const peta = $('peta-3d');
    const kamera = $('kamera-ar');
    if (!target || !peta || !kamera) { return; }

    const posisi = peta.object3D.position.clone();
    const rotasi = peta.object3D.rotation.clone();
    const skala = peta.object3D.scale.clone();
    target.removeChild(peta);
    kamera.appendChild(peta);
    peta.setAttribute('position', { x: posisi.x, y: posisi.y, z: posisi.z });
    peta.setAttribute('rotation', {
      x: THREE.MathUtils.radToDeg(rotasi.x),
      y: THREE.MathUtils.radToDeg(rotasi.y),
      z: THREE.MathUtils.radToDeg(rotasi.z),
    });
    peta.setAttribute('scale', { x: skala.x, y: skala.y, z: skala.z });
    peta.setAttribute('visible', true);
    target.removeAttribute('mindar-image-target');

    state.scanSelesai = true;
    aturKlipKamera(scene);
    $('scan-prompt').hidden = true;
    $('peta-kontrol').hidden = false;
    status('Penanda terdeteksi. Peta tetap tampil tanpa memindai ulang.');
    aturUkuranPeta(scene);
    window.setTimeout(function () { status(''); }, 4000);
  }

  function aturKlipKamera(scene) {
    if (!scene.camera) { return; }
    scene.camera.near = 0.1;
    scene.camera.updateProjectionMatrix();
  }

  function terapkanTampilanPeta(peta) {
    peta.object3D.rotation.set(state.view.rotationX, state.view.rotationY, 0);
    const skalaGrafik = peta.id === 'dataset-chart-3d' ? 0.78 : 1;
    peta.object3D.scale.setScalar(state.view.baseScale * state.view.zoom * skalaGrafik);
  }

  function ubahZoom(faktor) {
    state.view.zoom = Math.max(0.55, Math.min(3.5, state.view.zoom * faktor));
    terapkanTampilanPeta(state.chartOpen ? $('dataset-chart-3d') : $('peta-3d'));
  }

  function putarPeta(horizontal, vertikal) {
    state.view.rotationY += horizontal;
    state.view.rotationX = Math.max(-1.35, Math.min(1.35, state.view.rotationX + vertikal));
    terapkanTampilanPeta(state.chartOpen ? $('dataset-chart-3d') : $('peta-3d'));
  }

  function resetTampilanPeta() {
    state.view.zoom = 1;
    state.view.rotationX = -0.22;
    state.view.rotationY = 0;
    terapkanTampilanPeta(state.chartOpen ? $('dataset-chart-3d') : $('peta-3d'));
  }

  function pasangKontrolGeser(scene) {
    const canvas = scene.canvas;
    if (!canvas) { return; }

    const titik = new Map();
    let jarakPinch = 0;
    let bergerak = false;
    const jarakAntartitik = function () {
      const posisi = Array.from(titik.values());
      return Math.hypot(posisi[0].x - posisi[1].x, posisi[0].y - posisi[1].y);
    };

    canvas.addEventListener('pointerdown', function (event) {
      if (event.pointerType === 'mouse' && event.button !== 0) { return; }
      const camera = scene.camera && scene.camera.el;
      const raycaster = camera && camera.components.raycaster;
      if (raycaster) { raycaster.checkIntersections(); }
      if (titik.size === 0) { bergerak = false; }
      titik.set(event.pointerId, { x: event.clientX, y: event.clientY });
      if (titik.size === 2) { jarakPinch = jarakAntartitik(); }
      if (event.pointerType !== 'mouse' && canvas.setPointerCapture) { canvas.setPointerCapture(event.pointerId); }
    });

    canvas.addEventListener('pointermove', function (event) {
      const sebelumnya = titik.get(event.pointerId);
      if (!sebelumnya) { return; }

      const sekarang = { x: event.clientX, y: event.clientY };
      if (titik.size >= 2) {
        titik.set(event.pointerId, sekarang);
        const jarakBaru = jarakAntartitik();
        if (jarakPinch > 0 && Math.abs(jarakBaru - jarakPinch) > 1) {
          ubahZoom(jarakBaru / jarakPinch);
          bergerak = true;
        }
        jarakPinch = jarakBaru;
        return;
      }

      const dx = sekarang.x - sebelumnya.x;
      const dy = sekarang.y - sebelumnya.y;
      if (Math.hypot(dx, dy) > 4) {
        bergerak = true;
        canvas.classList.add('sedang-digeser');
      }
      if (bergerak) { putarPeta(dx * 0.008, dy * 0.008); }
      titik.set(event.pointerId, sekarang);
    });

    const akhiriGeser = function (event) {
      if (!titik.has(event.pointerId)) { return; }
      titik.delete(event.pointerId);
      if (titik.size < 2) { jarakPinch = 0; }
      if (titik.size === 0) {
        canvas.classList.remove('sedang-digeser');
        bergerak = false;
      }
    };
    canvas.addEventListener('pointerup', akhiriGeser);
    canvas.addEventListener('pointercancel', akhiriGeser);
    canvas.addEventListener('wheel', function (event) {
      event.preventDefault();
      ubahZoom(event.deltaY < 0 ? 1.12 : 1 / 1.12);
    }, { passive: false });

    $('peta-zoom-in').addEventListener('click', function () { ubahZoom(1.2); });
    $('peta-zoom-out').addEventListener('click', function () { ubahZoom(1 / 1.2); });
    $('peta-putar-atas').addEventListener('click', function () { putarPeta(0, -0.18); });
    $('peta-putar-bawah').addEventListener('click', function () { putarPeta(0, 0.18); });
    $('peta-putar-kiri').addEventListener('click', function () { putarPeta(-0.18, 0); });
    $('peta-putar-kanan').addEventListener('click', function () { putarPeta(0.18, 0); });
    $('peta-reset').addEventListener('click', resetTampilanPeta);
  }

  function ambilJson(url) {
    return fetch(url, { headers: { Accept: 'application/json' } }).then(function (res) {
      if (!res.ok) { throw new Error('HTTP ' + res.status); }
      return res.json();
    });
  }

  AFRAME.registerComponent('peta-3d', {
    init: function () {
      const induk = this.el;
      Promise.all([ambilJson(cfg.layout), ambilJson(cfg.geojson)]).then(function (hasil) {
        PetaGeo.ekstrakPoligon(hasil[1], hasil[0], { jarakMin: 0.0015 }).forEach(function (item) {
          const el = document.createElement('a-entity');
          const group = new THREE.Group();
          const material = new THREE.MeshStandardMaterial({ color: WARNA_WILAYAH[item.kunci] || 0x94a3b8, roughness: 0.7, metalness: 0.05 });
          const label = buatLabel(item.nama);
          const posisiLabel = PetaGeo.titikLabel(item.polygons);
          const koreksi = KOREKSI_LABEL[item.kunci] || [0, 0];
          el.setAttribute('class', 'klik');
          el.setObject3D('mesh', group);
          el.setObject3D('label', label);
          label.position.set(posisiLabel[0] + koreksi[0], posisiLabel[1] + koreksi[1], TINGGI_DASAR + 0.008);
          el.addEventListener('click', function () { pilihWilayah(item.kunci); });
          induk.appendChild(el);
          state.wilayah.set(item.kunci, { group: group, label: label, material: material, polygons: item.polygons, nama: item.nama, info: null, tinggi: null });
        });
        state.siap = true;
        perbarui3D();
      }).catch(function () {
        status('Peta 3D gagal dimuat. Muat ulang halaman.', true);
      });
    },
  });

  function bangunUlang(region, tinggi) {
    if (region.tinggi !== null && Math.abs(region.tinggi - tinggi) < 1e-6) { return; }
    region.tinggi = tinggi;
    region.group.children.slice().forEach(function (mesh) {
      region.group.remove(mesh);
      mesh.geometry.dispose();
    });
    region.polygons.forEach(function (poligon) {
      region.group.add(new THREE.Mesh(PetaGeo.buatGeometri(THREE, poligon, tinggi), region.material));
    });
  }

  function perbarui3D() {
    if (!state.siap || !state.data) { return; }
    const peta = new Map(state.data.wilayah.map(function (w) { return [w.kunci, w]; }));
    state.wilayah.forEach(function (region, kunci) {
      const info = peta.get(kunci) || null;
      region.info = info;
      region.material.color.setHex(WARNA_WILAYAH[kunci] || 0x94a3b8);
      const tinggi = info && info.nilai !== null ? TINGGI_DASAR + info.tinggi * cfg.tinggiMaks : TINGGI_DASAR;
      bangunUlang(region, tinggi);
      region.label.position.z = tinggi + 0.008;
      region.material.emissive.setHex(kunci === state.terpilih ? 0x444444 : 0x000000);
    });
    const penyinar = document.querySelector('[raycaster]');
    if (penyinar && penyinar.components.raycaster) { penyinar.components.raycaster.refreshObjects(); }
  }

  function muatPeta() {
    return ambilJson(cfg.peta).then(function (data) {
      state.data = data;
      perbarui3D();
      if (state.terpilih) { muatWilayah(); }
    }).catch(function (error) {
      console.error('Data peta gagal dimuat:', error);
      status('Data peta gagal dimuat. Periksa koneksi.', true);
    });
  }

  function pilihWilayah(kunci) {
    state.terpilih = kunci;
    $('peta-kontrol').hidden = true;
    $('dataset-panel').hidden = false;
    $('dataset-panel-judul').textContent = state.wilayah.get(kunci).nama;
    $('dataset-panel-list').innerHTML = '<p class="dataset-kosong">Memuat dataset…</p>';
    aturUkuranPeta(document.querySelector('a-scene'));
    perbarui3D();
    muatWilayah();
  }

  function tutupPanel() {
    state.terpilih = null;
    $('dataset-panel').hidden = true;
    $('peta-kontrol').hidden = !state.scanSelesai;
    aturUkuranPeta(document.querySelector('a-scene'));
    perbarui3D();
  }

  function muatWilayah() {
    const region = state.wilayah.get(state.terpilih);
    const info = region && region.info;
    const isi = $('dataset-panel-list');

    if (!info) {
      isi.innerHTML = '<p class="dataset-kosong">Data wilayah belum siap.</p>';
      return;
    }

    const url = cfg.wilayah.replace('__KODE__', encodeURIComponent(info.kode));
    const untuk = state.terpilih;

    ambilJson(url).then(function (data) {
      if (state.terpilih !== untuk) { return; }
      const kartu = data.kartu_dataset || [];
      if (kartu.length === 0) {
        isi.innerHTML = '<p class="dataset-kosong">Belum ada dataset terbit untuk wilayah ini.</p>';
        return;
      }
      isi.innerHTML = kartu.map(kartuDataset).join('');
    }).catch(function (error) {
      if (state.terpilih !== untuk) { return; }
      console.error('Dataset wilayah gagal dimuat:', error);
      isi.innerHTML = '<p class="dataset-kosong">Dataset gagal dimuat. Coba buka wilayah ini kembali.</p>';
    });
  }

  function kartuDataset(d) {
    const deskripsi = d.deskripsi || d.opd || 'Deskripsi belum tersedia.';
    const tahun = d.tahun ? '<span class="dataset-tag">Data ' + esc(d.tahun) + '</span>' : '';
    const kategori = d.kategori ? '<span class="dataset-tag">' + esc(d.kategori) + '</span>' : '';

    return '<article class="dataset-card">'
      + '<div class="dataset-card-header"><span class="dataset-card-icon" aria-hidden="true">'
      + '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19V5M4 19h16M8 15v-4m4 4V8m4 7V9"/></svg>'
      + '</span><h3>' + esc(d.nama) + '</h3></div>'
      + '<p>' + esc(deskripsi) + '</p>'
      + '<div class="dataset-tags">' + tahun + kategori + '</div>'
      + '<div class="dataset-actions"><button type="button" class="dataset-link" data-dataset-id="' + esc(d.id) + '" aria-label="Tampilkan grafik ' + esc(d.nama) + '">Tampilkan grafik</button>'
      + '<a class="dataset-detail-link" href="' + esc(d.url) + '" target="_blank" rel="noopener">Buka halaman dataset</a></div>'
      + '</article>';
  }

  function formatNilaiGrafik(nilai) {
    return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(nilai);
  }

  function titikGrafik(data) {
    return (Array.isArray(data) ? data : []).map(function (titik) {
      const nilai = Number(titik && titik.value);
      if (!Number.isFinite(nilai)) { return null; }
      return { label: String(titik.label === null || titik.label === undefined ? 'Data' : titik.label), value: nilai };
    }).filter(Boolean);
  }

  function tambahLabelGrafik(group, teks, x, y, z, skalaX, skalaY) {
    const label = buatLabel(teks);
    label.position.set(x, y, z);
    label.scale.set(skalaX, skalaY, 1);
    group.add(label);
  }

  function bersihkanGrafik3D() {
    if (!state.chartGroup) { return; }
    $('dataset-chart-3d').object3D.remove(state.chartGroup);
    state.chartGroup.traverse(function (objek) {
      if (objek.geometry) { objek.geometry.dispose(); }
      const bahan = Array.isArray(objek.material) ? objek.material : [objek.material];
      bahan.filter(Boolean).forEach(function (material) {
        if (material.map) { material.map.dispose(); }
        material.dispose();
      });
    });
    state.chartGroup = null;
  }

  function gambarGrafikBatang3D(group, titik) {
    tambahLabelGrafik(group, 'GRAFIK BATANG', 0, 0.58, 0.06, 8, 4);
    if (!titik.length) {
      tambahLabelGrafik(group, 'Data numerik tidak tersedia', 0, 0, 0.06, 5, 2.5);
      return;
    }

    const plotKiri = -0.16;
    const plotLebar = 0.62;
    const minimum = titik.reduce(function (nilai, item) { return Math.min(nilai, item.value); }, 0);
    const maksimum = titik.reduce(function (nilai, item) { return Math.max(nilai, item.value); }, 0);
    const rentang = maksimum - minimum || 1;
    const xNol = plotKiri + (0 - minimum) / rentang * plotLebar;
    const jarakBaris = Math.min(0.072, 0.94 / titik.length);
    const yAwal = (titik.length - 1) * jarakBaris / 2;
    const garis = new THREE.Mesh(
      new THREE.BoxGeometry(0.008, titik.length * jarakBaris + 0.025, 0.012),
      new THREE.MeshStandardMaterial({ color: '#e2e8f0', roughness: 0.6 })
    );
    garis.position.set(xNol, 0, 0.005);
    group.add(garis);

    titik.forEach(function (item, index) {
      const y = yAwal - index * jarakBaris;
      const xNilai = plotKiri + (item.value - minimum) / rentang * plotLebar;
      const lebar = Math.max(0.012, Math.abs(xNilai - xNol));
      const batang = new THREE.Mesh(
        new THREE.BoxGeometry(lebar, 0.038, 0.045),
        new THREE.MeshStandardMaterial({
          color: WARNA_GRAFIK[index % WARNA_GRAFIK.length],
          roughness: 0.45,
          metalness: 0.12,
        })
      );
      batang.position.set((xNilai + xNol) / 2, y, 0.025);
      group.add(batang);
      tambahLabelGrafik(group, item.label.slice(0, 13), -0.55, y, 0.07, 2.7, 2.2);
      tambahLabelGrafik(group, formatNilaiGrafik(item.value), 0.62, y, 0.07, 1.8, 2.1);
    });
  }

  function geometriIrisanDonat(mulai, akhir, radiusLuar, radiusDalam) {
    const bentuk = new THREE.Shape();
    const langkah = Math.max(2, Math.ceil((akhir - mulai) / (Math.PI / 30)));
    bentuk.moveTo(radiusLuar * Math.cos(mulai), radiusLuar * Math.sin(mulai));
    for (let i = 1; i <= langkah; i++) {
      const sudut = mulai + (akhir - mulai) * i / langkah;
      bentuk.lineTo(radiusLuar * Math.cos(sudut), radiusLuar * Math.sin(sudut));
    }
    for (let i = langkah; i >= 0; i--) {
      const sudut = mulai + (akhir - mulai) * i / langkah;
      bentuk.lineTo(radiusDalam * Math.cos(sudut), radiusDalam * Math.sin(sudut));
    }
    bentuk.closePath();

    return new THREE.ExtrudeGeometry(bentuk, {
      depth: 0.045,
      bevelEnabled: false,
      curveSegments: 8,
    });
  }

  function gambarGrafikDonat3D(group, titik) {
    tambahLabelGrafik(group, 'GRAFIK DONAT', 0, 0.58, 0.06, 8, 4);
    const positif = titik.filter(function (item) { return item.value > 0; });
    const total = positif.reduce(function (jumlah, item) { return jumlah + item.value; }, 0);
    if (total <= 0) {
      tambahLabelGrafik(group, 'Donat perlu nilai positif', 0, 0, 0.06, 5, 2.5);
      return;
    }

    const pusatX = -0.2;
    const radiusLuar = 0.36;
    const radiusDalam = 0.2;
    let sudut = -Math.PI / 2;
    positif.forEach(function (item, index) {
      const akhir = sudut + item.value / total * Math.PI * 2;
      const irisan = new THREE.Mesh(
        geometriIrisanDonat(sudut, akhir, radiusLuar, radiusDalam),
        new THREE.MeshStandardMaterial({
          color: WARNA_GRAFIK[index % WARNA_GRAFIK.length],
          roughness: 0.42,
          metalness: 0.12,
        })
      );
      irisan.position.set(pusatX, 0, 0.015);
      group.add(irisan);
      sudut = akhir;
    });

    const teksTotal = new Intl.NumberFormat('id-ID', {
      notation: 'compact',
      maximumFractionDigits: 1,
    }).format(total);
    tambahLabelGrafik(group, teksTotal, pusatX, 0.025, 0.08, 2.6, 2.3);
    tambahLabelGrafik(group, 'Total', pusatX, -0.06, 0.08, 1.7, 1.8);

    const jarakBaris = Math.min(0.072, 0.94 / positif.length);
    const yAwal = (positif.length - 1) * jarakBaris / 2;
    positif.forEach(function (item, index) {
      const y = yAwal - index * jarakBaris;
      const swatch = new THREE.Mesh(
        new THREE.BoxGeometry(0.028, 0.028, 0.028),
        new THREE.MeshStandardMaterial({ color: WARNA_GRAFIK[index % WARNA_GRAFIK.length] })
      );
      swatch.position.set(0.24, y, 0.045);
      group.add(swatch);
      tambahLabelGrafik(
        group,
        item.label.slice(0, 8) + ' ' + formatNilaiGrafik(item.value),
        0.49,
        y,
        0.07,
        2.8,
        2.1
      );
    });
  }

  function gambarGrafikAR() {
    if (!state.chartData) { return; }
    bersihkanGrafik3D();
    const group = new THREE.Group();
    state.chartGroup = group;
    $('dataset-chart-3d').object3D.add(group);
    const titik = titikGrafik(state.chartData.chart_points);

    if (state.chartMode === 'donut') { gambarGrafikDonat3D(group, titik); }
    else { gambarGrafikBatang3D(group, titik); }

    $('dataset-chart-3d').setAttribute('visible', true);
    $('peta-3d').object3D.visible = false;
  }

  function pilihJenisGrafik(mode) {
    if (mode !== 'bar' && mode !== 'donut') { return; }
    state.chartMode = mode;
    document.querySelectorAll('[data-chart-mode]').forEach(function (tombol) {
      tombol.setAttribute('aria-pressed', String(tombol.dataset.chartMode === mode));
    });
    gambarGrafikAR();
  }

  function bukaGrafikDataset(id) {
    const permintaan = ++state.chartRequest;
    const scene = document.querySelector('a-scene');
    state.chartOpen = true;
    state.chartMode = 'bar';
    state.chartData = null;
    $('dataset-chart-view').hidden = false;
    $('dataset-panel').hidden = true;
    $('peta-kontrol').hidden = true;
    $('dataset-chart-3d').setAttribute('visible', false);
    $('peta-3d').object3D.visible = false;
    $('dataset-chart-types').hidden = true;
    $('dataset-chart-title').textContent = 'Memuat dataset…';
    $('dataset-chart-meta').textContent = '';
    $('dataset-chart-status').textContent = 'Memuat grafik 3D…';
    $('dataset-chart-status').hidden = false;
    aturUkuranPeta(scene);

    const url = cfg.dataset.replace('__ID__', encodeURIComponent(String(id)));
    ambilJson(url).then(function (hasil) {
      if (state.chartRequest !== permintaan) { return; }
      state.chartData = hasil.data;
      $('dataset-chart-title').textContent = state.chartData.name;
      $('dataset-chart-meta').textContent = [
        state.chartData.category,
        state.chartData.organization,
        state.chartData.year ? 'Data ' + state.chartData.year : null,
        state.chartData.unit,
      ].filter(Boolean).join(' · ');
      document.querySelectorAll('[data-chart-mode]').forEach(function (tombol) {
        tombol.setAttribute('aria-pressed', String(tombol.dataset.chartMode === state.chartMode));
      });
      $('dataset-chart-status').hidden = true;
      $('dataset-chart-status').textContent = '';
      $('dataset-chart-types').hidden = false;
      $('peta-kontrol').hidden = false;
      gambarGrafikAR();
    }).catch(function (error) {
      if (state.chartRequest !== permintaan) { return; }
      console.error('Grafik dataset gagal dimuat:', error);
      $('dataset-chart-status').textContent = 'Grafik dataset gagal dimuat. Periksa koneksi lalu coba kembali.';
      $('dataset-chart-status').hidden = false;
    });
  }

  function kembaliKePeta() {
    state.chartRequest++;
    state.chartOpen = false;
    state.chartData = null;
    bersihkanGrafik3D();
    $('dataset-chart-3d').setAttribute('visible', false);
    $('dataset-chart-view').hidden = true;
    $('peta-3d').object3D.visible = state.scanSelesai;
    $('dataset-panel').hidden = !state.terpilih;
    $('peta-kontrol').hidden = !state.scanSelesai || !!state.terpilih;
    const scene = document.querySelector('a-scene');
    aturUkuranPeta(scene);
    perbarui3D();
  }

  document.addEventListener('DOMContentLoaded', function () {
    const scene = document.querySelector('a-scene');
    const target = $('target-peta');
    const aturPeta = function () { aturUkuranPeta(scene); };

    scene.addEventListener('arReady', function () {
      $('ar-memuat').hidden = true;
      $('scan-prompt').hidden = state.scanSelesai;
    });
    scene.addEventListener('arError', function () {
      tampilkanMasalah('Kamera AR tidak dapat dimulai.', 'Izinkan akses kamera dan buka halaman melalui HTTPS, lalu muat ulang.');
    });
    target.addEventListener('targetFound', function () { kunciPemindaian(scene); });

    const siapkanScene = function () {
      aturPeta();
      pasangKontrolGeser(scene);
    };
    if (scene.hasLoaded) { siapkanScene(); }
    else { scene.addEventListener('loaded', siapkanScene, { once: true }); }
    window.addEventListener('resize', function () {
      aturPeta();
      if (state.scanSelesai) {
        window.requestAnimationFrame(function () {
          aturKlipKamera(scene);
          aturPeta();
        });
      }
    });

    $('dataset-tutup').addEventListener('click', tutupPanel);
    $('dataset-chart-back').addEventListener('click', kembaliKePeta);
    document.querySelectorAll('[data-chart-mode]').forEach(function (tombol) {
      tombol.addEventListener('click', function () { pilihJenisGrafik(tombol.dataset.chartMode); });
    });
    $('dataset-panel-list').addEventListener('click', function (event) {
      const tombol = event.target.closest('[data-dataset-id]');
      if (tombol) { bukaGrafikDataset(tombol.dataset.datasetId); }
    });

    muatPeta();

    window.setTimeout(function () {
      if (!$('ar-memuat').hidden) {
        tampilkanMasalah(
          'Kamera belum siap.',
          'Izinkan akses kamera dari ikon gembok di address bar, lalu muat ulang halaman.'
        );
      }
    }, 20000);
  });
})();

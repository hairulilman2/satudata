/*
 * Prototipe AR Satu Data Sulawesi Tengah (A-Frame 1.5.0 + MindAR 1.2.5).
 * Alur: kamera menemukan gambar penanda, peta 3D berdiri di atasnya, sentuh kabupaten/kota,
 * panel menampilkan dataset publik wilayah itu. Data dari /ar/peta dan /ar/wilayah/{kode} (warehouse).
 */
(function () {
  const cfg = window.AR_CONFIG;
  const THREE = AFRAME.THREE;
  const WARNA = { tinggi: 0xf2a900, sedang: 0x1d9e75, rendah: 0x8a96a8, kosong: 0xcfd6e4 };
  const state = { data: null, indikator: null, tahun: null, terpilih: null, siap: false, wilayah: new Map() };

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
          const material = new THREE.MeshStandardMaterial({ color: WARNA.kosong, roughness: 0.7, metalness: 0.05 });
          el.setAttribute('class', 'klik');
          el.setObject3D('mesh', group);
          el.addEventListener('click', function () { pilihWilayah(item.kunci); });
          induk.appendChild(el);
          state.wilayah.set(item.kunci, { group: group, material: material, polygons: item.polygons, nama: item.nama, info: null, tinggi: null });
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
      region.material.color.setHex(WARNA[info ? info.level : 'kosong']);
      bangunUlang(region, info && info.nilai !== null ? 0.012 + info.tinggi * cfg.tinggiMaks : 0.006);
      region.material.emissive.setHex(kunci === state.terpilih ? 0x444444 : 0x000000);
    });
    const penyinar = document.querySelector('[raycaster]');
    if (penyinar && penyinar.components.raycaster) { penyinar.components.raycaster.refreshObjects(); }
  }

  function isiPilihan(select, daftar, nilaiTerpilih, label) {
    select.innerHTML = daftar.map(function (item) {
      const nilai = item.id !== undefined ? item.id : item;
      const teks = item.nama !== undefined ? item.nama : item;
      return '<option value="' + esc(nilai) + '"' + (String(nilai) === String(nilaiTerpilih) ? ' selected' : '') + '>' + esc(teks) + '</option>';
    }).join('');
    select.disabled = daftar.length === 0;
    select.setAttribute('aria-label', label);
  }

  function muatPeta() {
    const q = new URLSearchParams();
    if (state.indikator) { q.set('indikator', state.indikator); }
    if (state.tahun) { q.set('tahun', state.tahun); }

    return ambilJson(cfg.peta + (q.toString() ? '?' + q : '')).then(function (data) {
      state.data = data;
      state.indikator = data.indikator ? data.indikator.id : null;
      state.tahun = data.tahun;
      isiPilihan($('pilih-indikator'), data.indikator_list.length ? data.indikator_list : [{ id: '', nama: 'Belum ada data publik' }], state.indikator, 'Indikator');
      isiPilihan($('pilih-tahun'), data.tahun_list.length ? data.tahun_list : [''], state.tahun, 'Tahun');
      $('ar-info').textContent = data.indikator
        ? (data.ukuran && data.ukuran !== 'Nilai' ? data.ukuran + ' · ' : '') + 'tinggi tiang = nilai'
        : 'Jalankan php artisan dw:load agar data muncul.';
      perbarui3D();
      if (state.terpilih) { muatWilayah(); }
    }).catch(function () {
      status('Data peta gagal dimuat. Periksa koneksi.', true);
    });
  }

  function pilihWilayah(kunci) {
    state.terpilih = kunci;
    perbarui3D();
    muatWilayah();
  }

  function tutupPanel() {
    state.terpilih = null;
    $('ar-panel').hidden = true;
    perbarui3D();
  }

  function muatWilayah() {
    const region = state.wilayah.get(state.terpilih);
    const info = region && region.info;
    const panel = $('ar-panel');
    const isi = $('ar-panel-isi');
    panel.hidden = false;
    $('ar-panel-judul').textContent = region ? region.nama : '';

    if (!info) {
      isi.innerHTML = '<p class="kosong">Wilayah ini belum dipetakan ke data warehouse.</p>';
      return;
    }

    isi.innerHTML = '<p class="kosong">Memuat dataset…</p>';
    const url = cfg.wilayah.replace('__KODE__', encodeURIComponent(info.kode)) + (state.tahun ? '?tahun=' + encodeURIComponent(state.tahun) : '');
    const untuk = state.terpilih;

    ambilJson(url).then(function (data) {
      if (state.terpilih !== untuk) { return; }
      $('ar-panel-judul').textContent = data.wilayah.nama + (data.tahun ? ' · ' + data.tahun : '');
      if (!data.dataset.length) {
        isi.innerHTML = '<p class="kosong">Belum ada dataset publik untuk wilayah dan tahun ini.</p>';
        return;
      }
      isi.innerHTML = data.dataset.map(kartu).join('');
    }).catch(function () {
      isi.innerHTML = '<p class="kosong">Dataset gagal dimuat.</p>';
    });
  }

  function kartu(d) {
    const tren = d.tren === null ? '' : '<span class="tren ' + esc(d.tren) + '">'
      + (d.tren === 'naik' ? 'Naik' : d.tren === 'turun' ? 'Turun' : 'Tetap')
      + (d.perubahan_persen === null ? '' : ' ' + esc(String(d.perubahan_persen).replace('.', ',')) + '%')
      + ' dari ' + esc(d.tahun_pembanding) + '</span>';
    const bukti = d.terverifikasi
      ? '<span class="bukti ok">Terverifikasi blockchain' + (d.blok !== null ? ' · blok ' + esc(d.blok) : '') + '</span>'
        + (d.url_transaksi ? ' <a href="' + esc(d.url_transaksi) + '" target="_blank" rel="noopener">Lihat transaksi</a>' : '')
      : '<span class="bukti">Belum tercatat di blockchain</span>';

    return '<article class="kartu"><h3>' + esc(d.nama) + '</h3>'
      + '<p class="meta">' + esc([d.kategori, d.opd, d.ukuran].filter(Boolean).join(' · ')) + '</p>'
      + '<p class="nilai">' + esc(d.nilai_teks) + '</p>'
      + (tren ? '<p>' + tren + '</p>' : '')
      + '<p>' + bukti + '</p>'
      + '<a class="buka" href="' + esc(d.url) + '" target="_blank" rel="noopener">Buka dataset</a></article>';
  }

  document.addEventListener('DOMContentLoaded', function () {
    const scene = document.querySelector('a-scene');
    const target = document.querySelector('[mindar-image-target]');

    scene.addEventListener('arReady', function () { $('ar-memuat').hidden = true; status('Arahkan kamera ke gambar peta Sulawesi Tengah.'); });
    scene.addEventListener('arError', function () {
      $('ar-memuat').hidden = true;
      status('Kamera tidak bisa dibuka. Izinkan akses kamera dan buka lewat HTTPS.', true);
    });
    target.addEventListener('targetFound', function () { status('Sentuh salah satu kabupaten/kota.'); });
    target.addEventListener('targetLost', function () { status('Penanda hilang. Arahkan kamera ke gambar peta lagi.'); });

    $('pilih-indikator').addEventListener('change', function (e) { state.indikator = e.target.value || null; state.tahun = null; muatPeta(); });
    $('pilih-tahun').addEventListener('change', function (e) { state.tahun = e.target.value || null; muatPeta(); });
    $('ar-tutup').addEventListener('click', tutupPanel);

    muatPeta();
  });
})();

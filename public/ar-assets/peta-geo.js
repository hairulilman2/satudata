/*
 * Geometri peta untuk AR: memproyeksikan GeoJSON kabupaten/kota ke bidang peta
 * (lebar peta = 1 satuan, titik tengah gambar = 0,0) dan membuat bentuk 3D-nya.
 * Tata letak peta dibaca dari berkas layout JSON.
 */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) {
    module.exports = factory();
  } else {
    root.PetaGeo = factory();
  }
})(typeof self !== 'undefined' ? self : this, function () {
  function kunci(nama) {
    return String(nama || '')
      .trim()
      .toLowerCase()
      .replace(/^(kabupaten|kab\.?|kota)\s*/, '')
      .replace(/[^a-z]/g, '');
  }

  function proyeksi(lon, lat, layout) {
    const skalaX = layout.skalaX || layout.skala;
    const skalaY = layout.skalaY || layout.skala;
    const px = layout.offset.x + (lon - layout.batas.minLon) * skalaX;
    const py = layout.offset.y + (layout.batas.maxLat - lat) * skalaY;
    return [px / layout.lebar - 0.5, layout.tinggi / (2 * layout.lebar) - py / layout.lebar];
  }

  function luas(ring) {
    let jumlah = 0;
    for (let i = 0; i < ring.length; i++) {
      const a = ring[i];
      const b = ring[(i + 1) % ring.length];
      jumlah += a[0] * b[1] - b[0] * a[1];
    }
    return Math.abs(jumlah) / 2;
  }

  function centroid(ring) {
    let luasDua = 0;
    let x = 0;
    let y = 0;

    for (let i = 0; i < ring.length; i++) {
      const a = ring[i];
      const b = ring[(i + 1) % ring.length];
      const silang = a[0] * b[1] - b[0] * a[1];
      luasDua += silang;
      x += (a[0] + b[0]) * silang;
      y += (a[1] + b[1]) * silang;
    }

    if (Math.abs(luasDua) < 1e-10) {
      return ring.reduce(function (titik, p) {
        return [titik[0] + p[0] / ring.length, titik[1] + p[1] / ring.length];
      }, [0, 0]);
    }

    return [x / (3 * luasDua), y / (3 * luasDua)];
  }

  function titikLabel(polygons) {
    if (!polygons.length) {
      return [0, 0];
    }

    const terbesar = polygons.reduce(function (a, b) {
      return luas(a.luar) >= luas(b.luar) ? a : b;
    });

    return centroid(terbesar.luar);
  }

  function sederhanakan(ring, jarakMin) {
    const titik = ring.slice();
    const awal = titik[0];
    const akhir = titik[titik.length - 1];
    if (titik.length > 1 && awal[0] === akhir[0] && awal[1] === akhir[1]) {
      titik.pop();
    }
    const hasil = [];
    titik.forEach(function (p) {
      const terakhir = hasil[hasil.length - 1];
      if (!terakhir || Math.hypot(p[0] - terakhir[0], p[1] - terakhir[1]) >= jarakMin) {
        hasil.push(p);
      }
    });
    return hasil.length >= 3 ? hasil : null;
  }

  function ekstrakPoligon(geojson, layout, opsi) {
    const jarakMin = (opsi && opsi.jarakMin) || 0.0015;
    const luasMin = (opsi && opsi.luasMin) || 2e-6;

    return geojson.features.map(function (fitur) {
      const nama = (fitur.properties && (fitur.properties.shapeName || fitur.properties.NAME_2 || fitur.properties.name)) || '';
      const geom = fitur.geometry;
      const daftar = geom.type === 'MultiPolygon' ? geom.coordinates : [geom.coordinates];
      const polygons = [];

      daftar.forEach(function (poligon) {
        const cincin = poligon
          .map(function (ring) {
            return sederhanakan(ring.map(function (p) { return proyeksi(p[0], p[1], layout); }), jarakMin);
          });
        const luar = cincin[0];
        if (!luar || luas(luar) < luasMin) {
          return;
        }
        polygons.push({
          luar: luar,
          lubang: cincin.slice(1).filter(function (ring) { return ring && luas(ring) >= luasMin; }),
        });
      });

      return { nama: nama, kunci: kunci(nama), polygons: polygons };
    });
  }

  function buatGeometri(THREE, poligon, kedalaman) {
    const bentuk = new THREE.Shape(poligon.luar.map(function (p) { return new THREE.Vector2(p[0], p[1]); }));
    poligon.lubang.forEach(function (ring) {
      bentuk.holes.push(new THREE.Path(ring.map(function (p) { return new THREE.Vector2(p[0], p[1]); })));
    });

    return new THREE.ExtrudeGeometry(bentuk, { depth: kedalaman, bevelEnabled: false, curveSegments: 1 });
  }

  return { kunci: kunci, proyeksi: proyeksi, ekstrakPoligon: ekstrakPoligon, buatGeometri: buatGeometri, titikLabel: titikLabel };
});

"""Membuat gambar penanda AR (peta Sulawesi Tengah) dan penanda.json (tata letak peta pada gambar).

Jalankan dari root proyek:  python3 scripts/ar/buat-penanda.py
Butuh: pip install pillow. Setelah gambar berubah, kompilasi ulang public/ar-assets/targets.mind (lihat docs/ar.md).
"""
import json
import random

from PIL import Image, ImageDraw, ImageFont

GEOJSON = "public/data/sulawesi-tengah-adm2.geojson"
OUT_PNG = "public/ar-assets/penanda-sulteng.png"
OUT_JSON = "public/ar-assets/penanda.json"
W, H = 1200, 900
MAP_BOX = (140, 90, W - 280, H - 190)  # x, y, lebar, tinggi area peta di dalam gambar

g = json.load(open(GEOJSON, encoding="utf-8-sig"))
points = []


def walk(c):
    if isinstance(c[0], (int, float)):
        points.append(c)
    else:
        for x in c:
            walk(x)


for f in g["features"]:
    walk(f["geometry"]["coordinates"])

min_lon = min(p[0] for p in points)
max_lon = max(p[0] for p in points)
min_lat = min(p[1] for p in points)
max_lat = max(p[1] for p in points)

mx, my, mw, mh = MAP_BOX
scale = min(mw / (max_lon - min_lon), mh / (max_lat - min_lat))
ox = mx + (mw - (max_lon - min_lon) * scale) / 2
oy = my + (mh - (max_lat - min_lat) * scale) / 2


def project(p):
    return ox + (p[0] - min_lon) * scale, oy + (max_lat - p[1]) * scale


img = Image.new("RGB", (W, H), (245, 247, 252))
d = ImageDraw.Draw(img)
random.seed(7)

# Tekstur latar: garis dan titik acak memberi kamera banyak fitur yang bisa dilacak.
for i in range(0, W, 40):
    d.line([(i, 0), (i + random.randint(-30, 30), H)], fill=(222, 230, 246), width=2)
for j in range(0, H, 40):
    d.line([(0, j), (W, j + random.randint(-30, 30))], fill=(222, 230, 246), width=2)
for _ in range(900):
    x, y, r = random.randint(0, W), random.randint(0, H), random.randint(2, 6)
    d.ellipse([x - r, y - r, x + r, y + r], fill=random.choice([(28, 92, 240), (10, 36, 114), (240, 176, 34), (20, 160, 140)]))

# Bingkai bermotif.
for k in range(0, W, 24):
    c = (10, 36, 114) if (k // 24) % 2 == 0 else (240, 176, 34)
    d.rectangle([k, 0, k + 24, 28], fill=c)
    d.rectangle([k, H - 28, k + 24, H], fill=c)
for k in range(0, H, 24):
    c = (10, 36, 114) if (k // 24) % 2 == 0 else (240, 176, 34)
    d.rectangle([0, k, 28, k + 24], fill=c)
    d.rectangle([W - 28, k, W, k + 24], fill=c)

colors = [(91, 139, 255), (255, 196, 77), (77, 200, 170), (255, 130, 110), (160, 130, 240), (120, 190, 90), (240, 150, 60),
          (70, 170, 220), (230, 110, 160), (100, 120, 200), (200, 170, 60), (60, 190, 130), (250, 100, 100)]
for i, f in enumerate(g["features"]):
    polys = f["geometry"]["coordinates"] if f["geometry"]["type"] == "MultiPolygon" else [f["geometry"]["coordinates"]]
    for poly in polys:
        ring = [project(p) for p in poly[0]]
        d.polygon(ring, fill=colors[i % 13], outline=(10, 36, 114))
        d.line(ring + [ring[0]], fill=(10, 36, 114), width=3)

d.text((W // 2, 50), "SATU DATA SULAWESI TENGAH", fill=(10, 36, 114), font=ImageFont.load_default(size=40), anchor="mm")
d.text((W // 2, H - 55), "Arahkan kamera HP ke gambar ini", fill=(10, 36, 114), font=ImageFont.load_default(size=26), anchor="mm")
img.save(OUT_PNG, optimize=True)

json.dump({
    "lebar": W,
    "tinggi": H,
    "skala": scale,
    "offset": {"x": ox, "y": oy},
    "batas": {"minLon": min_lon, "maxLon": max_lon, "minLat": min_lat, "maxLat": max_lat},
}, open(OUT_JSON, "w"), indent=2)
print("ok:", OUT_PNG, OUT_JSON)

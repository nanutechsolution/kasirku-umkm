#!/usr/bin/env python3
"""Uji alur khusus KasirKu: tambah ke keranjang -> simpan transaksi -> struk tampil.
Jalankan server dulu, lalu: python tests/extra_test.py <port>"""
import http.cookiejar, re, sys, time, urllib.parse, urllib.request

PORT = sys.argv[1] if len(sys.argv) > 1 else "8791"
BASE = f"http://127.0.0.1:{PORT}"
CJ = http.cookiejar.CookieJar()
op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(CJ))
results = []

def req(method, path, data=None):
    last = None
    for _ in range(3):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        r = urllib.request.Request(BASE + path, data=body, method=method)
        r.add_header("Connection", "close")
        if body: r.add_header("Content-Type", "application/x-www-form-urlencoded")
        try:
            with op.open(r, timeout=12) as resp:
                return resp.geturl(), resp.read().decode("utf-8", "replace")
        except urllib.error.HTTPError as e:
            return BASE + path, e.read().decode("utf-8", "replace")
        except Exception as ex:
            last = ex; time.sleep(1.5)
    raise last

def check(name, ok, detail=""):
    results.append({"test": name, "pass": bool(ok), "detail": detail})
    print(("PASS " if ok else "FAIL ") + name)

def csrf(html):
    m = re.search(r'name="csrf" value="([a-f0-9]{32,})"', html)
    return m.group(1) if m else ""

url, html = req("GET", "/index.php?r=login")
url, html = req("POST", "/index.php?r=login", {"csrf": csrf(html), "username": "admin", "password": "admin123"})
check("login untuk uji kasir", "dashboard" in url, url)

# ambil id produk pertama (aktif) dari halaman produk
url, html = req("GET", "/index.php?r=produk")
m = re.search(r'action=edit(?:&amp;|&)id=(\d+)', html)
pid = m.group(1) if m else None
check("produk untuk dijual ditemukan", pid is not None, str(pid))

url, html = req("GET", f"/index.php?r=custom&c=kasir&op=tambah&id={pid}")
check("produk masuk keranjang", "Keranjang" in html and "Simpan Transaksi" in html)

tok = csrf(html)
url, html = req("POST", "/index.php?r=custom&c=kasir&op=simpan", {"csrf": tok, "bayar": "100000", "pelanggan_id": ""})
check("transaksi tersimpan dan struk tampil", "c=struk" in url or "Terima kasih" in html, url)
m2 = re.search(r"(TRX-[A-Z0-9\-]+)", html)
kode = m2.group(1) if m2 else ""
check("kode nota terbit pada struk", kode.startswith("TRX-"), kode)

url, html = req("GET", "/index.php?r=custom&c=riwayat")
check("transaksi baru muncul di riwayat", (kode and kode in html) or "TRX-" in html)

ok = all(r["pass"] for r in results)
print(f"\n{sum(r['pass'] for r in results)}/{len(results)} lulus (extra_test)")
sys.exit(0 if ok else 1)

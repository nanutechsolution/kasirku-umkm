<?php
// Modul kasir: POS (keranjang sesi), riwayat, struk, laporan omzet.
function kasir_cart() { return $_SESSION['cart'] ?? []; }
function kasir_produk_aktif() { return q_all("SELECT * FROM produk WHERE status = 'Aktif' AND stok > 0 ORDER BY nama"); }
function kasir_page() {
    $op = $_GET['op'] ?? '';
    $cart = kasir_cart();
    if ($op === 'tambah' && isset($_GET['id'])) { $id = (int)$_GET['id']; $cart[$id] = ($cart[$id] ?? 0) + 1; $_SESSION['cart'] = $cart; redirect('?r=custom&c=kasir'); }
    if ($op === 'kurang' && isset($_GET['id'])) { $id = (int)$_GET['id']; if (isset($cart[$id])) { $cart[$id]--; if ($cart[$id] <= 0) unset($cart[$id]); } $_SESSION['cart'] = $cart; redirect('?r=custom&c=kasir'); }
    if ($op === 'hapus' && isset($_GET['id'])) { unset($cart[(int)$_GET['id']]); $_SESSION['cart'] = $cart; redirect('?r=custom&c=kasir'); }
    if ($op === 'reset') { unset($_SESSION['cart']); redirect('?r=custom&c=kasir'); }
    $produks = kasir_produk_aktif();
    $items = []; $total = 0;
    foreach ($cart as $pid => $qty) {
        $p = q_one('SELECT * FROM produk WHERE id = ?', [(int)$pid]);
        if (!$p) continue;
        $sub = (int)$p['harga_jual'] * (int)$qty;
        $items[] = ['p' => $p, 'qty' => (int)$qty, 'sub' => $sub];
        $total += $sub;
    }
    $pelanggan = q_all('SELECT * FROM pelanggan ORDER BY nama');
    layout_header('Kasir', 'custom:kasir');
    page_head('Kasir / POS', 'Klik produk untuk menambahkan ke keranjang, lalu simpan transaksi.', '<a class="btn btn-hantu" href="?r=custom&c=riwayat">Riwayat</a>');
    echo '<div class="grid-2" style="grid-template-columns:1.4fr 1fr;align-items:start">';
    echo '<div class="kartu"><h3>Produk</h3><div class="kasir-grid">';
    foreach ($produks as $p) {
        echo '<a class="produk-kartu" style="text-decoration:none;color:inherit" href="?r=custom&c=kasir&op=tambah&id=' . (int)$p['id'] . '"><span class="nama">' . e($p['nama']) . '</span><span class="harga">' . rp($p['harga_jual']) . '</span><br><span class="stok">Stok ' . num($p['stok']) . ' ' . e($p['satuan']) . '</span></a>';
    }
    if (!$produks) echo '<p class="muted">Belum ada produk aktif. Tambahkan produk terlebih dulu.</p>';
    echo '</div></div>';
    echo '<div class="kartu"><h3>Keranjang</h3>';
    if (!$items) echo '<p class="muted">Keranjang kosong. Klik produk di sebelah kiri untuk menambahkan.</p>';
    else {
        echo '<table class="tabel"><tbody>';
        foreach ($items as $it) {
            $p = $it['p'];
            echo '<tr><td><b>' . e($p['nama']) . '</b><br><span class="muted">' . rp($p['harga_jual']) . '</span></td><td><a class="btn btn-kecil" href="?r=custom&c=kasir&op=kurang&id=' . (int)$p['id'] . '">−</a> <b>' . $it['qty'] . '</b> <a class="btn btn-kecil" href="?r=custom&c=kasir&op=tambah&id=' . (int)$p['id'] . '">+</a></td><td>' . rp($it['sub']) . '</td><td><a class="btn btn-kecil btn-bahaya" href="?r=custom&c=kasir&op=hapus&id=' . (int)$p['id'] . '">×</a></td></tr>';
        }
        echo '</tbody></table><p style="text-align:right;font-size:18px">Total <b>' . rp($total) . '</b></p>';
        echo '<form method="post" action="?r=custom&c=kasir&op=simpan">' . csrf_field();
        echo '<label class="field"><span>Pelanggan (opsional)</span><select name="pelanggan_id"><option value="">— Umum —</option>';
        foreach ($pelanggan as $pl) echo '<option value="' . (int)$pl['id'] . '">' . e($pl['nama']) . '</option>';
        echo '</select></label>';
        echo '<label class="field"><span>Uang bayar (Rp)</span><input type="number" min="0" step="1" name="bayar" required value="' . (int)$total . '"></label>';
        echo '<div class="form-aksi"><button class="btn btn-utama">Simpan Transaksi</button><a class="btn btn-hantu" href="?r=custom&c=kasir&op=reset">Kosongkan</a></div></form>';
    }
    echo '</div></div>';
    layout_footer();
}
function kasir_simpan() {
    verify_csrf();
    $cart = kasir_cart();
    if (!$cart) { flash_set('error', 'Keranjang kosong.'); redirect('?r=custom&c=kasir'); }
    $bayar = (int)($_POST['bayar'] ?? 0);
    $pelId = (int)($_POST['pelanggan_id'] ?? 0) ?: null;
    $p = db(); $p->beginTransaction();
    try {
        $total = 0; $items = [];
        foreach ($cart as $pid => $qty) {
            $prod = q_one('SELECT * FROM produk WHERE id = ?', [(int)$pid]);
            if (!$prod) throw new Exception('Produk tidak ditemukan.');
            if ((int)$prod['stok'] < (int)$qty) throw new Exception('Stok ' . $prod['nama'] . ' tidak mencukupi.');
            $sub = (int)$prod['harga_jual'] * (int)$qty;
            $items[] = ['p' => $prod, 'qty' => (int)$qty, 'sub' => $sub];
            $total += $sub;
        }
        if ($bayar < $total) throw new Exception('Uang bayar kurang dari total belanja.');
        $seq = (int)($p->query("SELECT COUNT(*) FROM transaksi WHERE date(created_at) = date('now','localtime')")->fetchColumn()) + 1;
        $kode = 'TRX-' . date('Ymd') . '-' . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
        $p->prepare('INSERT INTO transaksi (kode, pelanggan_id, subtotal, bayar, kembalian, metode, kasir_nama) VALUES (?,?,?,?,?,?,?)')
          ->execute([$kode, $pelId, $total, $bayar, $bayar - $total, 'Tunai', $_SESSION['name'] ?? '-']);
        $tid = (int)$p->lastInsertId();
        $d = $p->prepare('INSERT INTO detail_transaksi (transaksi_id, produk_id, nama_produk, harga, qty, subtotal) VALUES (?,?,?,?,?,?)');
        $u = $p->prepare('UPDATE produk SET stok = stok - ? WHERE id = ?');
        foreach ($items as $it) {
            $d->execute([$tid, (int)$it['p']['id'], $it['p']['nama'], (int)$it['p']['harga_jual'], $it['qty'], $it['sub']]);
            $u->execute([$it['qty'], (int)$it['p']['id']]);
        }
        $p->commit();
        unset($_SESSION['cart']);
        flash_set('ok', 'Transaksi ' . $kode . ' tersimpan. Kembalian: ' . rp($bayar - $total) . '.');
        redirect('?r=custom&c=struk&id=' . $tid);
    } catch (Exception $ex) {
        $p->rollBack();
        flash_set('error', $ex->getMessage());
        redirect('?r=custom&c=kasir');
    }
}
function kasir_riwayat() {
    $rows = q_all('SELECT t.*, pl.nama AS pelanggan FROM transaksi t LEFT JOIN pelanggan pl ON pl.id = t.pelanggan_id ORDER BY t.id DESC LIMIT 100');
    layout_header('Riwayat Transaksi', 'custom:riwayat');
    page_head('Riwayat Transaksi', count($rows) . ' transaksi terakhir.', '<a class="btn btn-utama" href="?r=custom&c=kasir">+ Transaksi baru</a>');
    if (!$rows) echo '<div class="kosong"><h3>Belum ada transaksi</h3><p>Mulai penjualan pertama dari halaman kasir.</p></div>';
    else {
        echo '<div class="tabel-wrap"><table class="tabel"><thead><tr><th>Nota</th><th>Pelanggan</th><th>Item</th><th>Total</th><th>Bayar</th><th>Kembali</th><th>Kasir</th><th>Waktu</th><th>Aksi</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $n = q_one('SELECT COALESCE(SUM(qty),0) n FROM detail_transaksi WHERE transaksi_id = ?', [$r['id']])['n'];
            echo '<tr><td>' . e($r['kode']) . '</td><td>' . e($r['pelanggan'] ?? 'Umum') . '</td><td>' . num($n) . '</td><td>' . rp($r['subtotal']) . '</td><td>' . rp($r['bayar']) . '</td><td>' . rp($r['kembalian']) . '</td><td>' . e($r['kasir_nama']) . '</td><td>' . tgl_singkat($r['created_at']) . ' ' . substr((string)$r['created_at'], 11, 5) . '</td><td><a class="btn btn-kecil" href="?r=custom&c=struk&id=' . (int)$r['id'] . '">Struk</a></td></tr>';
        }
        echo '</tbody></table></div>';
    }
    layout_footer();
}
function kasir_struk() {
    $id = (int)($_GET['id'] ?? 0);
    $t = q_one('SELECT t.*, pl.nama AS pelanggan FROM transaksi t LEFT JOIN pelanggan pl ON pl.id = t.pelanggan_id WHERE t.id = ?', [$id]);
    if (!$t) { flash_set('error', 'Transaksi tidak ditemukan.'); redirect('?r=custom&c=riwayat'); }
    $cfg = $GLOBALS['APP_CFG'];
    $items = q_all('SELECT * FROM detail_transaksi WHERE transaksi_id = ?', [$id]);
    layout_header('Struk ' . $t['kode'], 'custom:riwayat');
    echo '<div class="struk"><h2 style="text-align:center;margin:0">' . e($cfg['app']['name']) . '</h2><p style="text-align:center" class="muted">' . e($cfg['app']['tagline']) . '</p><hr>';
    echo '<p>Nota: <b>' . e($t['kode']) . '</b><br>Tanggal: ' . tgl($t['created_at']) . ' ' . substr((string)$t['created_at'], 11, 5) . '<br>Pelanggan: ' . e($t['pelanggan'] ?? 'Umum') . '<br>Kasir: ' . e($t['kasir_nama']) . '</p><hr>';
    echo '<table class="tabel"><tbody>';
    foreach ($items as $it) echo '<tr><td>' . e($it['nama_produk']) . '<br><span class="muted">' . num($it['qty']) . ' × ' . rp($it['harga']) . '</span></td><td style="text-align:right">' . rp($it['subtotal']) . '</td></tr>';
    echo '</tbody></table><hr><p>Total: <b>' . rp($t['subtotal']) . '</b><br>Bayar: ' . rp($t['bayar']) . '<br>Kembali: ' . rp($t['kembalian']) . '</p><p style="text-align:center" class="muted">Terima kasih telah berbelanja.</p></div>';
    echo '<p style="text-align:center"><button class="btn btn-utama" onclick="window.print()">Cetak Struk</button> <a class="btn" href="?r=custom&c=kasir">Transaksi Baru</a> <a class="btn btn-hantu" href="?r=custom&c=riwayat">Riwayat</a></p>';
    layout_footer();
}
function custom_laporan() {
    layout_header('Laporan Penjualan', 'laporan');
    page_head('Laporan Penjualan', 'Omzet 7 hari terakhir dan produk terlaris. Cetak dengan Ctrl+P.', '<button class="btn btn-hantu" onclick="window.print()">Cetak</button>');
    echo '<div class="kartu"><h3>Omzet 7 hari terakhir</h3><table class="tabel"><thead><tr><th>Tanggal</th><th>Transaksi</th><th>Omzet</th></tr></thead><tbody>';
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-{$i} days"));
        $r = q_one('SELECT COUNT(*) n, COALESCE(SUM(subtotal),0) s FROM transaksi WHERE date(created_at) = ?', [$d]);
        echo '<tr><td>' . tgl($d) . '</td><td>' . num($r['n']) . '</td><td>' . rp($r['s']) . '</td></tr>';
    }
    echo '</tbody></table></div>';
    echo '<div class="kartu"><h3>Produk terlaris</h3><table class="tabel"><thead><tr><th>Produk</th><th>Terjual</th><th>Omzet produk</th></tr></thead><tbody>';
    $rows = q_all('SELECT nama_produk, SUM(qty) qty, SUM(subtotal) s FROM detail_transaksi GROUP BY produk_id, nama_produk ORDER BY qty DESC LIMIT 10');
    if (!$rows) echo '<tr><td colspan="3" class="muted">Belum ada penjualan.</td></tr>';
    foreach ($rows as $r) echo '<tr><td>' . e($r['nama_produk']) . '</td><td>' . num($r['qty']) . '</td><td>' . rp($r['s']) . '</td></tr>';
    echo '</tbody></table></div>';
    layout_footer();
}
function custom_dispatch($c) {
    if ($c === 'kasir') {
        if (($_GET['op'] ?? '') === 'simpan') kasir_simpan(); else kasir_page();
    } elseif ($c === 'riwayat') kasir_riwayat();
    elseif ($c === 'struk') kasir_struk();
    else { flash_set('error', 'Modul tidak ditemukan.'); redirect('?r=dashboard'); }
}

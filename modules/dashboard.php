<?php
function dashboard_render() {
    $cfg = $GLOBALS['APP_CFG'];
    $today = date('Y-m-d');
    $omzet = (int)(q_one("SELECT COALESCE(SUM(subtotal),0) s FROM transaksi WHERE date(created_at) = ?", [$today])['s'] ?? 0);
    $trx = q_count('transaksi', 'date(created_at) = ?', [$today]);
    $aktif = q_count('produk', "status = 'Aktif'");
    $menipis = q_count('produk', 'stok <= 5 AND status = ?', ['Aktif']);
    layout_header('Dashboard', 'dashboard');
    page_head('Dashboard KasirKu', 'Ringkasan penjualan toko hari ini.', '<a class="btn btn-utama" href="?r=custom&c=kasir">Buka Kasir</a> <a class="btn btn-hantu" href="?r=laporan">Laporan</a>');
    echo '<div class="stat-grid">';
    echo stat_card('Omzet hari ini', rp($omzet), tgl($today));
    echo stat_card('Transaksi hari ini', num($trx), 'nota tercatat');
    echo stat_card('Produk aktif', num($aktif), 'siap dijual');
    echo stat_card('Stok menipis', num($menipis), 'stok ≤ 5, segera belanja ulang');
    echo '</div><div class="grid-2">';
    echo '<div class="kartu"><h3>Transaksi terbaru</h3>';
    $rows = q_all('SELECT * FROM transaksi ORDER BY id DESC LIMIT 8');
    if (!$rows) echo '<p class="muted">Belum ada transaksi. Buka menu Kasir untuk menjual.</p>';
    else {
        echo '<table class="tabel"><thead><tr><th>Nota</th><th>Total</th><th>Bayar</th><th>Waktu</th></tr></thead><tbody>';
        foreach ($rows as $r) echo '<tr><td><a href="?r=custom&c=struk&id=' . (int)$r['id'] . '">' . e($r['kode']) . '</a></td><td>' . rp($r['subtotal']) . '</td><td>' . rp($r['bayar']) . '</td><td>' . tgl_singkat($r['created_at']) . ' ' . substr((string)$r['created_at'], 11, 5) . '</td></tr>';
        echo '</tbody></table>';
    }
    echo '</div>';
    echo '<div class="kartu"><h3>Stok menipis</h3>';
    $rows = q_all("SELECT * FROM produk WHERE stok <= 5 AND status = 'Aktif' ORDER BY stok ASC LIMIT 8");
    if (!$rows) echo '<p class="muted">Semua stok aman.</p>';
    else {
        echo '<table class="tabel"><thead><tr><th>Produk</th><th>Stok</th><th>Harga jual</th></tr></thead><tbody>';
        foreach ($rows as $r) echo '<tr><td>' . e($r['nama']) . '</td><td><span class="badge badge-warn">' . num($r['stok']) . ' ' . e($r['satuan']) . '</span></td><td>' . rp($r['harga_jual']) . '</td></tr>';
        echo '</tbody></table>';
    }
    echo '</div></div>';
    layout_footer();
}

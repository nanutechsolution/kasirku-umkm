<?php
// Koneksi PDO SQLite + pembuatan skema & seed awal (otomatis bila DB kosong).
function db() {
    static $pdo = null;
    if ($pdo) return $pdo;
    $path = dirname(__DIR__) . '/database/app.sqlite';
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0777, true);
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $schema = ['CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL, name TEXT NOT NULL, role TEXT NOT NULL, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS login_attempts (username TEXT PRIMARY KEY, attempts INTEGER NOT NULL DEFAULT 0, locked_until TEXT)', 'CREATE TABLE IF NOT EXISTS kategori (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, keterangan TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS produk (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, kategori_id INTEGER REFERENCES kategori(id), harga_beli INTEGER, harga_jual INTEGER, stok REAL, satuan TEXT, status TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS pelanggan (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, telepon TEXT, alamat TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS transaksi (id INTEGER PRIMARY KEY AUTOINCREMENT, kode TEXT UNIQUE NOT NULL, pelanggan_id INTEGER REFERENCES pelanggan(id), subtotal INTEGER NOT NULL, bayar INTEGER NOT NULL, kembalian INTEGER NOT NULL, metode TEXT DEFAULT \'Tunai\', kasir_nama TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS detail_transaksi (id INTEGER PRIMARY KEY AUTOINCREMENT, transaksi_id INTEGER NOT NULL REFERENCES transaksi(id), produk_id INTEGER REFERENCES produk(id), nama_produk TEXT NOT NULL, harga INTEGER NOT NULL, qty INTEGER NOT NULL, subtotal INTEGER NOT NULL, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))'];
    foreach ($schema as $sql) $pdo->exec($sql);
    $ada = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($ada === 0) {
        $users = [['username' => 'admin', 'password' => 'admin123', 'name' => 'Pemilik Toko', 'role' => 'admin'], ['username' => 'staff', 'password' => 'staff123', 'name' => 'Sari Kasir', 'role' => 'kasir']];
        $st = $pdo->prepare('INSERT INTO users (username, password_hash, name, role) VALUES (?, ?, ?, ?)');
        foreach ($users as $u) $st->execute([$u['username'], password_hash($u['password'], PASSWORD_DEFAULT), $u['name'], $u['role']]);
        $seed = ['kategori' => [['nama' => 'Makanan', 'keterangan' => 'Makanan siap santap dan lauk'], ['nama' => 'Minuman', 'keterangan' => 'Minuman botol, kemasan, dan seduh'], ['nama' => 'Snack & Roti', 'keterangan' => 'Camilan dan roti'], ['nama' => 'Kebutuhan Harian', 'keterangan' => 'Sembako dan keperluan rumah']], 'produk' => [['nama' => 'Nasi Bungkus Ayam', 'kategori_id' => 1, 'harga_beli' => 8000, 'harga_jual' => 15000, 'stok' => 24, 'satuan' => 'Bungkus', 'status' => 'Aktif'], ['nama' => 'Es Teh Manis Botol', 'kategori_id' => 2, 'harga_beli' => 3000, 'harga_jual' => 5000, 'stok' => 48, 'satuan' => 'Botol', 'status' => 'Aktif'], ['nama' => 'Kopi Hitam Sachet', 'kategori_id' => 2, 'harga_beli' => 1500, 'harga_jual' => 3000, 'stok' => 120, 'satuan' => 'Sachet', 'status' => 'Aktif'], ['nama' => 'Roti Manis Cokelat', 'kategori_id' => 3, 'harga_beli' => 4000, 'harga_jual' => 7000, 'stok' => 4, 'satuan' => 'Pcs', 'status' => 'Aktif'], ['nama' => 'Keripik Singkong Balado', 'kategori_id' => 3, 'harga_beli' => 6000, 'harga_jual' => 10000, 'stok' => 30, 'satuan' => 'Bungkus', 'status' => 'Aktif'], ['nama' => 'Beras Premium 5kg', 'kategori_id' => 4, 'harga_beli' => 62000, 'harga_jual' => 75000, 'stok' => 15, 'satuan' => 'Karung', 'status' => 'Aktif'], ['nama' => 'Minyak Goreng 1L', 'kategori_id' => 4, 'harga_beli' => 16000, 'harga_jual' => 19500, 'stok' => 2, 'satuan' => 'Pouch', 'status' => 'Aktif'], ['nama' => 'Air Mineral 600ml', 'kategori_id' => 2, 'harga_beli' => 2500, 'harga_jual' => 4000, 'stok' => 60, 'satuan' => 'Botol', 'status' => 'Aktif']], 'pelanggan' => [['nama' => 'Bu Ratna', 'telepon' => '081234567890', 'alamat' => 'Jl. Melati No. 8'], ['nama' => 'Pak Budi Santoso', 'telepon' => '081298765432', 'alamat' => 'Jl. Kenanga No. 21'], ['nama' => 'Kantin Sekolah Ceria', 'telepon' => '081377788899', 'alamat' => 'Jl. Pendidikan No. 3']], 'transaksi' => [['kode' => 'TRX-DEMO-0001', 'pelanggan_id' => 1, 'subtotal' => 35000, 'bayar' => 50000, 'kembalian' => 15000, 'metode' => 'Tunai', 'kasir_nama' => 'Sari Kasir', 'created_at' => '2026-12-13 10:24:00'], ['kode' => 'TRX-DEMO-0002', 'pelanggan_id' => null, 'subtotal' => 27000, 'bayar' => 30000, 'kembalian' => 3000, 'metode' => 'Tunai', 'kasir_nama' => 'Sari Kasir', 'created_at' => '2026-12-13 11:02:00']], 'detail_transaksi' => [['transaksi_id' => 1, 'produk_id' => 1, 'nama_produk' => 'Nasi Bungkus Ayam', 'harga' => 15000, 'qty' => 2, 'subtotal' => 30000], ['transaksi_id' => 1, 'produk_id' => 2, 'nama_produk' => 'Es Teh Manis Botol', 'harga' => 5000, 'qty' => 1, 'subtotal' => 5000], ['transaksi_id' => 2, 'produk_id' => 5, 'nama_produk' => 'Keripik Singkong Balado', 'harga' => 10000, 'qty' => 2, 'subtotal' => 20000], ['transaksi_id' => 2, 'produk_id' => 3, 'nama_produk' => 'Kopi Hitam Sachet', 'harga' => 3000, 'qty' => 2, 'subtotal' => 6000], ['transaksi_id' => 2, 'produk_id' => 3, 'nama_produk' => 'Kopi Hitam Sachet', 'harga' => 3000, 'qty' => 1, 'subtotal' => 3000]]];
        foreach ($seed as $tbl => $rows) {
            foreach ($rows as $row) {
                $cols = array_keys($row);
                $sql = 'INSERT INTO ' . $tbl . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
                $pdo->prepare($sql)->execute(array_values($row));
            }
        }
    }
    return $pdo;
}
function q_count($table, $where = '', $params = []) {
    $sql = 'SELECT COUNT(*) FROM ' . $table . ($where ? ' WHERE ' . $where : '');
    $st = db()->prepare($sql); $st->execute($params); return (int)$st->fetchColumn();
}
function q_all($sql, $params = []) { $st = db()->prepare($sql); $st->execute($params); return $st->fetchAll(); }
function q_one($sql, $params = []) { $r = q_all($sql, $params); return $r[0] ?? null; }

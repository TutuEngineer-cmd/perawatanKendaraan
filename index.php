<?php

declare(strict_types=1);

require_once __DIR__ . '/src/Models/Motor.php';
require_once __DIR__ . '/src/Models/Mobil.php';
require_once __DIR__ . '/src/Storage/StorageManager.php';

$storage = new StorageManager();
$pesan = '';

// Isi data contoh awal HANYA jika file JSON masih kosong
if (empty($storage->ambilSemuaData())) {
    $motorAwal = new Motor('Honda', 'Vario 160', 2024, 'Matic');
    $motorAwal->inisialisasiKomponenDefault('2026-10-15');
    $storage->simpanData($motorAwal);

    $mobilAwal = new Mobil('Toyota', 'Avanza', 2023, '1500cc');
    $mobilAwal->inisialisasiKomponenDefault('2026-09-01');
    $storage->simpanData($mobilAwal);
}

// Proses aksi dari form (Tambah Kendaraan, Catat Ganti Komponen, Hapus Kendaraan)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah_kendaraan') {
        $jenis = $_POST['jenis'] ?? 'Motor';
        $merk = trim((string) ($_POST['merk'] ?? ''));
        $tipe = trim((string) ($_POST['tipe'] ?? ''));
        $tahun = (int) ($_POST['tahun'] ?? date('Y'));
        $detailKhusus = trim((string) ($_POST['detail_khusus'] ?? ''));
        $tanggalAwal = (string) ($_POST['tanggal_awal'] ?? date('Y-m-d'));

        if ($merk !== '' && $tipe !== '') {
            if ($jenis === 'Mobil') {
                $kendaraan = new Mobil(
                    $merk,
                    $tipe,
                    $tahun,
                    $detailKhusus !== '' ? $detailKhusus : '1500cc'
                );
            } else {
                $kendaraan = new Motor(
                    $merk,
                    $tipe,
                    $tahun,
                    $detailKhusus !== '' ? $detailKhusus : 'Matic'
                );
            }

            $kendaraan->inisialisasiKomponenDefault($tanggalAwal);
            $storage->simpanData($kendaraan);
            $pesan = 'Kendaraan baru berhasil ditambahkan.';
        }
    } elseif ($aksi === 'catat_ganti') {
        $idKendaraan = (string) ($_POST['id_kendaraan'] ?? '');
        $idxKomponen = (int) ($_POST['idx_komponen'] ?? -1);
        $tanggalBaru = (string) ($_POST['tanggal_baru'] ?? date('Y-m-d'));

        if ($storage->perbaruiTanggalKomponen($idKendaraan, $idxKomponen, $tanggalBaru)) {
            $pesan = 'Tanggal penggantian komponen berhasil diperbarui ke ' . $tanggalBaru . '.';
        }
    } elseif ($aksi === 'hapus_kendaraan') {
        $idHapus = (string) ($_POST['id_kendaraan'] ?? '');
        $storage->hapusData($idHapus);
        $pesan = 'Data kendaraan berhasil dihapus.';
    }

    header('Location: ' . $_SERVER['PHP_SELF'] . ($pesan !== '' ? '?msg=' . urlencode($pesan) : ''));
    exit;
}

if (isset($_GET['msg'])) {
    $pesan = (string) $_GET['msg'];
}

$dataTersimpan = $storage->ambilSemuaData();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Pengingat Perawatan Kendaraan</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; background: #f5f7fa; color: #222; }
        .card { background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 16px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 8px 10px; text-align: left; }
        th { background: #eef1f6; }
        input, select, button { padding: 6px 10px; margin: 4px 2px; }
        .notif { background: #e6f4ea; border: 1px solid #34a853; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; }
    </style>
</head>
<body>
    <h2>Sistem Pengingat Perawatan Kendaraan</h2>

    <?php if ($pesan !== ''): ?>
        <div class="notif"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <div class="card">
        <h3>Tambah Kendaraan Baru</h3>
        <form method="POST">
            <input type="hidden" name="aksi" value="tambah_kendaraan">
            <label>Jenis:
                <select name="jenis">
                    <option value="Motor">Motor</option>
                    <option value="Mobil">Mobil</option>
                </select>
            </label>
            <label>Merk: <input type="text" name="merk" placeholder="Contoh: Yamaha" required></label>
            <label>Tipe: <input type="text" name="tipe" placeholder="Contoh: NMAX" required></label>
            <label>Tahun: <input type="number" name="tahun" value="2024" min="1990" max="2030" required></label>
            <label>Transmisi / CC: <input type="text" name="detail_khusus" placeholder="Matic / 1500cc"></label>
            <label>Servis Terakhir: <input type="date" name="tanggal_awal" value="<?= date('Y-m-d') ?>" required></label>
            <button type="submit">Simpan Kendaraan</button>
        </form>
    </div>

    <?php foreach ($dataTersimpan as $item): ?>
        <div class="card">
            <h3><?= htmlspecialchars("{$item['jenis']}: {$item['merk']} {$item['tipe']} ({$item['tahun']})") ?></h3>
            <p><strong>Total Estimasi Biaya Siklus Penuh:</strong> Rp <?= number_format((int) $item['totalEstimasiBiaya'], 0, ',', '.') ?></p>

            <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus kendaraan ini?');">
                <input type="hidden" name="aksi" value="hapus_kendaraan">
                <input type="hidden" name="id_kendaraan" value="<?= htmlspecialchars((string) $item['id']) ?>">
                <button type="submit">Hapus Kendaraan</button>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>Komponen</th>
                        <th>Interval</th>
                        <th>Ganti Terakhir</th>
                        <th>Tenggat Berikutnya</th>
                        <th>Status</th>
                        <th>Est. Biaya</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($item['daftarKomponen'] as $idx => $komp): ?>
                        <?php
                            $objKomp = new KomponenPerawatan(
                                (string) $komp['namaKomponen'],
                                (int) $komp['intervalBulan'],
                                (string) $komp['tanggalGantiTerakhir'],
                                (int) $komp['estimasiBiaya']
                            );
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($objKomp->getNamaKomponen()) ?></strong></td>
                            <td><?= $objKomp->getIntervalBulan() ?> bln</td>
                            <td><?= htmlspecialchars($objKomp->getTanggalGantiTerakhir()) ?></td>
                            <td><?= htmlspecialchars($objKomp->hitungTenggatBerikutnya()) ?></td>
                            <td><em><?= htmlspecialchars($objKomp->cekStatusKelayakan()) ?></em></td>
                            <td>Rp <?= number_format($objKomp->getEstimasiBiaya(), 0, ',', '.') ?></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="aksi" value="catat_ganti">
                                    <input type="hidden" name="id_kendaraan" value="<?= htmlspecialchars((string) $item['id']) ?>">
                                    <input type="hidden" name="idx_komponen" value="<?= $idx ?>">
                                    <input type="date" name="tanggal_baru" value="<?= date('Y-m-d') ?>">
                                    <button type="submit">Catat Ganti</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
</body>
</html>
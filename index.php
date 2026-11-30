<?php

declare(strict_types=1);

require_once __DIR__ . '/src/Models/Motor.php';
require_once __DIR__ . '/src/Models/Mobil.php';
require_once __DIR__ . '/src/Models/ValidasiPerawatanException.php';
require_once __DIR__ . '/src/Storage/StorageManager.php';

$storage = new StorageManager();
$pesan = '';
$tipePesan = 'sukses';
$filterStatus = $_GET['filter'] ?? 'semua';

if (empty($storage->ambilSemuaData())) {
    $motorAwal = new Motor('Honda', 'Vario 160', 2024, 'Matic');
    $motorAwal->inisialisasiKomponenDefault('2026-10-15');
    $storage->simpanData($motorAwal);

    $mobilAwal = new Mobil('Toyota', 'Avanza', 2023, '1500cc');
    $mobilAwal->inisialisasiKomponenDefault('2026-09-01');
    $storage->simpanData($mobilAwal);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'tambah_kendaraan') {
            $jenis = $_POST['jenis'] ?? 'Motor';
            $merk = trim((string) ($_POST['merk'] ?? ''));
            $tipe = trim((string) ($_POST['tipe'] ?? ''));
            $tahun = (int) ($_POST['tahun'] ?? date('Y'));
            $detailKhusus = trim((string) ($_POST['detail_khusus'] ?? ''));
            $tanggalAwal = (string) ($_POST['tanggal_awal'] ?? date('Y-m-d'));

            if ($merk === '' || $tipe === '') {
                throw new ValidasiPerawatanException('Merk dan tipe kendaraan wajib diisi.');
            }
            if ($tahun < 1980 || $tahun > ((int) date('Y') + 1)) {
                throw new ValidasiPerawatanException('Tahun kendaraan tidak valid.');
            }
            if (DateTime::createFromFormat('Y-m-d', $tanggalAwal) === false) {
                throw new ValidasiPerawatanException('Format tanggal servis awal tidak valid.');
            }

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
            $pesan = 'Kendaraan baru berhasil ditambahkan dan disimpan.';
        } elseif ($aksi === 'catat_ganti') {
            $idKendaraan = (string) ($_POST['id_kendaraan'] ?? '');
            $idxKomponen = (int) ($_POST['idx_komponen'] ?? -1);
            $tanggalBaru = (string) ($_POST['tanggal_baru'] ?? date('Y-m-d'));

            if ($idKendaraan === '' || $idxKomponen < 0) {
                throw new ValidasiPerawatanException('Data komponen untuk dicatat tidak valid.');
            }
            if (DateTime::createFromFormat('Y-m-d', $tanggalBaru) === false) {
                throw new ValidasiPerawatanException('Format tanggal penggantian tidak valid.');
            }

            if (!$storage->perbaruiTanggalKomponen($idKendaraan, $idxKomponen, $tanggalBaru)) {
                throw new ValidasiPerawatanException('Gagal memperbarui tanggal ganti: data tidak ditemukan.');
            }

            $pesan = 'Tanggal penggantian komponen berhasil diperbarui ke ' . $tanggalBaru . '.';
        } elseif ($aksi === 'hapus_kendaraan') {
            $idHapus = (string) ($_POST['id_kendaraan'] ?? '');
            if ($idHapus === '') {
                throw new ValidasiPerawatanException('ID kendaraan tidak ditemukan.');
            }

            $storage->hapusData($idHapus);
            $pesan = 'Data kendaraan berhasil dihapus.';
        }
    } catch (ValidasiPerawatanException $e) {
        $pesan = $e->getMessage();
        $tipePesan = 'error';
    } catch (Throwable $e) {
        $pesan = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        $tipePesan = 'error';
    }

    $query = [];
    if ($pesan !== '') {
        $query['msg'] = $pesan;
        $query['type'] = $tipePesan;
    }
    if ($filterStatus !== 'semua') {
        $query['filter'] = $filterStatus;
    }

    $redirectUrl = $_SERVER['PHP_SELF'] . (!empty($query) ? '?' . http_build_query($query) : '');
    header('Location: ' . $redirectUrl);
    exit;
}

if (isset($_GET['msg'])) {
    $pesan = (string) $_GET['msg'];
    $tipePesan = ($_GET['type'] ?? 'sukses') === 'error' ? 'error' : 'sukses';
}

$dataTersimpan = $storage->ambilSemuaData();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Pengingat Perawatan Kendaraan - Minggu 3</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; background: #f5f7fa; color: #222; }
        .card { background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 16px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 8px 10px; text-align: left; }
        th { background: #eef1f6; }
        input, select, button { padding: 6px 10px; margin: 4px 2px; }
        .notif-sukses { background: #e6f4ea; border: 1px solid #34a853; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; }
        .notif-error { background: #fce8e6; border: 1px solid #d93025; color: #a50e0e; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; }
        .rekap { display: flex; gap: 20px; flex-wrap: wrap; margin: 8px 0 12px; }
    </style>
</head>
<body>
    <h2>Sistem Pengingat Perawatan Kendaraan (Minggu 3)</h2>

    <?php if ($pesan !== ''): ?>
        <div class="<?= $tipePesan === 'error' ? 'notif-error' : 'notif-sukses' ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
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
            <label>Tahun: <input type="number" name="tahun" value="2024" min="1980" max="<?= (int) date('Y') + 1 ?>" required></label>
            <label>Transmisi / CC: <input type="text" name="detail_khusus" placeholder="Matic / 1500cc"></label>
            <label>Servis Terakhir: <input type="date" name="tanggal_awal" value="<?= date('Y-m-d') ?>" required></label>
            <button type="submit">Simpan Kendaraan</button>
        </form>
    </div>

    <div class="card">
        <form method="GET">
            <label>Filter Status Komponen:
                <select name="filter" onchange="this.form.submit()">
                    <option value="semua" <?= $filterStatus === 'semua' ? 'selected' : '' ?>>Semua Komponen</option>
                    <option value="perlu_perhatian" <?= $filterStatus === 'perlu_perhatian' ? 'selected' : '' ?>>Wajib Ganti / Mendekati Tenggat</option>
                    <option value="aman" <?= $filterStatus === 'aman' ? 'selected' : '' ?>>Aman</option>
                </select>
            </label>
        </form>
    </div>

    <?php foreach ($dataTersimpan as $item): ?>
        <?php
            $biayaMendesak = 0;
            $jumlahMendesak = 0;
            $barisKomponen = [];

            foreach (($item['daftarKomponen'] ?? []) as $idx => $komp) {
                $objKomp = new KomponenPerawatan(
                    (string) $komp['namaKomponen'],
                    (int) $komp['intervalBulan'],
                    (string) $komp['tanggalGantiTerakhir'],
                    (int) $komp['estimasiBiaya']
                );
                $statusTerkini = $objKomp->cekStatusKelayakan();
                $isMendesak = str_starts_with($statusTerkini, 'Wajib Ganti') || str_starts_with($statusTerkini, 'Mendekati Tenggat');

                if ($isMendesak) {
                    $jumlahMendesak++;
                    $biayaMendesak += $objKomp->getEstimasiBiaya();
                }

                if ($filterStatus === 'perlu_perhatian' && !$isMendesak) {
                    continue;
                }
                if ($filterStatus === 'aman' && $isMendesak) {
                    continue;
                }

                $barisKomponen[] = [
                    'idx' => $idx,
                    'obj' => $objKomp,
                    'status' => $statusTerkini,
                ];
            }
        ?>
        <div class="card">
            <h3><?= htmlspecialchars("{$item['jenis']}: {$item['merk']} {$item['tipe']} ({$item['tahun']})") ?></h3>

            <div class="rekap">
                <span><strong>Total Biaya Siklus Penuh:</strong> Rp <?= number_format((int) $item['totalEstimasiBiaya'], 0, ',', '.') ?></span>
                <span><strong>Perlu Perhatian:</strong> <?= $jumlahMendesak ?> komponen</span>
                <span><strong>Estimasi Biaya Mendesak:</strong> Rp <?= number_format($biayaMendesak, 0, ',', '.') ?></span>
            </div>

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
                    <?php if (empty($barisKomponen)): ?>
                        <tr>
                            <td colspan="7">Tidak ada komponen yang sesuai dengan filter saat ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($barisKomponen as $row): ?>
                            <?php $objKomp = $row['obj']; ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($objKomp->getNamaKomponen()) ?></strong></td>
                                <td><?= $objKomp->getIntervalBulan() ?> bln</td>
                                <td><?= htmlspecialchars($objKomp->getTanggalGantiTerakhir()) ?></td>
                                <td><?= htmlspecialchars($objKomp->hitungTenggatBerikutnya()) ?></td>
                                <td><em><?= htmlspecialchars($row['status']) ?></em></td>
                                <td>Rp <?= number_format($objKomp->getEstimasiBiaya(), 0, ',', '.') ?></td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="aksi" value="catat_ganti">
                                        <input type="hidden" name="id_kendaraan" value="<?= htmlspecialchars((string) $item['id']) ?>">
                                        <input type="hidden" name="idx_komponen" value="<?= $row['idx'] ?>">
                                        <input type="date" name="tanggal_baru" value="<?= date('Y-m-d') ?>">
                                        <button type="submit">Catat Ganti</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
</body>
</html>
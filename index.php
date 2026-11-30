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
$filterJenis = $_GET['filter_jenis'] ?? 'semua';

if (!in_array($filterStatus, ['semua', 'perlu_perhatian', 'aman'], true)) {
    $filterStatus = 'semua';
}
if (!in_array($filterJenis, ['semua', 'Motor', 'Mobil'], true)) {
    $filterJenis = 'semua';
}

// Isi data contoh awal HANYA jika file JSON masih kosong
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

            if (!in_array($jenis, ['Motor', 'Mobil'], true)) {
                throw new ValidasiPerawatanException('Jenis kendaraan tidak valid.');
            }
            if ($merk === '' || $tipe === '') {
                throw new ValidasiPerawatanException('Merk dan tipe kendaraan wajib diisi.');
            }
            if ($tahun < 1980 || $tahun > ((int) date('Y') + 1)) {
                throw new ValidasiPerawatanException('Tahun kendaraan tidak valid.');
            }
            $cekTanggalAwal = DateTime::createFromFormat('Y-m-d', $tanggalAwal);
            if ($cekTanggalAwal === false || $cekTanggalAwal->format('Y-m-d') !== $tanggalAwal) {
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
        } elseif ($aksi === 'tambah_komponen') {
            $idKendaraan = (string) ($_POST['id_kendaraan'] ?? '');
            $namaKomponen = trim((string) ($_POST['nama_komponen'] ?? ''));
            $intervalBulan = (int) ($_POST['interval_bulan'] ?? 0);
            $tanggalGanti = (string) ($_POST['tanggal_ganti'] ?? date('Y-m-d'));
            $estimasiBiaya = (int) ($_POST['estimasi_biaya'] ?? 0);

            if ($idKendaraan === '' || $namaKomponen === '') {
                throw new ValidasiPerawatanException('Kendaraan dan nama komponen wajib diisi.');
            }
            if ($intervalBulan < 1 || $intervalBulan > 120) {
                throw new ValidasiPerawatanException('Interval bulan harus antara 1 sampai 120 bulan.');
            }
            $cekTanggalGanti = DateTime::createFromFormat('Y-m-d', $tanggalGanti);
            if ($cekTanggalGanti === false || $cekTanggalGanti->format('Y-m-d') !== $tanggalGanti) {
                throw new ValidasiPerawatanException('Format tanggal ganti komponen tidak valid.');
            }
            if ($estimasiBiaya < 0) {
                throw new ValidasiPerawatanException('Estimasi biaya tidak boleh bernilai negatif.');
            }

            $komponenBaru = new KomponenPerawatan(
                $namaKomponen,
                $intervalBulan,
                $tanggalGanti,
                $estimasiBiaya
            );

            if (!$storage->tambahKomponenKeData($idKendaraan, $komponenBaru)) {
                throw new ValidasiPerawatanException('Kendaraan tujuan tidak ditemukan.');
            }

            $pesan = 'Komponen "' . $namaKomponen . '" berhasil ditambahkan.';
        } elseif ($aksi === 'catat_ganti') {
            $idKendaraan = (string) ($_POST['id_kendaraan'] ?? '');
            $idxKomponen = (int) ($_POST['idx_komponen'] ?? -1);
            $tanggalBaru = (string) ($_POST['tanggal_baru'] ?? date('Y-m-d'));

            if ($idKendaraan === '' || $idxKomponen < 0) {
                throw new ValidasiPerawatanException('Data komponen untuk dicatat tidak valid.');
            }
            $cekTanggalBaru = DateTime::createFromFormat('Y-m-d', $tanggalBaru);
            if ($cekTanggalBaru === false || $cekTanggalBaru->format('Y-m-d') !== $tanggalBaru) {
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
    if ($filterJenis !== 'semua') {
        $query['filter_jenis'] = $filterJenis;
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

// Hitung rekap keseluruhan data tersimpan
$totalBiayaSeluruhKendaraan = 0;
$totalBiayaMendesakSemua = 0;
$totalKomponenPerluPerhatian = 0;

foreach ($dataTersimpan as $itemRekap) {
    $totalBiayaSeluruhKendaraan += (int) ($itemRekap['totalEstimasiBiaya'] ?? 0);
    foreach (($itemRekap['daftarKomponen'] ?? []) as $kompRekap) {
        $objRekap = new KomponenPerawatan(
            (string) $kompRekap['namaKomponen'],
            (int) $kompRekap['intervalBulan'],
            (string) $kompRekap['tanggalGantiTerakhir'],
            (int) $kompRekap['estimasiBiaya']
        );
        $st = $objRekap->cekStatusKelayakan();
        if (str_starts_with($st, 'Wajib Ganti') || str_starts_with($st, 'Mendekati Tenggat')) {
            $totalKomponenPerluPerhatian++;
            $totalBiayaMendesakSemua += $objRekap->getEstimasiBiaya();
        }
    }
}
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
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #ddd; padding: 8px 10px; text-align: left; }
        th { background: #eef1f6; }
        input, select, button { padding: 6px 10px; margin: 4px 2px; }
        .notif-sukses { background: #e6f4ea; border: 1px solid #34a853; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; }
        .notif-error { background: #fce8e6; border: 1px solid #d93025; color: #a50e0e; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; }
        .rekap { display: flex; gap: 20px; flex-wrap: wrap; margin: 8px 0 12px; }
        .badge-wajib { display: inline-block; padding: 3px 8px; border-radius: 4px; background: #fce8e6; color: #a50e0e; font-weight: bold; }
        .badge-dekat { display: inline-block; padding: 3px 8px; border-radius: 4px; background: #fef7e0; color: #8a5300; font-weight: bold; }
        .badge-aman { display: inline-block; padding: 3px 8px; border-radius: 4px; background: #e6f4ea; color: #137333; font-weight: bold; }
        .form-komponen { margin-top: 10px; padding-top: 10px; border-top: 1px dashed #e0e0e0; }
    </style>
</head>
<body>
    <h2>Sistem Pengingat Perawatan Kendaraan</h2>

    <?php if ($pesan !== ''): ?>
        <div class="<?= $tipePesan === 'error' ? 'notif-error' : 'notif-sukses' ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <h3>Ringkasan Seluruh Kendaraan</h3>
        <div class="rekap">
            <span><strong>Jumlah Kendaraan:</strong> <?= count($dataTersimpan) ?> unit</span>
            <span><strong>Total Biaya Siklus Penuh:</strong> Rp <?= number_format($totalBiayaSeluruhKendaraan, 0, ',', '.') ?></span>
            <span><strong>Komponen Perlu Perhatian:</strong> <?= $totalKomponenPerluPerhatian ?> item</span>
            <span><strong>Total Estimasi Biaya Mendesak:</strong> Rp <?= number_format($totalBiayaMendesakSemua, 0, ',', '.') ?></span>
        </div>
    </div>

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
            <label>Jenis Kendaraan:
                <select name="filter_jenis" onchange="this.form.submit()">
                    <option value="semua" <?= $filterJenis === 'semua' ? 'selected' : '' ?>>Semua Jenis</option>
                    <option value="Motor" <?= $filterJenis === 'Motor' ? 'selected' : '' ?>>Motor</option>
                    <option value="Mobil" <?= $filterJenis === 'Mobil' ? 'selected' : '' ?>>Mobil</option>
                </select>
            </label>
            <label>Filter Status Komponen:
                <select name="filter" onchange="this.form.submit()">
                    <option value="semua" <?= $filterStatus === 'semua' ? 'selected' : '' ?>>Semua Komponen</option>
                    <option value="perlu_perhatian" <?= $filterStatus === 'perlu_perhatian' ? 'selected' : '' ?>>Wajib Ganti / Mendekati Tenggat</option>
                    <option value="aman" <?= $filterStatus === 'aman' ? 'selected' : '' ?>>Aman</option>
                </select>
            </label>
        </form>
    </div>

    <?php $adaKendaraanTampil = false; ?>
    <?php foreach ($dataTersimpan as $item): ?>
        <?php
            if ($filterJenis !== 'semua' && ($item['jenis'] ?? '') !== $filterJenis) {
                continue;
            }
            $adaKendaraanTampil = true;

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
                $isWajib = str_starts_with($statusTerkini, 'Wajib Ganti');
                $isDekat = str_starts_with($statusTerkini, 'Mendekati Tenggat');
                $isMendesak = $isWajib || $isDekat;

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

                $badgeClass = $isWajib ? 'badge-wajib' : ($isDekat ? 'badge-dekat' : 'badge-aman');

                $barisKomponen[] = [
                    'idx' => $idx,
                    'obj' => $objKomp,
                    'status' => $statusTerkini,
                    'badge' => $badgeClass,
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

            <form method="POST" class="form-komponen">
                <input type="hidden" name="aksi" value="tambah_komponen">
                <input type="hidden" name="id_kendaraan" value="<?= htmlspecialchars((string) $item['id']) ?>">
                <strong>Tambah Komponen Kustom:</strong>
                <input type="text" name="nama_komponen" placeholder="Nama komponen (mis. Kampas Rem)" required>
                <input type="number" name="interval_bulan" placeholder="Interval (bln)" min="1" max="120" required>
                <input type="date" name="tanggal_ganti" value="<?= date('Y-m-d') ?>" required>
                <input type="number" name="estimasi_biaya" placeholder="Biaya (Rp)" min="0" required>
                <button type="submit">Tambah Komponen</button>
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
                                <td><span class="<?= $row['badge'] ?>"><?= htmlspecialchars($row['status']) ?></span></td>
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

    <?php if (!$adaKendaraanTampil): ?>
        <div class="card">Tidak ada kendaraan yang sesuai dengan filter jenis kendaraan saat ini.</div>
    <?php endif; ?>
</body>
</html>
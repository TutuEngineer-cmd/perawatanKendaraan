<?php

require_once __DIR__ . '/../Models/Kendaraan.php';

class StorageManager
{
    private string $filePath;

    public function __construct(string $filePath = __DIR__ . '/../../storage/data_kendaraan.json')
    {
        $this->filePath = $filePath;
        $folder = dirname($this->filePath);

        if (!is_dir($folder)) {
            mkdir($folder, 0777, true);
        }

        if (!file_exists($this->filePath)) {
            file_put_contents($this->filePath, json_encode([]));
        }
    }

    public function simpanData(Kendaraan $kendaraan): void
    {
        $semuaData = $this->ambilSemuaData();
        $semuaData[$kendaraan->getId()] = $kendaraan->toArray();

        file_put_contents(
            $this->filePath,
            json_encode($semuaData, JSON_PRETTY_PRINT)
        );
    }

    public function ambilSemuaData(): array
    {
        $konten = file_get_contents($this->filePath);
        return json_decode($konten, true) ?? [];
    }

    public function hapusData(string $idKendaraan): void
    {
        $semuaData = $this->ambilSemuaData();
        if (isset($semuaData[$idKendaraan])) {
            unset($semuaData[$idKendaraan]);
            file_put_contents(
                $this->filePath,
                json_encode($semuaData, JSON_PRETTY_PRINT)
            );
        }
    }
    public function perbaruiTanggalKomponen(string $idKendaraan, int $indexKomponen, string $tanggalBaru): bool
    {
        $semuaData = $this->ambilSemuaData();
        if (!isset($semuaData[$idKendaraan]['daftarKomponen'][$indexKomponen])) {
            return false;
        }

        $komponenData = $semuaData[$idKendaraan]['daftarKomponen'][$indexKomponen];
        $komponenObj = new KomponenPerawatan(
            (string) $komponenData['namaKomponen'],
            (int) $komponenData['intervalBulan'],
            $tanggalBaru,
            (int) $komponenData['estimasiBiaya']
        );

        $semuaData[$idKendaraan]['daftarKomponen'][$indexKomponen] = $komponenObj->toArray();

        file_put_contents(
            $this->filePath,
            json_encode($semuaData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
        return true;
    }
    public function tambahKomponenKeData(string $idKendaraan, KomponenPerawatan $komponen): bool
    {
        $semuaData = $this->ambilSemuaData();
        if (!isset($semuaData[$idKendaraan])) {
            return false;
        }

        if (!isset($semuaData[$idKendaraan]['daftarKomponen']) || !is_array($semuaData[$idKendaraan]['daftarKomponen'])) {
            $semuaData[$idKendaraan]['daftarKomponen'] = [];
        }

        $semuaData[$idKendaraan]['daftarKomponen'][] = $komponen->toArray();

        $totalBaru = 0;
        foreach ($semuaData[$idKendaraan]['daftarKomponen'] as $itemKomponen) {
            $totalBaru += (int) ($itemKomponen['estimasiBiaya'] ?? 0);
        }
        $semuaData[$idKendaraan]['totalEstimasiBiaya'] = $totalBaru;

        file_put_contents(
            $this->filePath,
            json_encode($semuaData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
        return true;
    }
    public function hapusKomponenDariData(string $idKendaraan, int $indexKomponen): bool
    {
        $semuaData = $this->ambilSemuaData();
        if (!isset($semuaData[$idKendaraan]['daftarKomponen'][$indexKomponen])) {
            return false;
        }

        unset($semuaData[$idKendaraan]['daftarKomponen'][$indexKomponen]);
        $semuaData[$idKendaraan]['daftarKomponen'] = array_values($semuaData[$idKendaraan]['daftarKomponen']);

        $totalBaru = 0;
        foreach ($semuaData[$idKendaraan]['daftarKomponen'] as $itemKomponen) {
            $totalBaru += (int) ($itemKomponen['estimasiBiaya'] ?? 0);
        }
        $semuaData[$idKendaraan]['totalEstimasiBiaya'] = $totalBaru;

        file_put_contents(
            $this->filePath,
            json_encode($semuaData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
        return true;
    }
}
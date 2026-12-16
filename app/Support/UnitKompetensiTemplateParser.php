<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

/**
 * Membaca file template (Excel .xlsx atau CSV) berisi:
 *
 *   Kode Unit  | <nilai opsional>
 *   Judul Unit | <nilai opsional>
 *   Nomor | Elemen Kompetensi | Nomor | Kriteria Unjuk Kerja
 *
 * Baris identitas bersifat opsional. Jika tidak ada, kode & judul unit
 * diambil dari form. Jika tabel elemen kosong, controller akan meminta
 * admin mengunggah ulang template.
 */
class UnitKompetensiTemplateParser
{
    public const EMPTY_TABLE_MESSAGE = 'Upload ulang template karena tabel kosong.';

    /**
     * @return array{
     *     kode_unit: ?string,
     *     judul_unit: ?string,
     *     elemen: array<int, array{
     *         nama: string,
     *         urutan: int,
     *         kriteria: array<int, array{deskripsi: string, urutan: int}>
     *     }>
     * }
     */
    public function parse(string $path, ?string $extension = null): array
    {
        $rows = $this->readRows($path, $extension);

        [$headerIndex, $columns] = $this->findTableHeader($rows);

        $identity = $this->extractIdentity($rows, $headerIndex ?? count($rows));

        return [
            'kode_unit' => $identity['kode_unit'],
            'judul_unit' => $identity['judul_unit'],
            'elemen' => $headerIndex === null
                ? []
                : $this->extractElemen($rows, $headerIndex, $columns),
        ];
    }

    /**
     * @return string[]
     */
    private function readRows(string $path, ?string $extension): array
    {
        $extension = strtolower($extension ?? pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($extension, ['csv', 'txt'], true)) {
            return $this->readCsv($path);
        }

        $reader = new Xlsx;
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        $rows = $spreadsheet->getSheet(0)->toArray(null, false, true, false);
        $spreadsheet->disconnectWorksheets();

        return array_map(
            fn (array $row) => array_map(fn ($cell) => $this->cellToString($cell), $row),
            $rows
        );
    }

    /**
     * @return string[]
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return [];
        }

        $firstLine = fgets($handle) ?: '';
        rewind($handle);

        $delimiter = $this->detectDelimiter($firstLine);
        $rows = [];

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rows[] = array_map(fn ($cell) => $this->cellToString($cell), $row);
        }

        fclose($handle);

        return $rows;
    }

    private function detectDelimiter(string $line): string
    {
        $candidates = [',' => substr_count($line, ','), ';' => substr_count($line, ';'), "\t" => substr_count($line, "\t")];
        arsort($candidates);

        $delimiter = array_key_first($candidates);

        return ($candidates[$delimiter] ?? 0) > 0 ? $delimiter : ',';
    }

    private function cellToString(mixed $value): string
    {
        if ($value === null || is_array($value) || is_object($value)) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        $value = (string) $value;

        // Buang BOM UTF-8 dan rapikan spasi/baris baru.
        $value = preg_replace('/^\xEF\xBB\xBF/u', '', $value) ?? $value;

        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array{0: ?int, 1: array{nomor_elemen: ?int, elemen: ?int, nomor_kuk: ?int, kuk: ?int}}
     */
    private function findTableHeader(array $rows): array
    {
        foreach ($rows as $rowIndex => $row) {
            $elemenCol = null;
            $kukCol = null;
            $nomorCols = [];

            foreach ($row as $col => $cell) {
                $text = strtolower($cell);

                if ($text === '') {
                    continue;
                }

                if ($elemenCol === null && str_contains($text, 'elemen')) {
                    $elemenCol = $col;
                }

                if ($kukCol === null && str_contains($text, 'kriteria')) {
                    $kukCol = $col;
                }

                if (preg_match('/^(no|nomor)\.?$/i', $text) === 1) {
                    $nomorCols[] = $col;
                }
            }

            if ($elemenCol === null || $kukCol === null) {
                continue;
            }

            $nomorElemen = null;
            $nomorKuk = null;

            foreach ($nomorCols as $col) {
                if ($col < $elemenCol && $nomorElemen === null) {
                    $nomorElemen = $col;
                }

                if ($col > $elemenCol && $nomorKuk === null) {
                    $nomorKuk = $col;
                }
            }

            return [$rowIndex, [
                'nomor_elemen' => $nomorElemen,
                'elemen' => $elemenCol,
                'nomor_kuk' => $nomorKuk,
                'kuk' => $kukCol,
            ]];
        }

        return [null, ['nomor_elemen' => null, 'elemen' => null, 'nomor_kuk' => null, 'kuk' => null]];
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array{kode_unit: ?string, judul_unit: ?string}
     */
    private function extractIdentity(array $rows, int $limit): array
    {
        $kodeUnit = null;
        $judulUnit = null;

        $kodeLabels = ['kode unit', 'kode unit kompetensi', 'kode'];
        $judulLabels = ['judul unit', 'judul unit kompetensi', 'judul', 'nama unit', 'nama unit kompetensi'];

        for ($rowIndex = 0; $rowIndex < $limit; $rowIndex++) {
            $row = $rows[$rowIndex] ?? [];

            foreach ($row as $col => $cell) {
                if ($cell === '') {
                    continue;
                }

                $label = $this->normalizeLabel($cell);
                $isKode = false;
                $isJudul = false;
                $value = null;

                if (preg_match('/^(kode unit(?: kompetensi)?|kode)\s*[:\-]\s*(.+)$/i', $cell, $matches) === 1) {
                    $isKode = true;
                    $value = $this->cellToString($matches[2]);
                } elseif (in_array($label, $kodeLabels, true)) {
                    $isKode = true;
                }

                if (preg_match('/^(judul unit(?: kompetensi)?|judul|nama unit(?: kompetensi)?)\s*[:\-]\s*(.+)$/i', $cell, $matches) === 1) {
                    $isJudul = true;
                    $value = $this->cellToString($matches[2]);
                } elseif (in_array($label, $judulLabels, true)) {
                    $isJudul = true;
                }

                if (! $isKode && ! $isJudul) {
                    continue;
                }

                if ($value === null) {
                    $value = $this->valueToTheRight($row, $col);
                }

                if ($value === null || $value === '') {
                    continue;
                }

                if ($isKode && $kodeUnit === null) {
                    $kodeUnit = $value;
                }

                if ($isJudul && $judulUnit === null) {
                    $judulUnit = $value;
                }
            }
        }

        return ['kode_unit' => $kodeUnit, 'judul_unit' => $judulUnit];
    }

    /**
     * @param  array<int, string>  $row
     */
    private function valueToTheRight(array $row, int $col): ?string
    {
        for ($next = $col + 1; $next < count($row); $next++) {
            if (($row[$next] ?? '') !== '') {
                return $row[$next];
            }
        }

        return null;
    }

    private function normalizeLabel(string $value): string
    {
        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9 ]+/', ' ', $value) ?? '';

        return trim(preg_replace('/\s+/', ' ', $value) ?? '');
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @param  array{nomor_elemen: ?int, elemen: ?int, nomor_kuk: ?int, kuk: ?int}  $columns
     * @return array<int, array{nama: string, urutan: int, kriteria: array<int, array{deskripsi: string, urutan: int}>}>
     */
    private function extractElemen(array $rows, int $headerIndex, array $columns): array
    {
        $elemen = [];
        $currentIndex = null;
        $jumlahElemen = 0;
        $jumlahKuk = 0;

        foreach (array_slice($rows, $headerIndex + 1) as $row) {
            $nama = $columns['elemen'] === null ? '' : trim($row[$columns['elemen']] ?? '');
            $kuk = $columns['kuk'] === null ? '' : trim($row[$columns['kuk']] ?? '');

            if ($nama === '' && $kuk === '') {
                continue;
            }

            if ($nama !== '') {
                $jumlahElemen++;
                $jumlahKuk = 0;
                $nomor = $columns['nomor_elemen'] === null ? '' : ($row[$columns['nomor_elemen']] ?? '');

                $elemen[] = [
                    'nama' => $nama,
                    'urutan' => $this->toUrutan($nomor, $jumlahElemen),
                    'kriteria' => [],
                ];

                $currentIndex = array_key_last($elemen);
            }

            if ($kuk !== '') {
                if ($currentIndex === null) {
                    $jumlahElemen++;
                    $elemen[] = ['nama' => '', 'urutan' => $jumlahElemen, 'kriteria' => []];
                    $currentIndex = array_key_last($elemen);
                }

                $jumlahKuk++;
                $nomor = $columns['nomor_kuk'] === null ? '' : ($row[$columns['nomor_kuk']] ?? '');

                $elemen[$currentIndex]['kriteria'][] = [
                    'deskripsi' => $kuk,
                    'urutan' => $this->toUrutan($nomor, $jumlahKuk),
                ];
            }
        }

        return $elemen;
    }

    private function toUrutan(string $value, int $fallback): int
    {
        $value = trim($value);

        // Nomor bisa berupa "1", "1.1", atau "a". Ambil angka pertama bila ada.
        if (preg_match('/\d+/', $value, $matches) === 1) {
            return (int) $matches[0];
        }

        return $fallback;
    }
}

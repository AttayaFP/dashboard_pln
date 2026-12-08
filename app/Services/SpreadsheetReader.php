<?php

namespace App\Services;

use Generator;
use RuntimeException;
use XMLReader;

/**
 * Pure-PHP streaming reader for .xlsx (without requiring ext-zip) and .csv files.
 */
class SpreadsheetReader
{
    /**
     * Stream rows sequentially from an .xlsx or .csv file.
     *
     * @return Generator<int, array<int, string|null>>
     */
    public function readRows(string $filePath, string $extension): Generator
    {
        $ext = strtolower($extension);
        if (in_array($ext, ['csv', 'txt'], true)) {
            yield from $this->readCsv($filePath);

            return;
        }

        if ($ext === 'xlsx') {
            yield from $this->readXlsx($filePath);

            return;
        }

        throw new RuntimeException("Format file .$ext belum didukung. Gunakan file .xlsx atau .csv.");
    }

    /**
     * @return Generator<int, array<int, string|null>>
     */
    private function readCsv(string $filePath): Generator
    {
        $fh = fopen($filePath, 'rb');
        if (! $fh) {
            throw new RuntimeException('Gagal membuka file CSV.');
        }

        try {
            $firstLine = fgets($fh);
            if ($firstLine === false) {
                return;
            }
            $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
            $delimiter = $this->detectDelimiter($firstLine);
            rewind($fh);

            $rowIdx = 0;
            while (($row = fgetcsv($fh, 0, $delimiter)) !== false) {
                if ($rowIdx === 0 && isset($row[0])) {
                    $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0]);
                }
                $rowIdx++;
                yield array_map(fn ($v) => $v === '' ? null : (string) $v, $row);
            }
        } finally {
            fclose($fh);
        }
    }

    private function detectDelimiter(string $line): string
    {
        $counts = [
            ',' => substr_count($line, ','),
            ';' => substr_count($line, ';'),
            "\t" => substr_count($line, "\t"),
        ];
        arsort($counts);

        return (string) array_key_first($counts);
    }

    /**
     * @return Generator<int, array<int, string|null>>
     */
    private function readXlsx(string $filePath): Generator
    {
        $entries = $this->readZipCentralDirectory($filePath);

        $sheetPath = $this->resolveFirstSheetPath($filePath, $entries);
        if (! isset($entries[$sheetPath])) {
            throw new RuntimeException('Worksheet utama tidak ditemukan di dalam file Excel.');
        }

        $sharedStrings = isset($entries['xl/sharedStrings.xml'])
            ? $this->parseSharedStrings($filePath, $entries['xl/sharedStrings.xml'])
            : [];

        $dateStyleIndexes = isset($entries['xl/styles.xml'])
            ? $this->parseDateStyleIndexes($filePath, $entries['xl/styles.xml'])
            : [];

        $tmpSheet = tempnam(sys_get_temp_dir(), 'pln_xlsx_');
        if ($tmpSheet === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk membaca worksheet.');
        }

        try {
            $this->extractZipEntryToFile($filePath, $entries[$sheetPath], $tmpSheet);

            $reader = XMLReader::open($tmpSheet);
            if (! $reader) {
                throw new RuntimeException('Gagal membuka XML worksheet Excel.');
            }

            $currentRow = [];
            $inRow = false;
            $cellRef = '';
            $cellType = '';
            $cellStyle = -1;

            try {
                while ($reader->read()) {
                    if ($reader->nodeType === XMLReader::ELEMENT) {
                        $name = $reader->localName;
                        if ($name === 'row') {
                            $currentRow = [];
                            $inRow = true;
                        } elseif ($inRow && $name === 'c') {
                            $cellRef = (string) $reader->getAttribute('r');
                            $cellType = (string) $reader->getAttribute('t');
                            $sAttr = $reader->getAttribute('s');
                            $cellStyle = $sAttr !== null ? (int) $sAttr : -1;

                            if ($reader->isEmptyElement) {
                                $colIdx = $this->colRefToIndex($cellRef, count($currentRow));
                                $currentRow[$colIdx] = null;
                            }
                        } elseif ($inRow && $name === 'v') {
                            $raw = $reader->readString();
                            $colIdx = $this->colRefToIndex($cellRef, count($currentRow));
                            $currentRow[$colIdx] = $this->decodeCellValue($raw, $cellType, $cellStyle, $sharedStrings, $dateStyleIndexes);
                        } elseif ($inRow && $name === 'is') {
                            $raw = $this->readInlineString($reader);
                            $colIdx = $this->colRefToIndex($cellRef, count($currentRow));
                            $currentRow[$colIdx] = $raw === '' ? null : $raw;
                        }
                    } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'row') {
                        $inRow = false;
                        if (! empty($currentRow)) {
                            $maxCol = max(array_keys($currentRow));
                            $normalized = [];
                            for ($i = 0; $i <= $maxCol; $i++) {
                                $normalized[] = $currentRow[$i] ?? null;
                            }
                            yield $normalized;
                        } else {
                            yield [];
                        }
                    }
                }
            } finally {
                $reader->close();
            }
        } finally {
            @unlink($tmpSheet);
        }
    }

    private function readInlineString(XMLReader $reader): string
    {
        $text = '';
        if ($reader->isEmptyElement) {
            return '';
        }
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 't') {
                $text .= $reader->readString();
            } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'is') {
                break;
            }
        }

        return $text;
    }

    private function decodeCellValue(
        string $raw,
        string $type,
        int $styleIdx,
        array $sharedStrings,
        array $dateStyleIndexes
    ): ?string {
        if ($type === 's') {
            $idx = (int) $raw;

            return $sharedStrings[$idx] ?? null;
        }
        if ($type === 'b') {
            return $raw === '1' ? 'TRUE' : 'FALSE';
        }
        if ($type === 'str' || $type === 'inlineStr' || $type === 'e') {
            return $raw === '' ? null : $raw;
        }
        if ($raw !== '' && is_numeric($raw) && $styleIdx >= 0 && isset($dateStyleIndexes[$styleIdx])) {
            return $this->excelSerialToDateTime((float) $raw);
        }

        return $raw === '' ? null : $raw;
    }

    private function excelSerialToDateTime(float $serial): string
    {
        if ($serial < 1) {
            $totalSecs = (int) round($serial * 86400);

            return gmdate('H:i:s', $totalSecs);
        }
        // Excel 1900 date system (including 1900 leap-year bug offset 25569)
        $unix = (int) round(($serial - 25569) * 86400);

        return gmdate('Y-m-d H:i:s', $unix);
    }

    private function colRefToIndex(string $ref, int $fallback): int
    {
        if (! preg_match('/^([A-Z]+)/i', $ref, $m)) {
            return $fallback;
        }
        $letters = strtoupper($m[1]);
        $idx = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $idx = $idx * 26 + (ord($letters[$i]) - 64);
        }

        return $idx - 1;
    }

    private function resolveFirstSheetPath(string $filePath, array $entries): string
    {
        if (isset($entries['xl/workbook.xml'], $entries['xl/_rels/workbook.xml.rels'])) {
            $wbXml = $this->extractZipEntryString($filePath, $entries['xl/workbook.xml']);
            $relsXml = $this->extractZipEntryString($filePath, $entries['xl/_rels/workbook.xml.rels']);

            $wb = @simplexml_load_string($wbXml);
            $rels = @simplexml_load_string($relsXml);
            if ($wb && $rels) {
                $relMap = [];
                foreach ($rels->Relationship as $rel) {
                    $relMap[(string) $rel['Id']] = (string) $rel['Target'];
                }
                $sheets = $wb->sheets->sheet ?? [];
                foreach ($sheets as $sheet) {
                    $attrs = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                    $rid = (string) ($attrs['id'] ?? '');
                    if ($rid !== '' && isset($relMap[$rid])) {
                        $target = ltrim($relMap[$rid], '/');

                        return str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                    }
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private function parseSharedStrings(string $filePath, array $entry): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'pln_ss_');
        if ($tmp === false) {
            return [];
        }

        $strings = [];
        try {
            $this->extractZipEntryToFile($filePath, $entry, $tmp);
            $reader = XMLReader::open($tmp);
            if (! $reader) {
                return [];
            }

            $inSi = false;
            $buf = '';
            try {
                while ($reader->read()) {
                    if ($reader->nodeType === XMLReader::ELEMENT) {
                        if ($reader->localName === 'si') {
                            $inSi = true;
                            $buf = '';
                            if ($reader->isEmptyElement) {
                                $strings[] = '';
                                $inSi = false;
                            }
                        } elseif ($inSi && $reader->localName === 't') {
                            $buf .= $reader->readString();
                        }
                    } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'si') {
                        $strings[] = $buf;
                        $inSi = false;
                    }
                }
            } finally {
                $reader->close();
            }
        } finally {
            @unlink($tmp);
        }

        return $strings;
    }

    private function parseDateStyleIndexes(string $filePath, array $entry): array
    {
        $xmlStr = $this->extractZipEntryString($filePath, $entry);
        $xml = @simplexml_load_string($xmlStr);
        if (! $xml) {
            return [];
        }

        $customDateFormats = [];
        if (isset($xml->numFmts->numFmt)) {
            foreach ($xml->numFmts->numFmt as $fmt) {
                $id = (int) $fmt['numFmtId'];
                $code = strtolower((string) $fmt['formatCode']);
                // Remove quoted strings and color tokens before checking date tokens
                $clean = preg_replace('/"[^"]*"|\[[^\]]*\]/', '', $code);
                if (preg_match('/[ymdhis]/', (string) $clean)) {
                    $customDateFormats[$id] = true;
                }
            }
        }

        $builtinDateIds = [14, 15, 16, 17, 18, 19, 20, 21, 22, 45, 46, 47];
        $dateStyles = [];
        if (isset($xml->cellXfs->xf)) {
            $idx = 0;
            foreach ($xml->cellXfs->xf as $xf) {
                $fmtId = (int) $xf['numFmtId'];
                if (in_array($fmtId, $builtinDateIds, true) || isset($customDateFormats[$fmtId])) {
                    $dateStyles[$idx] = true;
                }
                $idx++;
            }
        }

        return $dateStyles;
    }

    /**
     * Parse ZIP Central Directory entries without ext-zip.
     *
     * @return array<string, array{method:int, compSize:int, uncompSize:int, offset:int}>
     */
    private function readZipCentralDirectory(string $filePath): array
    {
        $fh = fopen($filePath, 'rb');
        if (! $fh) {
            throw new RuntimeException('Gagal membuka file Excel.');
        }

        try {
            $size = filesize($filePath);
            if ($size === false || $size < 22) {
                throw new RuntimeException('File Excel tidak valid atau kosong.');
            }

            $searchLen = min($size, 65557);
            fseek($fh, $size - $searchLen);
            $tail = fread($fh, $searchLen);
            $eocdPos = strrpos($tail, "PK\x05\x06");
            if ($eocdPos === false) {
                throw new RuntimeException('Format .xlsx tidak valid (EOCD ZIP tidak ditemukan).');
            }

            $eocd = unpack('vtotalEntries/VcdSize/VcdOffset', substr($tail, $eocdPos + 10, 10));
            $cdOffset = $eocd['cdOffset'];
            $cdSize = $eocd['cdSize'];

            fseek($fh, $cdOffset);
            $cdData = fread($fh, $cdSize);

            $entries = [];
            $pos = 0;
            $len = strlen($cdData);
            while ($pos + 46 <= $len) {
                if (substr($cdData, $pos, 4) !== "PK\x01\x02") {
                    break;
                }
                $hdr = unpack(
                    'vmethod/VmodTimeDate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdisk/vintAttr/VextAttr/Voffset',
                    substr($cdData, $pos + 10, 36)
                );
                $name = substr($cdData, $pos + 46, $hdr['nameLen']);
                $entries[$name] = [
                    'method' => $hdr['method'],
                    'compSize' => $hdr['compSize'],
                    'uncompSize' => $hdr['uncompSize'],
                    'offset' => $hdr['offset'],
                ];
                $pos += 46 + $hdr['nameLen'] + $hdr['extraLen'] + $hdr['commentLen'];
            }

            return $entries;
        } finally {
            fclose($fh);
        }
    }

    private function extractZipEntryString(string $filePath, array $entry): string
    {
        $raw = $this->readRawCompressedEntry($filePath, $entry);
        if ($entry['method'] === 0) {
            return $raw;
        }
        if ($entry['method'] === 8) {
            $out = @gzinflate($raw);
            if ($out === false) {
                throw new RuntimeException('Gagal mendekompresi data XML di dalam file Excel.');
            }

            return $out;
        }

        throw new RuntimeException("Metode kompresi ZIP ({$entry['method']}) tidak didukung.");
    }

    private function extractZipEntryToFile(string $filePath, array $entry, string $destPath): void
    {
        $content = $this->extractZipEntryString($filePath, $entry);
        file_put_contents($destPath, $content);
    }

    private function readRawCompressedEntry(string $filePath, array $entry): string
    {
        $fh = fopen($filePath, 'rb');
        if (! $fh) {
            throw new RuntimeException('Gagal membaca entri file Excel.');
        }

        try {
            fseek($fh, $entry['offset']);
            $localHdr = fread($fh, 30);
            if (strlen($localHdr) < 30 || substr($localHdr, 0, 4) !== "PK\x03\x04") {
                throw new RuntimeException('Header lokal ZIP pada file Excel tidak valid.');
            }
            $info = unpack('vnameLen/vextraLen', substr($localHdr, 26, 4));
            fseek($fh, $entry['offset'] + 30 + $info['nameLen'] + $info['extraLen']);

            $compSize = $entry['compSize'];
            if ($compSize === 0) {
                return '';
            }
            $data = '';
            while (strlen($data) < $compSize && ! feof($fh)) {
                $chunk = fread($fh, $compSize - strlen($data));
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $data .= $chunk;
            }

            return $data;
        } finally {
            fclose($fh);
        }
    }
}

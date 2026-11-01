<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class IndicatorTableFileParser
{
    private const MAX_FILE_SIZE = 10 * 1024 * 1024;

    public function parse(UploadedFile $file): array
    {
        $columns = match (strtolower($file->getClientOriginalExtension())) {
            'csv', 'txt' => $this->parseCsv($file),
            'xlsx' => $this->parseExcel($file),
            default => throw ValidationException::withMessages([
                'table_file' => 'Unggah file Excel (.xlsx) atau CSV.',
            ]),
        };

        $columns = array_map(
            fn (string $column): string => trim(preg_replace('/^\xEF\xBB\xBF/', '', $column) ?? $column),
            $columns,
        );
        $normalizedColumns = array_map('mb_strtolower', $columns);

        if (count($columns) < 1
            || count($columns) > 20
            || in_array('', $columns, true)
            || count(array_unique($normalizedColumns)) !== count($columns)
            || array_filter($columns, fn (string $column): bool => mb_strlen($column) > 80) !== []) {
            throw ValidationException::withMessages([
                'table_file' => 'Baris pertama file harus memiliki 1–20 judul kolom yang unik dan tidak lebih dari 80 karakter.',
            ]);
        }

        return $columns;
    }

    private function parseCsv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'rb');
        if ($handle === false) {
            throw ValidationException::withMessages([
                'table_file' => 'File tabel tidak dapat dibaca.',
            ]);
        }

        try {
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                return [];
            }

            $delimiter = $this->csvDelimiter($firstLine);
            rewind($handle);
            $columns = fgetcsv($handle, 0, $delimiter);

            return is_array($columns) ? array_map(strval(...), $columns) : [];
        } finally {
            fclose($handle);
        }
    }

    private function csvDelimiter(string $line): string
    {
        $counts = array_map(
            fn (string $delimiter): int => substr_count($line, $delimiter),
            [',', ';', "\t"],
        );

        return [',', ';', "\t"][array_search(max($counts), $counts, true)];
    }

    private function parseExcel(UploadedFile $file): array
    {
        $contents = file_get_contents($file->getRealPath());
        if ($contents === false || strlen($contents) > self::MAX_FILE_SIZE) {
            throw ValidationException::withMessages([
                'table_file' => 'File Excel tidak dapat dibaca atau ukurannya melebihi 10 MB.',
            ]);
        }

        $entries = $this->zipEntries($contents);
        $workbook = $this->zipEntryContents($contents, $entries['xl/workbook.xml'] ?? null);
        $relationships = $this->zipEntryContents($contents, $entries['xl/_rels/workbook.xml.rels'] ?? null);
        $sheetPath = $this->firstSheetPath($workbook, $relationships);
        $sheet = $this->zipEntryContents($contents, $entries[$sheetPath] ?? null);
        $sharedStringsXml = $this->zipEntryContents($contents, $entries['xl/sharedStrings.xml'] ?? null);

        if ($sheet === null) {
            throw ValidationException::withMessages([
                'table_file' => 'File Excel tidak memiliki lembar kerja yang dapat dibaca.',
            ]);
        }

        $sharedStrings = $sharedStringsXml === null ? [] : $this->sharedStrings($sharedStringsXml);
        $document = $this->loadXml($sheet);
        $rows = $document->getElementsByTagNameNS('*', 'row');

        foreach ($rows as $row) {
            if (! $row instanceof DOMElement) {
                continue;
            }

            $columns = [];
            foreach ($row->getElementsByTagNameNS('*', 'c') as $cell) {
                if (! $cell instanceof DOMElement) {
                    continue;
                }

                $index = $this->columnIndex($cell->getAttribute('r'));
                $value = $cell->getAttribute('t') === 'inlineStr'
                    ? $this->elementText($cell, 't')
                    : $this->elementText($cell, 'v');

                if ($cell->getAttribute('t') === 's' && isset($sharedStrings[(int) $value])) {
                    $value = $sharedStrings[(int) $value];
                }

                $columns[$index] = $value;
            }

            if ($columns !== [] && collect($columns)->contains(fn (string $value): bool => trim($value) !== '')) {
                ksort($columns);
                $lastIndex = max(array_keys($columns));

                return array_map(fn (int $index): string => $columns[$index] ?? '', range(1, $lastIndex));
            }
        }

        return [];
    }

    private function zipEntries(string $contents): array
    {
        $endOffset = strrpos($contents, "PK\x05\x06");
        if ($endOffset === false || strlen($contents) - $endOffset < 22) {
            throw ValidationException::withMessages([
                'table_file' => 'File Excel tidak valid.',
            ]);
        }

        $end = unpack('Vsignature/vdisk/vdiskStart/ventriesDisk/ventriesTotal/VcentralSize/VcentralOffset/vcommentLength', substr($contents, $endOffset, 22));
        if ($end === false || $end['entriesTotal'] > 1000) {
            throw ValidationException::withMessages([
                'table_file' => 'Struktur file Excel tidak valid.',
            ]);
        }

        $entries = [];
        $offset = $end['centralOffset'];
        for ($entryNumber = 0; $entryNumber < $end['entriesTotal']; $entryNumber++) {
            $header = unpack('Vsignature/vversionMade/vversionNeeded/vflags/vmethod/vmtime/vmdate/Vcrc/Vcompressed/Vuncompressed/vnameLength/vextraLength/vcommentLength/vdiskStart/vinternal/Vexternal/VlocalOffset', substr($contents, $offset, 46));
            if ($header === false || $header['signature'] !== 0x02014b50) {
                throw ValidationException::withMessages([
                    'table_file' => 'Struktur file Excel tidak valid.',
                ]);
            }

            $name = substr($contents, $offset + 46, $header['nameLength']);
            $entries[$name] = $header;
            $offset += 46 + $header['nameLength'] + $header['extraLength'] + $header['commentLength'];
        }

        return $entries;
    }

    private function zipEntryContents(string $archive, ?array $entry): ?string
    {
        if ($entry === null) {
            return null;
        }

        if (($entry['flags'] & 1) !== 0 || $entry['uncompressed'] > self::MAX_FILE_SIZE) {
            throw ValidationException::withMessages([
                'table_file' => 'File Excel terenkripsi atau ukurannya tidak didukung.',
            ]);
        }

        $local = unpack('Vsignature/vversion/vflags/vmethod/vmtime/vmdate/Vcrc/Vcompressed/Vuncompressed/vnameLength/vextraLength', substr($archive, $entry['localOffset'], 30));
        if ($local === false || $local['signature'] !== 0x04034b50) {
            throw ValidationException::withMessages([
                'table_file' => 'Struktur file Excel tidak valid.',
            ]);
        }

        $dataOffset = $entry['localOffset'] + 30 + $local['nameLength'] + $local['extraLength'];
        if ($dataOffset + $entry['compressed'] > strlen($archive)) {
            throw ValidationException::withMessages([
                'table_file' => 'Struktur file Excel tidak valid.',
            ]);
        }

        $compressed = substr($archive, $dataOffset, $entry['compressed']);
        $contents = match ($entry['method']) {
            0 => $compressed,
            8 => gzinflate($compressed, self::MAX_FILE_SIZE),
            default => false,
        };

        if (! is_string($contents)
            || strlen($contents) !== $entry['uncompressed']
            || sprintf('%u', crc32($contents)) !== sprintf('%u', $entry['crc'])) {
            throw ValidationException::withMessages([
                'table_file' => 'Isi file Excel tidak dapat dibaca.',
            ]);
        }

        return $contents;
    }

    private function firstSheetPath(?string $workbookXml, ?string $relationshipsXml): string
    {
        if ($workbookXml === null || $relationshipsXml === null) {
            throw ValidationException::withMessages([
                'table_file' => 'Struktur file Excel tidak valid.',
            ]);
        }

        $workbook = $this->loadXml($workbookXml);
        $sheet = $workbook->getElementsByTagNameNS('*', 'sheet')->item(0);
        $relationshipId = $sheet instanceof DOMElement
            ? $sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id')
            : '';
        $relationships = $this->loadXml($relationshipsXml);

        foreach ($relationships->getElementsByTagNameNS('*', 'Relationship') as $relationship) {
            if (! $relationship instanceof DOMElement
                || $relationship->getAttribute('Id') !== $relationshipId) {
                continue;
            }

            $target = ltrim($relationship->getAttribute('Target'), '/');
            $path = str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
            $parts = [];
            foreach (explode('/', $path) as $part) {
                if ($part === '..') {
                    array_pop($parts);
                } elseif ($part !== '.') {
                    $parts[] = $part;
                }
            }

            return implode('/', $parts);
        }

        throw ValidationException::withMessages([
            'table_file' => 'Lembar pertama pada file Excel tidak dapat dibaca.',
        ]);
    }

    private function sharedStrings(string $xml): array
    {
        $strings = [];
        foreach ($this->loadXml($xml)->getElementsByTagNameNS('*', 'si') as $item) {
            $strings[] = $this->elementText($item, 't');
        }

        return $strings;
    }

    private function loadXml(string $xml): DOMDocument
    {
        $document = new DOMDocument();
        if (! $document->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS)) {
            throw ValidationException::withMessages([
                'table_file' => 'Struktur file Excel tidak valid.',
            ]);
        }

        return $document;
    }

    private function elementText(DOMElement $element, string $name): string
    {
        $text = '';
        foreach ($element->getElementsByTagNameNS('*', $name) as $child) {
            $text .= $child->textContent;
        }

        return $text;
    }

    private function columnIndex(string $cellReference): int
    {
        preg_match('/^[A-Z]+/i', $cellReference, $matches);
        $index = 0;
        foreach (str_split(strtoupper($matches[0] ?? 'A')) as $letter) {
            $index = ($index * 26) + ord($letter) - ord('A') + 1;
        }

        return $index;
    }
}

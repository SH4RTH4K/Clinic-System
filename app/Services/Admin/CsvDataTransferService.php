<?php

declare(strict_types=1);

namespace App\Services\Admin;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvDataTransferService
{
    public const MAX_IMPORT_ROWS = 5000;

    /**
     * Neutralize spreadsheet formula injection and coerce scalars to UTF-8 strings.
     */
    public function sanitizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        $str = (string) $value;
        $trimmedLeft = ltrim($str);

        if ($trimmedLeft === '') {
            return $str;
        }

        if (
            preg_match('/^\s*[=+@\t\r]/', $str) === 1
            || (str_starts_with($trimmedLeft, '-') && ! is_numeric(trim($str)))
        ) {
            return "'".$str;
        }

        return $str;
    }

    /**
     * Write a single CSV row after neutralizing formula-injection vectors.
     *
     * @param  resource  $handle
     * @param  array<int, mixed>  $cells
     */
    public function writeRow($handle, array $cells): void
    {
        $sanitized = array_map(fn (mixed $cell): string => $this->sanitizeCell($cell), $cells);
        fputcsv($handle, $sanitized);
    }

    /**
     * Stream a UTF-8 BOM CSV download with consistent headers and sanitization.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>|Closure  $rowsOrWriter
     */
    public function streamCsv(
        string $filename,
        array $headers,
        iterable|Closure $rowsOrWriter,
        bool $quoteFilename = true
    ): StreamedResponse {
        $disposition = $quoteFilename
            ? "attachment; filename=\"{$filename}\""
            : "attachment; filename={$filename}";

        return response()->stream(function () use ($headers, $rowsOrWriter): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for Microsoft Excel compatibility with Bengali text
            fwrite($handle, "\xEF\xBB\xBF");
            $this->writeRow($handle, $headers);

            if ($rowsOrWriter instanceof Closure) {
                $rowsOrWriter($handle, $this);
            } else {
                foreach ($rowsOrWriter as $row) {
                    if (is_array($row)) {
                        $this->writeRow($handle, $row);
                    }
                }
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => $disposition,
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ]);
    }

    /**
     * Stream a UTF-8 BOM CSV download with a continuous 1-based leading `SL` column.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public function streamNumberedCsv(
        string $filename,
        array $headers,
        iterable $rows,
        bool $quoteFilename = true
    ): StreamedResponse {
        return $this->streamCsv(
            $filename,
            ['SL', ...$headers],
            function ($handle, CsvDataTransferService $service) use ($rows): void {
                $serial = 1;

                foreach ($rows as $row) {
                    if (is_array($row)) {
                        $service->writeRow($handle, [$serial++, ...array_values($row)]);
                    }
                }
            },
            $quoteFilename
        );
    }

    /**
     * Parse an uploaded CSV, TXT, or JSON file into normalized associative rows.
     *
     * @param  array<string, list<string>>  $headerAliases  Normalized key => accepted raw header variants (lowercase, no _/-/spaces)
     * @param  list<string>  $requiredKeys
     * @param  list<string>  $jsonWrapperKeys
     * @return list<array<string, mixed>>
     */
    public function parseUploadedFile(
        UploadedFile $file,
        array $headerAliases,
        array $requiredKeys,
        array $jsonWrapperKeys = ['data'],
        int $maxRows = self::MAX_IMPORT_ROWS
    ): array {
        $extension = strtolower($file->getClientOriginalExtension());
        $isJson = $extension === 'json';

        $rows = $isJson
            ? $this->parseJson($file, $headerAliases, $jsonWrapperKeys)
            : $this->parseCsv($file, $headerAliases, $requiredKeys);

        if (count($rows) > $maxRows) {
            throw ValidationException::withMessages([
                'file' => "The file exceeds the maximum limit of {$maxRows} records per import.",
            ]);
        }

        return $rows;
    }

    /**
     * @param  array<string, list<string>>  $headerAliases
     * @param  list<string>  $requiredKeys
     * @return list<array<string, string>>
     */
    private function parseCsv(UploadedFile $file, array $headerAliases, array $requiredKeys): array
    {
        $content = file_get_contents($file->getRealPath());
        if ($content === false) {
            throw ValidationException::withMessages([
                'file' => 'Could not read the uploaded CSV file.',
            ]);
        }

        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new \RuntimeException('Failed to allocate temporary memory stream for CSV parsing.');
        }

        fwrite($stream, $content);
        rewind($stream);

        $firstLine = fgets($stream);
        rewind($stream);

        $delimiter = ',';
        if ($firstLine !== false) {
            $semicolonCount = substr_count($firstLine, ';');
            $commaCount = substr_count($firstLine, ',');
            $tabCount = substr_count($firstLine, "\t");

            if ($semicolonCount > $commaCount && $semicolonCount > $tabCount) {
                $delimiter = ';';
            } elseif ($tabCount > $commaCount && $tabCount > $semicolonCount) {
                $delimiter = "\t";
            }
        }

        $rawHeader = fgetcsv($stream, 0, $delimiter);
        if (! is_array($rawHeader) || $rawHeader === []) {
            fclose($stream);
            throw ValidationException::withMessages([
                'file' => 'The uploaded CSV file is empty or missing headers.',
            ]);
        }

        $normalizedHeaderMap = $this->mapHeaderIndexes($rawHeader, $headerAliases);

        foreach ($requiredKeys as $requiredKey) {
            if (! isset($normalizedHeaderMap[$requiredKey])) {
                fclose($stream);
                $missingLabels = implode(', ', $requiredKeys);
                throw ValidationException::withMessages([
                    'file' => "CSV file is missing required column(s): {$missingLabels}.",
                ]);
            }
        }

        $rows = [];
        while (($csvRow = fgetcsv($stream, 0, $delimiter)) !== false) {
            if ($csvRow === [null] || (count($csvRow) === 1 && trim((string) $csvRow[0]) === '')) {
                continue;
            }

            $mappedRow = [];
            foreach ($normalizedHeaderMap as $key => $colIndex) {
                $mappedRow[$key] = isset($csvRow[$colIndex]) ? trim((string) $csvRow[$colIndex]) : '';
            }

            $hasValue = false;
            foreach ($mappedRow as $val) {
                if ($val !== '') {
                    $hasValue = true;
                    break;
                }
            }

            if ($hasValue) {
                $rows[] = $mappedRow;
            }
        }

        fclose($stream);

        return $rows;
    }

    /**
     * @param  array<string, list<string>>  $headerAliases
     * @param  list<string>  $jsonWrapperKeys
     * @return list<array<string, mixed>>
     */
    private function parseJson(UploadedFile $file, array $headerAliases, array $jsonWrapperKeys): array
    {
        $content = file_get_contents($file->getRealPath());
        if ($content === false) {
            throw ValidationException::withMessages([
                'file' => 'Could not read the uploaded JSON file.',
            ]);
        }

        $decoded = json_decode($content, true);
        if (! is_array($decoded)) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded file is not a valid JSON array.',
            ]);
        }

        foreach ($jsonWrapperKeys as $wrapperKey) {
            if (isset($decoded[$wrapperKey]) && is_array($decoded[$wrapperKey])) {
                $decoded = $decoded[$wrapperKey];
                break;
            }
        }

        if (! array_is_list($decoded)) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded JSON must contain a list of records.',
            ]);
        }

        $reverseLookup = $this->buildReverseAliasLookup($headerAliases);
        $rows = [];

        foreach ($decoded as $item) {
            if (! is_array($item)) {
                continue;
            }

            $mapped = [];
            foreach ($item as $rawKey => $value) {
                $cleanKey = $this->cleanHeaderToken((string) $rawKey);
                $canonical = $reverseLookup[$cleanKey] ?? null;
                if ($canonical !== null && ! array_key_exists($canonical, $mapped)) {
                    $mapped[$canonical] = $value;
                }
            }

            if ($mapped !== []) {
                $rows[] = $mapped;
            }
        }

        return $rows;
    }

    /**
     * @param  array<int, string|null>  $header
     * @param  array<string, list<string>>  $headerAliases
     * @return array<string, int>
     */
    private function mapHeaderIndexes(array $header, array $headerAliases): array
    {
        $reverseLookup = $this->buildReverseAliasLookup($headerAliases);
        $map = [];

        foreach ($header as $index => $column) {
            if ($column === null) {
                continue;
            }

            $clean = $this->cleanHeaderToken((string) $column);
            $canonical = $reverseLookup[$clean] ?? null;
            if ($canonical !== null && ! isset($map[$canonical])) {
                $map[$canonical] = $index;
            }
        }

        return $map;
    }

    /**
     * @param  array<string, list<string>>  $headerAliases
     * @return array<string, string>
     */
    private function buildReverseAliasLookup(array $headerAliases): array
    {
        $lookup = [];
        foreach ($headerAliases as $canonicalKey => $aliases) {
            $lookup[$this->cleanHeaderToken($canonicalKey)] = $canonicalKey;
            foreach ($aliases as $alias) {
                $lookup[$this->cleanHeaderToken($alias)] = $canonicalKey;
            }
        }

        return $lookup;
    }

    private function cleanHeaderToken(string $raw): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower(trim($raw))) ?? '';
    }

    public function normalizeBoolean(mixed $value, bool $default = true): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === null || trim((string) $value) === '') {
            return $default;
        }

        $str = strtolower(trim((string) $value));

        if (in_array($str, ['1', 'true', 'yes', 'active', 'y', 'default'], true)) {
            return true;
        }

        if (in_array($str, ['0', 'false', 'no', 'inactive', 'n'], true)) {
            return false;
        }

        return $default;
    }

    public function nullableTrimmed(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * Generate a case-insensitive composite key for duplicate resolution.
     */
    public function compositeKey(string ...$parts): string
    {
        return implode('|', array_map(fn (string $p): string => mb_strtolower(trim($p)), $parts));
    }
}

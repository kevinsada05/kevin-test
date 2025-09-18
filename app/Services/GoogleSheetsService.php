<?php

namespace App\Services;

use Google\Client;
use Google\Exception;
use Google\Service\Sheets;

class GoogleSheetsService
{
    protected Sheets $service;

    /**
     * @throws Exception
     */
    public function __construct()
    {
        $client = new Client();
        $client->setApplicationName('SheetsSync');
        $client->setScopes([Sheets::SPREADSHEETS_READONLY]);
        $client->setAuthConfig(config('services.google.credentials_path'));
        $client->setAccessType('offline');
        $this->service = new Sheets($client);
    }

    public function fetchRows(string $spreadsheetId, string $tabTitle, string $range = 'A:ZZ', int $headerRow = 1): array
    {
        $fullRange = $tabTitle . '!' . $range;
        $result = $this->service->spreadsheets_values->get($spreadsheetId, $fullRange);
        $values = $result->getValues() ?: [];
        if (!$values) return [];
        $headers = [];
        $out = [];
        foreach ($values as $i => $row) {
            if ($i + 1 === $headerRow) {
                $headers = array_map(fn($h) => trim((string)$h), $row);
                continue;
            }
            if (!$headers) continue;
            $assoc = [];
            foreach ($headers as $idx => $h) {
                $assoc[$h] = $row[$idx] ?? null;
            }
            $out[] = $assoc;
        }
        return $out;
    }
}

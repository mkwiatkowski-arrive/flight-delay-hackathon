<?php

class FlightData
{
    private array $delayStats = [];
    private array $airports = [];

    public function __construct(string $csvPath)
    {
        $this->loadAndProcessCsv($csvPath);
    }

    private function loadAndProcessCsv(string $csvPath): void
    {
        if (!file_exists($csvPath)) {
            throw new Exception("CSV file not found: {$csvPath}");
        }

        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            throw new Exception("Failed to open CSV file: {$csvPath}");
        }

        $headers = fgetcsv($handle, 0, ',', '"', '');
        if ($headers === false) {
            fclose($handle);
            throw new Exception("Failed to read CSV headers");
        }

        // Process CSV line by line without storing all data in memory
        while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if (count($row) !== count($headers)) {
                continue; // Skip malformed rows
            }

            $flight = array_combine($headers, $row);
            if ($flight === false) {
                continue;
            }

            $day = $flight['DayOfWeek'] ?? null;
            $airport = $flight['DestAirportName'] ?? null;
            $arrDel15 = $flight['ArrDel15'] ?? null;

            // Calculate delay stats on the fly
            if ($day && $airport && $arrDel15 !== null && $arrDel15 !== '') {
                $key = "{$day}_{$airport}";
                if (!isset($this->delayStats[$key])) {
                    $this->delayStats[$key] = [
                        'day_of_week' => (int)$day,
                        'airport' => $airport,
                        'total' => 0,
                        'delayed' => 0
                    ];
                }
                $this->delayStats[$key]['total']++;
                // ArrDel15 is 1 if delay is 15+ minutes, 0 otherwise
                if ($arrDel15 == 1) {
                    $this->delayStats[$key]['delayed']++;
                }

                // Track unique airports using array keys for better performance
                if ($airport && !isset($this->airports[$airport])) {
                    $this->airports[$airport] = true;
                }
            }
        }

        fclose($handle);
    }

    public function getDelayProbability(string $day, string $airport): float
    {
        $key = "{$day}_{$airport}";
        if (!isset($this->delayStats[$key]) || $this->delayStats[$key]['total'] === 0) {
            return 0;
        }
        return ($this->delayStats[$key]['delayed'] / $this->delayStats[$key]['total']) * 100;
    }

    public function getAirports(): array
    {
        return array_keys($this->airports);
    }

    public function exportJson(string $outputPath): void
    {
        $result = @file_put_contents($outputPath, json_encode($this->delayStats, JSON_PRETTY_PRINT));
        if ($result === false) {
            throw new Exception("Failed to write JSON file: {$outputPath}");
        }
    }
}

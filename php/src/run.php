<?php

// Increase memory limit as a safety measure
ini_set('memory_limit', '256M');

require_once __DIR__ . '/load.php';

try {
    // Path to the flights CSV file
    $csvPath = __DIR__ . '/../data/flights.csv';

    echo "Starting flight data processing...\n";
    $startMemory = memory_get_usage(true);

    // Initialize FlightData and load CSV
    $flightData = new FlightData($csvPath);

    $endMemory = memory_get_usage(true);
    $memoryUsed = ($endMemory - $startMemory) / 1024 / 1024;
    echo "Memory used: " . round($memoryUsed, 2) . " MB\n\n";

    // Get all airports
    $airports = $flightData->getAirports();
    echo "Total airports found: " . count($airports) . "\n";
    echo "Sample airports: " . implode(', ', array_slice($airports, 0, 10)) . "...\n\n";

    // Example: Get delay probability for Monday at first airport
    if (count($airports) > 0) {
        $sampleAirport = $airports[0];
        $probability = $flightData->getDelayProbability('1', $sampleAirport);
        echo "Delay probability for Monday at {$sampleAirport}: " . round($probability, 2) . "%\n\n";
    }

    // Export statistics to JSON
    $outputPath = __DIR__ . '/../data/delay_stats.json';
    $flightData->exportJson($outputPath);
    echo "Delay statistics exported to: {$outputPath}\n";

    $peakMemory = memory_get_peak_usage(true) / 1024 / 1024;
    echo "Peak memory usage: " . round($peakMemory, 2) . " MB\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}


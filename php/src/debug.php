<?php

// Debug script to check CSV structure
$csvPath = __DIR__ . '/../data/flights.csv';

if (!file_exists($csvPath)) {
    die("CSV file not found: {$csvPath}\n");
}

$handle = fopen($csvPath, 'r');
$headers = fgetcsv($handle, 0, ',', '"', '');

echo "CSV Headers:\n";
print_r($headers);
echo "\n";

// Read first data row
$firstRow = fgetcsv($handle, 0, ',', '"', '');
if ($firstRow) {
    $flight = array_combine($headers, $firstRow);
    echo "First flight record:\n";
    print_r($flight);
    echo "\n";

    echo "DayOfWeek: " . ($flight['DayOfWeek'] ?? 'NOT FOUND') . "\n";
    echo "Dest: " . ($flight['Dest'] ?? 'NOT FOUND') . "\n";
    echo "DestAirportName: " . ($flight['DestAirportName'] ?? 'NOT FOUND') . "\n";
    echo "ArrDelay: " . ($flight['ArrDelay'] ?? 'NOT FOUND') . "\n";
    echo "ArrDel15: " . ($flight['ArrDel15'] ?? 'NOT FOUND') . "\n";
}

// Count total rows
$count = 1; // Already read first row
while (fgetcsv($handle, 0, ',', '"', '') !== false) {
    $count++;
}

echo "\nTotal data rows: {$count}\n";

fclose($handle);


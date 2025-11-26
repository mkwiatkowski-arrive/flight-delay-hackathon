<?php

/**
 * Example usage of the FlightDelayAPI class
 *
 * This script demonstrates how to use the API to query flight delay statistics
 */

require_once __DIR__ . '/load.php';
require_once __DIR__ . '/api.php';

try {
    // Initialize the API with the delay statistics file
    $jsonPath = __DIR__ . '/../data/delay_stats.json';
    $api = new FlightDelayAPI($jsonPath);

    echo "===========================================\n";
    echo "Flight Delay Statistics API - Demo\n";
    echo "===========================================\n\n";

    // Get summary statistics
    echo "📊 Summary Statistics:\n";
    echo "-------------------------------------------\n";
    $summary = $api->getSummary();
    echo "Total Airports: " . $summary['total_airports'] . "\n";
    echo "Total Flights: " . number_format($summary['total_flights']) . "\n";
    echo "Total Delayed: " . number_format($summary['total_delayed']) . "\n";
    echo "Overall Delay Probability: " . $summary['overall_delay_probability'] . "%\n";
    echo "Data Points: " . number_format($summary['data_points']) . "\n\n";

    // Get list of airports
    echo "✈️  Available Airports:\n";
    echo "-------------------------------------------\n";
    $airports = $api->getAirports();
    echo "Total: " . count($airports) . " airports\n";
    echo "First 10 airports:\n";
    foreach (array_slice($airports, 0, 10) as $airport) {
        echo "  • {$airport}\n";
    }
    echo "\n";

    // Query delay chance for specific airport and day
    if (count($airports) > 0) {
        $sampleAirport = $airports[0];
        echo "🔍 Delay Analysis for: {$sampleAirport}\n";
        echo "-------------------------------------------\n";

        $dayNames = ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

        for ($day = 1; $day <= 7; $day++) {
            $result = $api->getDelayChance($day, $sampleAirport);

            if ($result['total_flights'] > 0) {
                echo sprintf(
                    "%s (Day %d): %.2f%% chance (Confidence: %.2f%%, Flights: %d)\n",
                    $dayNames[$day],
                    $day,
                    $result['probability'],
                    $result['confidence'],
                    $result['total_flights']
                );
            } else {
                echo sprintf(
                    "%s (Day %d): No data available\n",
                    $dayNames[$day],
                    $day
                );
            }
        }
        echo "\n";

        // Show weekly stats as structured data
        echo "📅 Weekly Statistics (JSON format):\n";
        echo "-------------------------------------------\n";
        $weeklyStats = $api->getAirportWeeklyStats($sampleAirport);
        echo json_encode($weeklyStats, JSON_PRETTY_PRINT) . "\n\n";
    }

    // Show stats for a specific day across all airports
    echo "📆 Monday (Day 1) Statistics - Top 5 Airports:\n";
    echo "-------------------------------------------\n";
    $mondayStats = $api->getDayStats(1);

    // Sort by probability (highest first)
    uasort($mondayStats, function($a, $b) {
        return $b['probability'] <=> $a['probability'];
    });

    $count = 0;
    foreach ($mondayStats as $airport => $stats) {
        if ($count++ >= 5) break;

        echo sprintf(
            "%s: %.2f%% (Confidence: %.2f%%, %d flights)\n",
            $airport,
            $stats['probability'],
            $stats['confidence'],
            $stats['total_flights']
        );
    }
    echo "\n";

    // Example API response format
    echo "🌐 Example API Response Format:\n";
    echo "-------------------------------------------\n";
    if (count($airports) > 0) {
        $apiResponse = [
            'success' => true,
            'data' => $api->getDelayChance(1, $airports[0]),
            'airport' => $airports[0],
            'day_of_week' => 1,
            'day_name' => 'Monday'
        ];
        echo json_encode($apiResponse, JSON_PRETTY_PRINT) . "\n\n";
    }

    // Get airports with IDs (for API responses)
    echo "🆔 Airports with IDs (first 5):\n";
    echo "-------------------------------------------\n";
    $airportsWithIds = $api->getAirportsWithIds();
    foreach (array_slice($airportsWithIds, 0, 5) as $airport) {
        echo sprintf("ID: %d - %s\n", $airport['id'], $airport['name']);
    }
    echo "\n";

    echo "===========================================\n";
    echo "Demo completed successfully!\n";
    echo "===========================================\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}


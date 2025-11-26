<?php

/**
 * FlightDelayAPI - API class for querying flight delay statistics
 *
 * This class loads delay statistics from a JSON file and provides methods
 * to query the probability of flight delays for specific airports and days.
 * It also provides a list of all available airports.
 */
class FlightDelayAPI
{
    private array $delayStats = [];
    private array $airports = [];

    /**
     * Constructor - loads delay statistics from JSON file
     *
     * @param string $jsonPath Path to the delay_stats.json file
     * @throws Exception if file doesn't exist or JSON is invalid
     */
    public function __construct(string $jsonPath)
    {
        $this->loadDelayStats($jsonPath);
    }

    /**
     * Load delay statistics from JSON file
     *
     * @param string $jsonPath Path to the JSON file
     * @throws Exception if file loading or parsing fails
     */
    private function loadDelayStats(string $jsonPath): void
    {
        if (!file_exists($jsonPath)) {
            throw new Exception("Delay statistics file not found: {$jsonPath}");
        }

        $jsonContent = file_get_contents($jsonPath);
        if ($jsonContent === false) {
            throw new Exception("Failed to read delay statistics file: {$jsonPath}");
        }

        $this->delayStats = json_decode($jsonContent, true);
        if ($this->delayStats === null) {
            throw new Exception("Invalid JSON in delay statistics file: {$jsonPath}");
        }

        // Extract unique airports from the data
        $this->extractAirports();
    }

    /**
     * Extract unique airports from delay statistics
     */
    private function extractAirports(): void
    {
        $airportMap = [];

        foreach ($this->delayStats as $key => $stats) {
            $airport = $stats['airport'] ?? null;
            if ($airport && !isset($airportMap[$airport])) {
                $airportMap[$airport] = true;
            }
        }

        $this->airports = array_keys($airportMap);
        sort($this->airports); // Sort alphabetically
    }

    /**
     * Get delay probability for a specific airport and day of week
     *
     * @param int $dayOfWeek Day of week (1-7, where 1=Monday, 7=Sunday)
     * @param string $airport Airport name
     * @return array Array containing 'probability' (0-100) and 'confidence' (0-100)
     */
    public function getDelayChance(int $dayOfWeek, string $airport): array
    {
        // Validate day of week
        if ($dayOfWeek < 1 || $dayOfWeek > 7) {
            throw new InvalidArgumentException("Day of week must be between 1 and 7");
        }

        $key = "{$dayOfWeek}_{$airport}";

        if (!isset($this->delayStats[$key])) {
            return [
                'probability' => 0.0,
                'confidence' => 0.0,
                'total_flights' => 0,
                'delayed_flights' => 0
            ];
        }

        $stats = $this->delayStats[$key];
        $total = $stats['total'] ?? 0;
        $delayed = $stats['delayed'] ?? 0;

        if ($total === 0) {
            return [
                'probability' => 0.0,
                'confidence' => 0.0,
                'total_flights' => 0,
                'delayed_flights' => 0
            ];
        }

        // Calculate probability percentage
        $probability = ($delayed / $total) * 100;

        // Calculate confidence based on sample size
        // More flights = higher confidence
        // Using a simple logarithmic scale: confidence approaches 100% as sample size increases
        $confidence = min(100, (log10($total + 1) / log10(1000)) * 100);

        return [
            'probability' => round($probability, 2),
            'confidence' => round($confidence, 2),
            'total_flights' => $total,
            'delayed_flights' => $delayed
        ];
    }

    /**
     * Get list of all airports sorted alphabetically
     *
     * @return array Array of airport names
     */
    public function getAirports(): array
    {
        return $this->airports;
    }

    /**
     * Get list of airports with their IDs (for API responses)
     *
     * @return array Array of airport objects with 'id' and 'name' fields
     */
    public function getAirportsWithIds(): array
    {
        $result = [];
        foreach ($this->airports as $index => $airport) {
            $result[] = [
                'id' => $index + 1,
                'name' => $airport
            ];
        }
        return $result;
    }

    /**
     * Get delay statistics for all days of week for a specific airport
     *
     * @param string $airport Airport name
     * @return array Array of statistics for each day of the week
     */
    public function getAirportWeeklyStats(string $airport): array
    {
        $weeklyStats = [];

        for ($day = 1; $day <= 7; $day++) {
            $weeklyStats[$day] = $this->getDelayChance($day, $airport);
        }

        return $weeklyStats;
    }

    /**
     * Get all statistics for a specific day of week across all airports
     *
     * @param int $dayOfWeek Day of week (1-7)
     * @return array Array of statistics for each airport on that day
     */
    public function getDayStats(int $dayOfWeek): array
    {
        if ($dayOfWeek < 1 || $dayOfWeek > 7) {
            throw new InvalidArgumentException("Day of week must be between 1 and 7");
        }

        $dayStats = [];

        foreach ($this->airports as $airport) {
            $stats = $this->getDelayChance($dayOfWeek, $airport);
            if ($stats['total_flights'] > 0) {
                $dayStats[$airport] = $stats;
            }
        }

        return $dayStats;
    }

    /**
     * Get summary statistics across all data
     *
     * @return array Summary statistics including total flights, airports, etc.
     */
    public function getSummary(): array
    {
        $totalFlights = 0;
        $totalDelayed = 0;

        foreach ($this->delayStats as $stats) {
            $totalFlights += $stats['total'] ?? 0;
            $totalDelayed += $stats['delayed'] ?? 0;
        }

        $overallProbability = $totalFlights > 0 ? ($totalDelayed / $totalFlights) * 100 : 0;

        return [
            'total_airports' => count($this->airports),
            'total_flights' => $totalFlights,
            'total_delayed' => $totalDelayed,
            'overall_delay_probability' => round($overallProbability, 2),
            'data_points' => count($this->delayStats)
        ];
    }
}


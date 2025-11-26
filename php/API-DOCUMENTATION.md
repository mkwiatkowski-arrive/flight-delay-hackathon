# FlightDelayAPI - Documentation

## Overview

The `FlightDelayAPI` class provides a simple PHP interface for querying flight delay statistics. It loads data from the `delay_stats.json` file and offers methods to retrieve delay probabilities, airport lists, and statistical summaries.

## Installation

The API is located at `php/src/api.php`. Simply include it in your project:

```php
require_once __DIR__ . '/api.php';
```

## Quick Start

```php
// Initialize the API with your delay statistics file
$api = new FlightDelayAPI(__DIR__ . '/../data/delay_stats.json');

// Get delay chance for a specific airport on Monday (day 1)
$result = $api->getDelayChance(1, 'LAX International');

echo "Probability: " . $result['probability'] . "%\n";
echo "Confidence: " . $result['confidence'] . "%\n";
echo "Total Flights: " . $result['total_flights'] . "\n";
echo "Delayed Flights: " . $result['delayed_flights'] . "\n";
```

## API Methods

### `__construct(string $jsonPath)`

Initializes the API by loading delay statistics from a JSON file.

**Parameters:**
- `$jsonPath` - Path to the delay_stats.json file

**Throws:**
- `Exception` if file doesn't exist or contains invalid JSON

**Example:**
```php
$api = new FlightDelayAPI(__DIR__ . '/../data/delay_stats.json');
```

---

### `getDelayChance(int $dayOfWeek, string $airport): array`

Gets the delay probability for a specific airport on a given day of the week.

**Parameters:**
- `$dayOfWeek` - Integer 1-7 (1=Monday, 7=Sunday)
- `$airport` - Airport name (must match exactly)

**Returns:**
Array with the following keys:
- `probability` (float) - Percentage chance of delay (0-100)
- `confidence` (float) - Confidence level based on sample size (0-100)
- `total_flights` (int) - Total number of flights in dataset
- `delayed_flights` (int) - Number of delayed flights

**Throws:**
- `InvalidArgumentException` if day of week is not between 1 and 7

**Example:**
```php
$result = $api->getDelayChance(1, 'LAX International');
// Returns:
// [
//     'probability' => 25.0,
//     'confidence' => 85.5,
//     'total_flights' => 100,
//     'delayed_flights' => 25
// ]
```

---

### `getAirports(): array`

Gets a list of all available airports, sorted alphabetically.

**Returns:**
Array of airport name strings

**Example:**
```php
$airports = $api->getAirports();
// Returns: ['JFK International', 'LAX International', 'ORD International', ...]
```

---

### `getAirportsWithIds(): array`

Gets a list of airports with sequential IDs, suitable for API responses.

**Returns:**
Array of objects with `id` and `name` fields

**Example:**
```php
$airports = $api->getAirportsWithIds();
// Returns:
// [
//     ['id' => 1, 'name' => 'JFK International'],
//     ['id' => 2, 'name' => 'LAX International'],
//     ...
// ]
```

---

### `getAirportWeeklyStats(string $airport): array`

Gets delay statistics for all 7 days of the week for a specific airport.

**Parameters:**
- `$airport` - Airport name

**Returns:**
Array indexed by day (1-7), each containing the result from `getDelayChance()`

**Example:**
```php
$weeklyStats = $api->getAirportWeeklyStats('LAX International');
// Returns:
// [
//     1 => ['probability' => 25.0, 'confidence' => 85.5, ...],
//     2 => ['probability' => 20.0, 'confidence' => 82.3, ...],
//     ...
//     7 => ['probability' => 0.0, 'confidence' => 0.0, ...]
// ]
```

---

### `getDayStats(int $dayOfWeek): array`

Gets delay statistics for all airports on a specific day of the week.

**Parameters:**
- `$dayOfWeek` - Integer 1-7 (1=Monday, 7=Sunday)

**Returns:**
Array indexed by airport name, containing delay statistics

**Throws:**
- `InvalidArgumentException` if day of week is not between 1 and 7

**Example:**
```php
$mondayStats = $api->getDayStats(1);
// Returns:
// [
//     'LAX International' => ['probability' => 25.0, ...],
//     'ORD International' => ['probability' => 30.0, ...],
//     ...
// ]
```

---

### `getSummary(): array`

Gets overall summary statistics across all data.

**Returns:**
Array with the following keys:
- `total_airports` (int) - Number of unique airports
- `total_flights` (int) - Total flights across all data
- `total_delayed` (int) - Total delayed flights
- `overall_delay_probability` (float) - Overall delay percentage
- `data_points` (int) - Number of day/airport combinations

**Example:**
```php
$summary = $api->getSummary();
// Returns:
// [
//     'total_airports' => 50,
//     'total_flights' => 100000,
//     'total_delayed' => 25000,
//     'overall_delay_probability' => 25.0,
//     'data_points' => 350
// ]
```

## Day of Week Reference

The API uses integer values 1-7 to represent days of the week:

| Value | Day       |
|-------|-----------|
| 1     | Monday    |
| 2     | Tuesday   |
| 3     | Wednesday |
| 4     | Thursday  |
| 5     | Friday    |
| 6     | Saturday  |
| 7     | Sunday    |

## Confidence Calculation

The confidence score is calculated based on the sample size (number of flights):
- Uses a logarithmic scale
- More flights = higher confidence
- Approaches 100% as sample size increases
- Formula: `min(100, (log10(total + 1) / log10(1000)) * 100)`

## Error Handling

The API throws exceptions for error conditions:

- `Exception` - File not found or invalid JSON during construction
- `InvalidArgumentException` - Invalid day of week parameter (not 1-7)

Always wrap API calls in try-catch blocks:

```php
try {
    $api = new FlightDelayAPI($jsonPath);
    $result = $api->getDelayChance(1, 'LAX International');
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
```

## Running the Demo

To see the API in action, run the demo script:

```bash
cd php
docker compose run --rm php php src/api-demo.php
```

## Running Tests

Comprehensive unit tests are available in `tests/FlightDelayAPITest.php`:

```bash
cd php
docker compose run --rm php ./vendor/bin/phpunit tests/FlightDelayAPITest.php --testdox
```

## Example Use Cases

### Web API Endpoint

```php
// api-endpoint.php
header('Content-Type: application/json');

$day = $_GET['day'] ?? null;
$airport = $_GET['airport'] ?? null;

if (!$day || !$airport) {
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

try {
    $api = new FlightDelayAPI(__DIR__ . '/data/delay_stats.json');
    $result = $api->getDelayChance((int)$day, $airport);
    
    echo json_encode([
        'success' => true,
        'data' => $result,
        'day' => (int)$day,
        'airport' => $airport
    ]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
```

### Finding Worst Days

```php
$api = new FlightDelayAPI(__DIR__ . '/data/delay_stats.json');
$airport = 'LAX International';
$weeklyStats = $api->getAirportWeeklyStats($airport);

// Find the day with highest delay probability
$worstDay = null;
$highestProb = 0;

foreach ($weeklyStats as $day => $stats) {
    if ($stats['probability'] > $highestProb) {
        $highestProb = $stats['probability'];
        $worstDay = $day;
    }
}

echo "Worst day for {$airport}: Day {$worstDay} ({$highestProb}%)";
```

### Comparing Airports

```php
$api = new FlightDelayAPI(__DIR__ . '/data/delay_stats.json');
$dayOfWeek = 1; // Monday

$dayStats = $api->getDayStats($dayOfWeek);

// Sort by probability
uasort($dayStats, function($a, $b) {
    return $b['probability'] <=> $a['probability'];
});

echo "Airports with highest delays on Monday:\n";
$count = 0;
foreach ($dayStats as $airport => $stats) {
    if ($count++ >= 5) break;
    echo "{$airport}: {$stats['probability']}%\n";
}
```

## Data Requirements

The API expects `delay_stats.json` to have the following structure:

```json
{
    "1_LAX International": {
        "day_of_week": 1,
        "airport": "LAX International",
        "total": 100,
        "delayed": 25
    }
}
```

Each key is formatted as `{day_of_week}_{airport}`, and each entry must contain:
- `day_of_week` - Integer 1-7
- `airport` - Airport name string
- `total` - Total number of flights
- `delayed` - Number of delayed flights

## Performance Notes

- Data is loaded once during construction and cached in memory
- All queries are O(1) lookups using array keys
- Memory efficient - only stores aggregated statistics, not individual flights
- Suitable for handling large datasets with many airports and days

## Contributing

When extending the API, please:
1. Add comprehensive PHPUnit tests
2. Update this documentation
3. Follow existing code style and naming conventions
4. Ensure backward compatibility


# FlightData Unit Tests

## Setup

1. Install dependencies using Composer:
```bash
cd php
composer install
```

## Running Tests

### Run all tests:
```bash
composer exec phpunit
```

Or directly:
```bash
./vendor/bin/phpunit
```

### Run tests with coverage report:
```bash
./vendor/bin/phpunit --coverage-html coverage
```

Then open `coverage/index.html` in your browser to see the coverage report.

### Run specific test:
```bash
./vendor/bin/phpunit --filter testGetDelayProbabilityCalculatesCorrectly
```

### Run tests with verbose output:
```bash
./vendor/bin/phpunit --verbose
```

## Test Coverage

The test suite includes:

### Core Functionality Tests
- ✅ Constructor loads data successfully
- ✅ Constructor throws exception for missing files
- ✅ Get unique airports from dataset
- ✅ Calculate delay probability correctly for different days and airports
- ✅ Return zero probability for non-existent combinations
- ✅ Export statistics to JSON file

### Data Validation Tests
- ✅ Handle malformed CSV rows gracefully
- ✅ Handle empty delay values
- ✅ Process zero delays correctly
- ✅ Process 100% delays correctly

### Performance Tests
- ✅ Memory efficiency (ensures line-by-line processing)

### Error Handling Tests
- ✅ Invalid file paths
- ✅ Invalid JSON output paths
- ✅ Missing columns

## Test Data

The test suite uses a fixture CSV file located at `tests/fixtures/test_flights.csv` with sample flight data including:
- 8 flights total
- 2 unique destination airports (LAX International, ORD International)
- 3 different days of the week (1, 2, 3)
- Mix of delayed and on-time flights

## Test Structure

```
php/
├── composer.json          # Composer configuration with PHPUnit dependency
├── phpunit.xml           # PHPUnit configuration
├── src/
│   └── load.php          # FlightData class
└── tests/
    ├── FlightDataTest.php    # Main test suite
    └── fixtures/
        └── test_flights.csv  # Test data
```

## Continuous Integration

To integrate with CI/CD pipelines, add this to your workflow:

```yaml
- name: Install dependencies
  run: composer install
  
- name: Run tests
  run: ./vendor/bin/phpunit
```


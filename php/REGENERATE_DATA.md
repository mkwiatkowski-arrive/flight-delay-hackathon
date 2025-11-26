# Regenerating Delay Statistics

## Changes Made

The `FlightData` class has been updated to include weekday information in the exported JSON file. Each entry now contains:

- `day_of_week`: Integer (1-7) representing the day of the week
- `airport`: Airport name string
- `total`: Total number of flights
- `delayed`: Number of delayed flights

## New JSON Structure

Previously:
```json
{
    "1_John F. Kennedy International": {
        "total": 876,
        "delayed": 236
    }
}
```

Now includes weekday information:
```json
{
    "1_John F. Kennedy International": {
        "day_of_week": 1,
        "airport": "John F. Kennedy International",
        "total": 876,
        "delayed": 236
    }
}
```

## How to Regenerate delay_stats.json

Run the following command from the `php` directory:

```bash
docker compose run --rm php php src/run.php
```

This will:
1. Load the flight data from `data/flights.csv`
2. Process it using the updated `FlightData` class
3. Export the new JSON format to `data/delay_stats.json`

## Why This Change?

Including the weekday information in each entry makes it easier to:
- Compute delay probability per weekday without parsing the key
- Filter and analyze data by specific days
- Build APIs that return data filtered by weekday
- Improve data clarity and usability


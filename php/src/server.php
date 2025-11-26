<?php

/**
 * HTTP Server Entry Point for Flight Delay API
 *
 * Provides two endpoints:
 * 1. GET /delay-chance?airport={airport}&weekday={1-7}
 * 2. GET /airports
 */

// Set JSON content type for all responses
header('Content-Type: application/json');

// Enable CORS if needed
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// Load required classes
require_once __DIR__ . '/load.php';
require_once __DIR__ . '/api.php';

// Get the request path and method
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Parse the path (remove query string)
$parsedUrl = parse_url($requestUri);
$path = $parsedUrl['path'] ?? '/';

// Remove any base path if running in subdirectory
// Extract just the endpoint part
$pathParts = explode('/', trim($path, '/'));
$endpoint = end($pathParts);

// Only allow GET requests
if ($requestMethod !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'error' => 'Method Not Allowed',
        'message' => 'Only GET requests are supported'
    ]);
    exit;
}

try {
    // Initialize the API
    $jsonPath = __DIR__ . '/../data/delay_stats.json';
    $api = new FlightDelayAPI($jsonPath);

    // Route the request
    switch ($endpoint) {
        case 'delay-chance':
            handleDelayChance($api);
            break;

        case 'airports':
            handleAirports($api);
            break;

        case 'server.php':
        case '':
            // Root endpoint - show API documentation
            handleRoot();
            break;

        default:
            // 404 Not Found
            http_response_code(404);
            echo json_encode([
                'error' => 'Not Found',
                'message' => 'The requested endpoint does not exist',
                'available_endpoints' => [
                    '/delay-chance?airport={airport}&weekday={1-7}',
                    '/airports'
                ]
            ]);
            break;
    }
} catch (Exception $e) {
    // Internal server error
    http_response_code(500);
    echo json_encode([
        'error' => 'Internal Server Error',
        'message' => $e->getMessage()
    ]);
}

/**
 * Handle /delay-chance endpoint
 *
 * @param FlightDelayAPI $api The API instance
 */
function handleDelayChance(FlightDelayAPI $api): void
{
    // Get and validate parameters
    $airport = $_GET['airport'] ?? null;
    $weekday = $_GET['weekday'] ?? null;

    // Validate required parameters
    if ($airport === null || $airport === '') {
        http_response_code(400);
        echo json_encode([
            'error' => 'Bad Request',
            'message' => 'Missing required parameter: airport'
        ]);
        return;
    }

    if ($weekday === null || $weekday === '') {
        http_response_code(400);
        echo json_encode([
            'error' => 'Bad Request',
            'message' => 'Missing required parameter: weekday'
        ]);
        return;
    }

    // Sanitize airport parameter
    $airport = trim($airport);
    $airport = htmlspecialchars($airport, ENT_QUOTES, 'UTF-8');

    // Validate and sanitize weekday parameter
    if (!is_numeric($weekday)) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Bad Request',
            'message' => 'Parameter weekday must be a number between 1 and 7'
        ]);
        return;
    }

    $weekday = (int)$weekday;

    // Validate weekday range
    if ($weekday < 1 || $weekday > 7) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Bad Request',
            'message' => 'Parameter weekday must be between 1 and 7 (1=Monday, 7=Sunday)'
        ]);
        return;
    }

    try {
        // Get delay chance from API
        $result = $api->getDelayChance($weekday, $airport);

        // Map weekday number to name
        $dayNames = ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

        // Return successful response
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'airport' => $airport,
            'weekday' => $weekday,
            'day_name' => $dayNames[$weekday],
            'delay_chance' => $result['probability'],
            'confidence' => $result['confidence'],
            'data' => [
                'total_flights' => $result['total_flights'],
                'delayed_flights' => $result['delayed_flights']
            ]
        ], JSON_PRETTY_PRINT);

    } catch (InvalidArgumentException $e) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Bad Request',
            'message' => $e->getMessage()
        ]);
    }
}

/**
 * Handle /airports endpoint
 *
 * @param FlightDelayAPI $api The API instance
 */
function handleAirports(FlightDelayAPI $api): void
{
    try {
        // Get airports list from API
        $airports = $api->getAirports();

        // Return successful response
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'count' => count($airports),
            'airports' => $airports
        ], JSON_PRETTY_PRINT);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Internal Server Error',
            'message' => $e->getMessage()
        ]);
    }
}

/**
 * Handle root endpoint - show API documentation
 */
function handleRoot(): void
{
    http_response_code(200);
    echo json_encode([
        'name' => 'Flight Delay API',
        'version' => '1.0.0',
        'description' => 'API for querying flight delay statistics',
        'endpoints' => [
            [
                'path' => '/delay-chance',
                'method' => 'GET',
                'description' => 'Get delay probability for a specific airport and weekday',
                'parameters' => [
                    'airport' => 'Airport name (required, string)',
                    'weekday' => 'Day of week (required, integer 1-7, where 1=Monday, 7=Sunday)'
                ],
                'example' => '/delay-chance?airport=LAX International&weekday=1'
            ],
            [
                'path' => '/airports',
                'method' => 'GET',
                'description' => 'Get list of all airports sorted alphabetically',
                'parameters' => [],
                'example' => '/airports'
            ]
        ],
        'weekday_reference' => [
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
            7 => 'Sunday'
        ]
    ], JSON_PRETTY_PRINT);
}


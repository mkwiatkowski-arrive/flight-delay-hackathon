<?php

namespace Tests;

use PHPUnit\Framework\TestCase;

class FlightDataTest extends TestCase
{
    private string $testCsvPath;
    private string $testJsonOutputPath;

    protected function setUp(): void
    {
        $this->testCsvPath = __DIR__ . '/fixtures/test_flights.csv';
        $this->testJsonOutputPath = __DIR__ . '/fixtures/test_output.json';

        // Clean up any existing test output
        if (file_exists($this->testJsonOutputPath)) {
            unlink($this->testJsonOutputPath);
        }
    }

    protected function tearDown(): void
    {
        // Clean up test output file after each test
        if (file_exists($this->testJsonOutputPath)) {
            unlink($this->testJsonOutputPath);
        }
    }

    public function testConstructorLoadsDataSuccessfully(): void
    {
        $flightData = new \FlightData($this->testCsvPath);
        $this->assertInstanceOf(\FlightData::class, $flightData);
    }

    public function testConstructorThrowsExceptionForMissingFile(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('CSV file not found');

        new \FlightData('/path/to/nonexistent/file.csv');
    }

    public function testGetAirportsReturnsUniqueAirports(): void
    {
        $flightData = new \FlightData($this->testCsvPath);
        $airports = $flightData->getAirports();

        $this->assertIsArray($airports);
        $this->assertCount(2, $airports);
        $this->assertContains('LAX International', $airports);
        $this->assertContains('ORD International', $airports);
    }

    public function testGetDelayProbabilityCalculatesCorrectly(): void
    {
        $flightData = new \FlightData($this->testCsvPath);

        // Day 1 (Monday), LAX International: 4 flights total, 2 delayed
        // Expected: (2/4) * 100 = 50%
        $probability = $flightData->getDelayProbability('1', 'LAX International');
        $this->assertEquals(50.0, $probability);
    }

    public function testGetDelayProbabilityForDayTwo(): void
    {
        $flightData = new \FlightData($this->testCsvPath);

        // Day 2 (Tuesday), LAX International: 2 flights total, 1 delayed
        // Expected: (1/2) * 100 = 50%
        $probability = $flightData->getDelayProbability('2', 'LAX International');
        $this->assertEquals(50.0, $probability);
    }

    public function testGetDelayProbabilityForDayThree(): void
    {
        $flightData = new \FlightData($this->testCsvPath);

        // Day 3 (Wednesday), ORD International: 2 flights total, 1 delayed
        // Expected: (1/2) * 100 = 50%
        $probability = $flightData->getDelayProbability('3', 'ORD International');
        $this->assertEquals(50.0, $probability);
    }

    public function testGetDelayProbabilityReturnsZeroForNonexistentCombination(): void
    {
        $flightData = new \FlightData($this->testCsvPath);

        // Day 7, LAX International: no flights
        $probability = $flightData->getDelayProbability('7', 'LAX International');
        $this->assertEquals(0.0, $probability);
    }

    public function testGetDelayProbabilityReturnsZeroForNonexistentAirport(): void
    {
        $flightData = new \FlightData($this->testCsvPath);

        $probability = $flightData->getDelayProbability('1', 'Nonexistent Airport');
        $this->assertEquals(0.0, $probability);
    }

    public function testExportJsonCreatesFileSuccessfully(): void
    {
        $flightData = new \FlightData($this->testCsvPath);
        $flightData->exportJson($this->testJsonOutputPath);

        $this->assertFileExists($this->testJsonOutputPath);
    }

    public function testExportJsonContainsValidJsonData(): void
    {
        $flightData = new \FlightData($this->testCsvPath);
        $flightData->exportJson($this->testJsonOutputPath);

        $jsonContent = file_get_contents($this->testJsonOutputPath);
        $this->assertJson($jsonContent);

        $data = json_decode($jsonContent, true);
        $this->assertIsArray($data);
        $this->assertNotEmpty($data);
    }

    public function testExportJsonContainsCorrectStatistics(): void
    {
        $flightData = new \FlightData($this->testCsvPath);
        $flightData->exportJson($this->testJsonOutputPath);

        $data = json_decode(file_get_contents($this->testJsonOutputPath), true);

        // Check Day 1, LAX International stats
        $this->assertArrayHasKey('1_LAX International', $data);
        $this->assertEquals(1, $data['1_LAX International']['day_of_week']);
        $this->assertEquals('LAX International', $data['1_LAX International']['airport']);
        $this->assertEquals(4, $data['1_LAX International']['total']);
        $this->assertEquals(2, $data['1_LAX International']['delayed']);

        // Check Day 2, LAX International stats
        $this->assertArrayHasKey('2_LAX International', $data);
        $this->assertEquals(2, $data['2_LAX International']['day_of_week']);
        $this->assertEquals('LAX International', $data['2_LAX International']['airport']);
        $this->assertEquals(2, $data['2_LAX International']['total']);
        $this->assertEquals(1, $data['2_LAX International']['delayed']);

        // Check Day 3, ORD International stats
        $this->assertArrayHasKey('3_ORD International', $data);
        $this->assertEquals(3, $data['3_ORD International']['day_of_week']);
        $this->assertEquals('ORD International', $data['3_ORD International']['airport']);
        $this->assertEquals(2, $data['3_ORD International']['total']);
        $this->assertEquals(1, $data['3_ORD International']['delayed']);
    }

    public function testExportJsonThrowsExceptionForInvalidPath(): void
    {
        $flightData = new \FlightData($this->testCsvPath);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Failed to write JSON file');

        // Try to write to an invalid path
        $flightData->exportJson('/invalid/path/that/does/not/exist/output.json');
    }

    public function testHandlesMalformedCsvRows(): void
    {
        // Create a CSV with malformed rows
        $malformedCsvPath = __DIR__ . '/fixtures/malformed_flights.csv';
        $content = "Year,Month,DayofMonth,DayOfWeek,Carrier,OriginAirportID,OriginAirportName,OriginCity,OriginState,DestAirportID,DestAirportName,DestCity,DestState,CRSDepTime,DepDelay,DepDel15,CRSArrTime,ArrDelay,ArrDel15,Cancelled\n";
        $content .= "2023,1,1,1,AA,12345,JFK International,New York,NY,67890,LAX International,Los Angeles,CA,800,5,0,1100,10,0,0\n";
        $content .= "2023,1,2,1,AA\n"; // Malformed row with too few columns
        $content .= "2023,1,3,2,AA,12345,JFK International,New York,NY,67890,LAX International,Los Angeles,CA,800,0,0,1100,5,0,0\n";

        file_put_contents($malformedCsvPath, $content);

        try {
            $flightData = new \FlightData($malformedCsvPath);
            $airports = $flightData->getAirports();

            // Should still work and return LAX International (from valid rows)
            $this->assertContains('LAX International', $airports);
        } finally {
            unlink($malformedCsvPath);
        }
    }

    public function testHandlesEmptyDelayValues(): void
    {
        // Create a CSV with empty delay values
        $emptyDelayCsvPath = __DIR__ . '/fixtures/empty_delay_flights.csv';
        $content = "Year,Month,DayofMonth,DayOfWeek,Carrier,OriginAirportID,OriginAirportName,OriginCity,OriginState,DestAirportID,DestAirportName,DestCity,DestState,CRSDepTime,DepDelay,DepDel15,CRSArrTime,ArrDelay,ArrDel15,Cancelled\n";
        $content .= "2023,1,1,1,AA,12345,JFK International,New York,NY,67890,LAX International,Los Angeles,CA,800,5,0,1100,10,0,0\n";
        $content .= "2023,1,2,1,AA,12345,JFK International,New York,NY,67890,LAX International,Los Angeles,CA,800,,,1100,,,,0\n"; // Empty delay values
        $content .= "2023,1,3,2,AA,12345,JFK International,New York,NY,67890,LAX International,Los Angeles,CA,800,0,0,1100,5,0,0\n";

        file_put_contents($emptyDelayCsvPath, $content);

        try {
            $flightData = new \FlightData($emptyDelayCsvPath);
            $airports = $flightData->getAirports();

            // Should still work and return LAX International
            $this->assertContains('LAX International', $airports);

            // Check that only valid rows are counted
            $probability = $flightData->getDelayProbability('1', 'LAX International');
            // Only 1 flight with valid delay data for day 1, 0 delayed
            $this->assertEquals(0.0, $probability);
        } finally {
            unlink($emptyDelayCsvPath);
        }
    }

    public function testMemoryEfficiency(): void
    {
        // This test ensures the class doesn't store all flight data
        $startMemory = memory_get_usage();

        $flightData = new \FlightData($this->testCsvPath);

        $endMemory = memory_get_usage();
        $memoryUsed = $endMemory - $startMemory;

        // Memory usage should be relatively small (less than 100KB for test data)
        // This is a rough check - adjust threshold as needed
        $this->assertLessThan(100000, $memoryUsed,
            'FlightData should not store all flight records in memory');
    }

    public function testGetDelayProbabilityWithZeroDelays(): void
    {
        // Create a CSV with no delays
        $noDelayCsvPath = __DIR__ . '/fixtures/no_delay_flights.csv';
        $content = "Year,Month,DayofMonth,DayOfWeek,Carrier,OriginAirportID,OriginAirportName,OriginCity,OriginState,DestAirportID,DestAirportName,DestCity,DestState,CRSDepTime,DepDelay,DepDel15,CRSArrTime,ArrDelay,ArrDel15,Cancelled\n";
        $content .= "2023,1,1,1,AA,12345,JFK International,New York,NY,67890,LAX International,Los Angeles,CA,800,0,0,1100,0,0,0\n";
        $content .= "2023,1,2,1,AA,12345,JFK International,New York,NY,67890,LAX International,Los Angeles,CA,800,0,0,1100,0,0,0\n";

        file_put_contents($noDelayCsvPath, $content);

        try {
            $flightData = new \FlightData($noDelayCsvPath);
            $probability = $flightData->getDelayProbability('1', 'LAX International');

            $this->assertEquals(0.0, $probability);
        } finally {
            unlink($noDelayCsvPath);
        }
    }

    public function testGetDelayProbabilityWithAllDelays(): void
    {
        // Create a CSV with all flights delayed
        $allDelayCsvPath = __DIR__ . '/fixtures/all_delay_flights.csv';
        $content = "Year,Month,DayofMonth,DayOfWeek,Carrier,OriginAirportID,OriginAirportName,OriginCity,OriginState,DestAirportID,DestAirportName,DestCity,DestState,CRSDepTime,DepDelay,DepDel15,CRSArrTime,ArrDelay,ArrDel15,Cancelled\n";
        $content .= "2023,1,1,1,AA,12345,JFK International,New York,NY,67890,LAX International,Los Angeles,CA,800,20,1,1100,25,1,0\n";
        $content .= "2023,1,2,1,AA,12345,JFK International,New York,NY,67890,LAX International,Los Angeles,CA,800,30,1,1100,35,1,0\n";

        file_put_contents($allDelayCsvPath, $content);

        try {
            $flightData = new \FlightData($allDelayCsvPath);
            $probability = $flightData->getDelayProbability('1', 'LAX International');

            $this->assertEquals(100.0, $probability);
        } finally {
            unlink($allDelayCsvPath);
        }
    }
}


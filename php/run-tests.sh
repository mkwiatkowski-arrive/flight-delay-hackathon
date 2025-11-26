#!/bin/bash

# Installation and test runner script for FlightData tests

echo "================================"
echo "FlightData Unit Test Setup"
echo "================================"
echo ""

# Check if we're in the php directory
if [ ! -f "composer.json" ]; then
    echo "Error: Please run this script from the php directory"
    echo "Usage: cd php && bash run-tests.sh"
    exit 1
fi

# Run tests
echo "🧪 Running unit tests..."
echo ""
docker compose run php ./vendor/bin/phpunit --colors=always --testdox

TEST_RESULT=$?

echo ""
if [ $TEST_RESULT -eq 0 ]; then
    echo "✅ All tests passed!"
else
    echo "❌ Some tests failed"
fi

echo ""
echo "================================"
echo "Additional Commands:"
echo "================================"
echo "Run with coverage:    ./vendor/bin/phpunit --coverage-html coverage"
echo "Run specific test:    ./vendor/bin/phpunit --filter testMethodName"
echo "Run verbose:          ./vendor/bin/phpunit --verbose"
echo ""

exit $TEST_RESULT

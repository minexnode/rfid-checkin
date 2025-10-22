<?php
/**
 * Comprehensive Testing Framework
 * 
 * A modern testing suite for the RFID Check-in System, focusing on the
 * service-oriented architecture.
 * 
 * @author Jules
 * @version 2.0.0
 */

class TestFramework {
    private static $instance = null;
    private $testResults = [];
    private $currentSuite = '';
    private $startTime;
    private $memoryStart;
    private $testCount = 0;
    private $passCount = 0;
    private $failCount = 0;
    private $db;
    
    private function __construct() {
        $this->startTime = microtime(true);
        $this->memoryStart = memory_get_usage();
        // The database service will be tested explicitly.
        // We will get the connection inside the tests that need it.
    }
    
    public static function getInstance(): TestFramework {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Run all test suites
     */
    public function runAllTests(): array {
        echo "🧪 Starting Modern Test Suite...\n\n";
        
        // Run test suites in order
        $this->runServiceTests();
        $this->runIntegrationTests();
        
        // Generate final report
        return $this->generateReport();
    }
    
    /**
     * Run tests for the modern services.
     */
    public function runServiceTests(): void {
        $this->currentSuite = 'Service Tests';
        echo "📋 Running Service Tests...\n";

        $this->testConfigurationService();
        $this->testDatabaseServiceConnection();
        
        echo "✅ Service Tests Completed\n\n";
    }
    
    /**
     * Run integration tests
     */
    public function runIntegrationTests(): void {
        $this->currentSuite = 'Integration Tests';
        echo "🔗 Running Integration Tests...\n";
        
        $this->testDatabaseTransactions();
        
        echo "✅ Integration Tests Completed\n\n";
    }

    /**
     * Tests that the ConfigurationService loads .env variables correctly.
     */
    private function testConfigurationService(): void {
        try {
            $configService = \RfidCheckin\Services\ConfigurationService::getInstance();
            $this->assert($configService->get('database.host') === 'localhost', 'ConfigurationService loads DB_HOST');
            $this->assert($configService->get('database.username') === 'your_db_user', 'ConfigurationService loads DB_USER');
            $this->assert($configService->get('database.password') === 'your_secure_password', 'ConfigurationService loads DB_PASS');
            $this->assert($configService->get('database.name') === 'rfid_checkin_system', 'ConfigurationService loads DB_NAME');
        } catch (Exception $e) {
            $this->recordTest('Configuration Service Test', false, $e->getMessage());
        }
    }

    /**
     * Tests that the DatabaseService can connect to the database.
     */
    private function testDatabaseServiceConnection(): void {
        try {
            $dbService = \RfidCheckin\Services\DatabaseService::getInstance();
            $connection = $dbService->getConnection();
            $this->assert($connection instanceof \PDO, 'DatabaseService returns a PDO connection');

            // Test simple query performance
            $startTime = microtime(true);
            $stmt = $connection->prepare("SELECT 1 as test");
            $stmt->execute();
            $result = $stmt->fetch();
            $queryTime = microtime(true) - $startTime;
            
            $this->assert($queryTime < 0.1, 'Simple query executes under 100ms');
            $this->assert($result['test'] == 1, 'Query returns expected result');

        } catch (Exception $e) {
            $this->recordTest('Database Service Connection Test', false, $e->getMessage());
        }
    }
    
    /**
     * Test database transactions
     */
    private function testDatabaseTransactions(): void {
        try {
            $this->db = \RfidCheckin\Services\DatabaseService::getInstance()->getConnection();
            // Start transaction
            $this->db->beginTransaction();
            
            // Test transaction state
            $this->assert($this->db->inTransaction(), 'Database transaction started');
            
            // Rollback (don't commit test data)
            $this->db->rollBack();
            $this->assert(!$this->db->inTransaction(), 'Database transaction rolled back');
            
        } catch (Exception $e) {
            $this->recordTest('Database Transaction Test', false, $e->getMessage());
        }
    }
    
    /**
     * Assert condition and record result
     */
    private function assert($condition, $message): void {
        $this->testCount++;
        
        if ($condition) {
            $this->passCount++;
            $this->recordTest($message, true);
            echo "  ✅ {$message}\n";
        } else {
            $this->failCount++;
            $this->recordTest($message, false);
            echo "  ❌ {$message}\n";
        }
    }
    
    /**
     * Record test result
     */
    private function recordTest($name, $passed, $error = null): void {
        $this->testResults[] = [
            'suite' => $this->currentSuite,
            'name' => $name,
            'passed' => $passed,
            'error' => $error,
            'timestamp' => microtime(true)
        ];
    }
    
    /**
     * Generate comprehensive test report
     */
    private function generateReport(): array {
        $endTime = microtime(true);
        $memoryEnd = memory_get_usage();
        
        $report = [
            'summary' => [
                'total_tests' => $this->testCount,
                'passed' => $this->passCount,
                'failed' => $this->failCount,
                'success_rate' => $this->testCount > 0 ? round(($this->passCount / $this->testCount) * 100, 2) : 0,
                'execution_time' => round($endTime - $this->startTime, 3),
                'memory_used' => round(($memoryEnd - $this->memoryStart) / 1024 / 1024, 2)
            ],
            'results' => $this->testResults
        ];
        
        // Save report to file
        $this->saveReport($report);
        
        // Display summary
        $this->displaySummary($report);
        
        return $report;
    }
    
    /**
     * Save test report to file
     */
    private function saveReport(array $report): void {
        $reportFile = __DIR__ . '/test-report-' . date('Y-m-d-H-i-s') . '.json';
        file_put_contents($reportFile, json_encode($report, JSON_PRETTY_PRINT));
        echo "\n📄 Test report saved to: {$reportFile}\n\n";
    }
    
    /**
     * Display test summary
     */
    private function displaySummary(array $report): void {
        $summary = $report['summary'];
        
        echo "🎯 TEST SUMMARY\n";
        echo "================\n";
        echo "Total Tests: {$summary['total_tests']}\n";
        echo "Passed: {$summary['passed']}\n";
        echo "Failed: {$summary['failed']}\n";
        echo "Success Rate: {$summary['success_rate']}%\n";
        echo "Execution Time: {$summary['execution_time']}s\n";
        echo "Memory Used: {$summary['memory_used']}MB\n\n";
    }
}

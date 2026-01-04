<?php

/**
 * Test Runner for PSI MCP Server PHP Class Moving Tests
 *
 * This script validates that all PHP files have correct syntax
 * and that class references are properly resolved.
 */

echo "=== PSI MCP Test Suite ===\n\n";

$projectRoot = dirname(__DIR__);
$srcDir = $projectRoot . '/src';

// Find all PHP files
$files = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($srcDir)
);

foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $files[] = $file->getPathname();
    }
}

echo "Found " . count($files) . " PHP files to check.\n\n";

$passed = 0;
$failed = 0;
$errors = [];

// Check syntax of each file
echo "=== Syntax Check ===\n";
foreach ($files as $file) {
    $relativePath = str_replace($projectRoot . '/', '', $file);
    $output = [];
    $returnCode = 0;

    exec("php -l " . escapeshellarg($file) . " 2>&1", $output, $returnCode);

    if ($returnCode === 0) {
        echo "[PASS] $relativePath\n";
        $passed++;
    } else {
        echo "[FAIL] $relativePath\n";
        echo "       " . implode("\n       ", $output) . "\n";
        $failed++;
        $errors[] = [
            'file' => $relativePath,
            'error' => implode("\n", $output)
        ];
    }
}

echo "\n=== Results ===\n";
echo "Passed: $passed\n";
echo "Failed: $failed\n";

if ($failed > 0) {
    echo "\n=== Errors ===\n";
    foreach ($errors as $error) {
        echo "\n{$error['file']}:\n{$error['error']}\n";
    }
    exit(1);
}

// Try to load all classes
echo "\n=== Class Loading Check ===\n";

require_once $projectRoot . '/vendor/autoload.php';

$classesToCheck = [
    'GlobalCart',
    'GlobalHelper',
    'GlobalOrder',
    'App\\Models\\User',
    'App\\Models\\Product',
    'App\\Services\\UserService',
    'App\\Controllers\\UserController',
];

$loadPassed = 0;
$loadFailed = 0;

foreach ($classesToCheck as $class) {
    if (class_exists($class)) {
        echo "[PASS] $class\n";
        $loadPassed++;
    } else {
        echo "[FAIL] $class - Class not found\n";
        $loadFailed++;
    }
}

echo "\n=== Class Loading Results ===\n";
echo "Passed: $loadPassed\n";
echo "Failed: $loadFailed\n";

if ($loadFailed > 0) {
    exit(1);
}

// Run basic instantiation tests
echo "\n=== Instantiation Tests ===\n";

try {
    $helper = new GlobalHelper();
    echo "[PASS] GlobalHelper instantiated\n";

    $cart = new GlobalCart();
    echo "[PASS] GlobalCart instantiated\n";

    $cart->addItem('Test Product', 10.00, 2);
    echo "[PASS] GlobalCart::addItem works\n";

    $order = new GlobalOrder($cart);
    echo "[PASS] GlobalOrder instantiated\n";

    $user = new App\Models\User(1, 'Test User', 'test@example.com');
    echo "[PASS] User instantiated\n";

    $product = new App\Models\Product(1, 'Test Product', 9.99);
    echo "[PASS] Product instantiated\n";

    $userService = new App\Services\UserService();
    echo "[PASS] UserService instantiated\n";

    $controller = new App\Controllers\UserController($userService);
    echo "[PASS] UserController instantiated\n";

    echo "\n[SUCCESS] All instantiation tests passed!\n";

} catch (Throwable $e) {
    echo "[FAIL] " . $e->getMessage() . "\n";
    echo "       in " . $e->getFile() . ":" . $e->getLine() . "\n";
    exit(1);
}

echo "\n=== All Tests Passed! ===\n";
exit(0);

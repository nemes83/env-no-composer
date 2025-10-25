<?php
require_once __DIR__.'/Env.php';

echo "=== Env PHP Library Test Suite ===\n\n";

try {
    // Loading test
    Env::load(__DIR__.'/.env');
    echo "✓ .env file loaded correctly\n";
    
    // Basic variables test
    echo "APP_ENV: " . Env::string('APP_ENV') . "\n";
    echo "APP_PORT: " . Env::int('APP_PORT') . "\n";
    echo "APP_DEBUG: " . (Env::bool('APP_DEBUG') ? 'true' : 'false') . "\n";
    
    // Array test
    $allowed = Env::arr('ALLOWED', []);
    echo "ALLOWED: " . json_encode($allowed) . "\n";
    
    // JSON test
    $extra = Env::json('EXTRA', []);
    echo "EXTRA JSON: " . json_encode($extra) . "\n";
    
    // Secret test (real value)
    echo "DB_PASS (real): " . Env::secret('DB_PASS') . "\n";
    
    // Masked secret test
    echo "DB_PASS (masked): " . Env::secretMasked('DB_PASS') . "\n";
    
    // Schema validation test
    echo "\n=== Schema Validation Test ===\n";
    $config = Env::schema([
        'APP_ENV' => ['type' => 'string', 'default' => 'prod'],
        'APP_PORT' => ['type' => 'int', 'required' => true],
        'APP_DEBUG' => ['type' => 'bool', 'default' => false],
        'DB_PASS' => ['type' => 'secret', 'required' => true]
    ]);
    
    echo "Schema validated successfully:\n";
    foreach ($config as $key => $value) {
        if ($key === 'DB_PASS') {
            echo "  $key: ***\n"; // Mask for logging
        } else {
            echo "  $key: " . json_encode($value) . "\n";
        }
    }
    
    echo "\n✓ All tests passed!\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
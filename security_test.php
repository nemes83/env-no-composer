<?php
require_once __DIR__.'/Env.php';

echo "=== Security Test Suite ===\n\n";

// Test 1: Directory traversal protection
echo "Test 1: Directory Traversal Protection\n";
file_put_contents('.env_security_test', "MALICIOUS_FILE=../../../etc/passwd\nSAFE_VAR=ok");

try {
    Env::clear();
    Env::load('.env_security_test');
    
    $malicious = Env::get('MALICIOUS_FILE');
    echo "Malicious file value: $malicious\n";
    
    // Should be only the path, not the content
    if (strpos($malicious, 'root:') === false) {
        echo "✓ Directory traversal blocked\n";
    } else {
        echo "✗ Directory traversal NOT blocked!\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// Test 2: JSON depth limit
echo "\nTest 2: JSON Depth Limit\n";
$deepJson = str_repeat('{"a":', 1000) . '"value"' . str_repeat('}', 1000);
file_put_contents('.env_json_test', "DEEP_JSON=$deepJson");

try {
    Env::clear();
    Env::load('.env_json_test');
    
    $result = Env::json('DEEP_JSON', 'default');
    if ($result === 'default') {
        echo "✓ Deep JSON rejected correctly\n";
    } else {
        echo "✗ Deep JSON accepted (potential DoS)\n";
    }
} catch (Exception $e) {
    echo "✓ Deep JSON generated exception (secure): " . $e->getMessage() . "\n";
}

// Test 3: File path validation for secrets
echo "\nTest 3: File Path Validation for Secrets\n";
file_put_contents('.env_file_test', "SECRET_FILE=nonexistent_file.txt");

try {
    Env::clear();
    Env::load('.env_file_test');
    
    $secret = Env::get('SECRET');
    if (empty($secret)) {
        echo "✓ Non-existent file handled correctly\n";
    } else {
        echo "✗ Non-existent file returned content!\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// Cleanup
unlink('.env_security_test');
unlink('.env_json_test');
unlink('.env_file_test');

echo "\n=== Security Tests Completed ===\n";
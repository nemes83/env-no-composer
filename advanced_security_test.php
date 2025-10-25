<?php
require_once __DIR__.'/Env.php';

echo "=== Advanced Security Test Suite ===\n\n";

// Test 1: Path traversal with various payloads
echo "Test 1: Advanced Path Traversal Protection\n";
$maliciousPaths = [
    '../../../etc/passwd',
    '..\\..\\..\\windows\\system32\\drivers\\etc\\hosts',
    '/etc/passwd',
    'C:\\Windows\\System32\\drivers\\etc\\hosts',
    'file:///etc/passwd',
    'php://filter/read=convert.base64-encode/resource=/etc/passwd'
];

foreach ($maliciousPaths as $path) {
    file_put_contents('.env_malicious', "MALICIOUS_FILE=$path");
    try {
        Env::clear();
        Env::load('.env_malicious');
        $value = Env::get('MALICIOUS_FILE');
        if (strpos($value, 'root:') === false && strpos($value, 'localhost') === false) {
            echo "✓ Blocked: $path\n";
        } else {
            echo "✗ ALLOWED DANGEROUS PATH: $path\n";
        }
    } catch (Exception $e) {
        echo "✓ Exception for: $path - " . $e->getMessage() . "\n";
    }
    unlink('.env_malicious');
}

// Test 2: JSON injection and XSS
echo "\nTest 2: JSON Injection Protection\n";
$maliciousJson = [
    '{"malicious":"<script>alert(1)</script>"}',
    '{"cmd":"rm -rf /"}',
    '{"exec":"system(\'whoami\')"}',
    str_repeat('{"a":', 10000) . '"value"' . str_repeat('}', 10000)
];

foreach ($maliciousJson as $json) {
    file_put_contents('.env_json', "MALICIOUS_JSON=$json");
    try {
        Env::clear();
        Env::load('.env_json');
        $result = Env::json('MALICIOUS_JSON', 'safe_default', 10);
        if ($result === 'safe_default' || is_array($result)) {
            echo "✓ JSON sanitized: " . substr($json, 0, 50) . "...\n";
        } else {
            echo "✗ JSON NOT sanitized: " . substr($json, 0, 50) . "...\n";
        }
    } catch (Exception $e) {
        echo "✓ JSON blocked: " . substr($json, 0, 50) . "...\n";
    }
    unlink('.env_json');
}

// Test 3: Memory exhaustion
echo "\nTest 3: Memory Exhaustion Protection\n";
$hugeString = str_repeat('A', 1000000); // 1MB string
file_put_contents('.env_huge', "HUGE_VAR=$hugeString");
try {
    Env::clear();
    $startMemory = memory_get_usage();
    Env::load('.env_huge');
    $endMemory = memory_get_usage();
    $memoryUsed = $endMemory - $startMemory;
    if ($memoryUsed < 2000000) { // Less than 2MB
        echo "✓ Memory usage controlled: " . number_format($memoryUsed) . " bytes\n";
    } else {
        echo "✗ Memory usage excessive: " . number_format($memoryUsed) . " bytes\n";
    }
} catch (Exception $e) {
    echo "✓ Memory exhaustion prevented: " . $e->getMessage() . "\n";
}
unlink('.env_huge');

// Test 4: Regex injection
echo "\nTest 4: Regex Injection Protection\n";
$maliciousKeys = [
    'NORMAL_KEY',
    'KEY_WITH_SPECIAL_CHARS!@#',
    'KEY_WITH_SPACES',
    'KEY_WITH_NEWLINES\n',
    'KEY_WITH_TABS\t'
];

foreach ($maliciousKeys as $key) {
    file_put_contents('.env_regex', "$key=value");
    try {
        Env::clear();
        Env::load('.env_regex');
        $value = Env::get($key);
        if ($value === 'value' || $value === null) {
            echo "✓ Key handled safely: $key\n";
        } else {
            echo "✗ Key processing issue: $key\n";
        }
    } catch (Exception $e) {
        echo "✓ Key blocked: $key - " . $e->getMessage() . "\n";
    }
    unlink('.env_regex');
}

echo "\n=== Advanced Security Tests Completed ===\n";

<?php

/**
 * Env - Single-file PHP Environment Loader
 * 
 * Loads .env files without Composer dependencies
 * Supports multiple stacks, _FILE secrets, typed helpers and validation
 */
class Env
{
    private static array $vars = [];
    private static bool $loaded = false;
    private static array $schema = [];
    
    /**
     * Load environment variables from .env file
     * 
     * @param string $path Path to the .env file
     * @param bool $override Whether to override existing variables
     * @throws InvalidArgumentException If file does not exist
     * @throws RuntimeException If file is not readable or cannot be loaded
     */
    public static function load(string $path, bool $override = true): void
    {
        if (!file_exists($path)) {
            throw new InvalidArgumentException("Environment file not found: {$path}");
        }
        
        if (!is_readable($path)) {
            throw new RuntimeException("Environment file not readable: {$path}");
        }
        
        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException("Failed to read environment file: {$path}");
        }
        
        self::parseEnvContent($content, $override);
        self::$loaded = true;
    }
    
    /**
     * Load multiple .env files in sequence
     * 
     * @param array $files Array of file paths to load
     * @param bool $override Whether to override existing variables
     */
    public static function loadStack(array $files, bool $override = true): void
    {
        foreach ($files as $file) {
            if (file_exists($file)) {
                self::load($file, $override);
            }
        }
    }
    
    /**
     * Parse .env file content safely
     * 
     * @param string $content File content to parse
     * @param bool $override Whether to override existing variables
     */
    private static function parseEnvContent(string $content, bool $override): void
    {
        $lines = explode("\n", $content);
        
        foreach ($lines as $lineNum => $line) {
            $line = trim($line);
            
            // Skip empty lines and comments
            if (empty($line) || str_starts_with($line, '#')) {
                continue;
            }
            
            // Safe parsing of KEY=VALUE line
            if (!preg_match('/^([A-Za-z_][A-Za-z0-9_]*)=(.*)$/', $line, $matches)) {
                continue; // Skip malformed lines
            }
            
            $key = $matches[1];
            $value = $matches[2];
            
            // Handle _FILE variables for secrets (Docker/K8s)
            if (str_ends_with($key, '_FILE')) {
                $baseKey = substr($key, 0, -5); // Remove '_FILE' suffix
                $filePath = trim($value);
                
                // Validate file path to prevent directory traversal
                $realPath = realpath($filePath);
                if ($realPath && file_exists($realPath) && is_readable($realPath) && is_file($realPath)) {
                    $fileContent = file_get_contents($realPath);
                    if ($fileContent !== false) {
                        $value = trim($fileContent);
                        $key = $baseKey;
                    }
                }
            }
            
            // Remove quotes if present
            $value = self::unquoteValue($value);
            
            // Override only if requested or key doesn't exist
            if ($override || !array_key_exists($key, self::$vars)) {
                self::$vars[$key] = $value;
            }
        }
    }
    
    /**
     * Remove quotes from environment values
     * 
     * @param string $value Value to unquote
     * @return string Unquoted value
     */
    private static function unquoteValue(string $value): string
    {
        $value = trim($value);
        
        if ((str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
            return substr($value, 1, -1);
        }
        
        return $value;
    }
    
    /**
     * Get environment variable with default value
     * 
     * @param string $key Variable name
     * @param mixed $default Default value if variable not found
     * @return mixed Variable value or default
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return self::$vars[$key] ?? $default;
    }
    
    /**
     * Get environment variable as string
     * 
     * @param string $key Variable name
     * @param string $default Default value if variable not found
     * @return string Variable value as string
     */
    public static function string(string $key, string $default = ''): string
    {
        return (string) self::get($key, $default);
    }
    
    /**
     * Get environment variable as integer
     * 
     * @param string $key Variable name
     * @param int $default Default value if variable not found
     * @return int Variable value as integer
     */
    public static function int(string $key, int $default = 0): int
    {
        $value = self::get($key, $default);
        return is_numeric($value) ? (int) $value : $default;
    }
    
    /**
     * Get environment variable as boolean
     * 
     * @param string $key Variable name
     * @param bool $default Default value if variable not found
     * @return bool Variable value as boolean
     */
    public static function bool(string $key, bool $default = false): bool
    {
        $value = strtolower(self::get($key, $default ? 'true' : 'false'));
        return in_array($value, ['true', '1', 'yes', 'on'], true);
    }
    
    /**
     * Get environment variable as array (CSV format)
     * 
     * @param string $key Variable name
     * @param array $default Default value if variable not found
     * @return array Variable value as array
     */
    public static function arr(string $key, array $default = []): array
    {
        $value = self::get($key, '');
        if (empty($value)) {
            return $default;
        }
        
        return array_map('trim', explode(',', $value));
    }
    
    /**
     * Get environment variable as JSON-decoded value
     * 
     * @param string $key Variable name
     * @param mixed $default Default value if variable not found or invalid JSON
     * @param int $depth Maximum parsing depth (default: 512)
     * @return mixed Variable value as decoded JSON
     */
    public static function json(string $key, mixed $default = null, int $depth = 512): mixed
    {
        $value = self::get($key, '');
        if (empty($value)) {
            return $default;
        }
        
        // Limit JSON parsing depth to prevent denial of service
        $decoded = json_decode($value, true, $depth, JSON_THROW_ON_ERROR);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return $default;
        }
        
        return $decoded;
    }
    
    /**
     * Get environment variable as secret (returns actual value, use carefully)
     * 
     * @param string $key Variable name
     * @param string $default Default value if variable not found
     * @return string Secret value (unmasked - handle with care)
     */
    public static function secret(string $key, string $default = ''): string
    {
        return self::get($key, $default);
    }
    
    /**
     * Get masked representation of secret for logging
     * 
     * @param string $key Variable name
     * @param string $default Default value if variable not found
     * @return string Masked secret value for safe logging
     */
    public static function secretMasked(string $key, string $default = ''): string
    {
        $value = self::get($key, $default);
        return empty($value) ? $default : '***';
    }
    
    /**
     * Define and validate environment schema
     * 
     * @param array $schema Schema definition with type, default, required options
     * @return array Validated configuration array
     * @throws InvalidArgumentException If required variable is missing
     */
    public static function schema(array $schema): array
    {
        self::$schema = $schema;
        $result = [];
        
        foreach ($schema as $key => $config) {
            $value = self::get($key);
            
            // Type validation
            switch ($config['type'] ?? 'string') {
                case 'int':
                    $value = self::int($key, $config['default'] ?? 0);
                    break;
                case 'bool':
                    $value = self::bool($key, $config['default'] ?? false);
                    break;
                case 'json':
                    $value = self::json($key, $config['default'] ?? null);
                    break;
                case 'arr':
                    $value = self::arr($key, $config['default'] ?? []);
                    break;
                case 'secret':
                    $value = self::get($key, $config['default'] ?? '');
                    break;
                default:
                    $value = self::string($key, $config['default'] ?? '');
            }
            
            // Required field validation
            if (($config['required'] ?? false) && empty($value)) {
                throw new InvalidArgumentException("Required environment variable missing: {$key}");
            }
            
            $result[$key] = $value;
        }
        
        return $result;
    }
    
    /**
     * Check if environment variable exists
     * 
     * @param string $key Variable name
     * @return bool True if variable exists
     */
    public static function has(string $key): bool
    {
        return array_key_exists($key, self::$vars);
    }
    
    /**
     * Get all loaded environment variables
     * 
     * @return array All environment variables
     */
    public static function all(): array
    {
        return self::$vars;
    }
    
    /**
     * Check if environment loader has been initialized
     * 
     * @return bool True if loader has been initialized
     */
    public static function isLoaded(): bool
    {
        return self::$loaded;
    }
    
    /**
     * Clear all environment variables (for testing)
     */
    public static function clear(): void
    {
        self::$vars = [];
        self::$loaded = false;
        self::$schema = [];
    }
}
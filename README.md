# Env - Single-file PHP Environment Loader

A lightweight, dependency-free PHP library for loading environment variables from `.env` files.

## Features

- **Zero Dependencies**: No Composer required
- **Multiple Stacks**: Support for `.env`, `.env.local`, etc.
- **Secret Management**: `_FILE` variables for Docker/K8s secrets
- **Typed Helpers**: `bool()`, `int()`, `json()`, `arr()` methods
- **Schema Validation**: Type-safe configuration with validation
- **Security**: Safe parsing with input validation

## Installation

Copy `Env.php` to your project and include it:

```php
require_once __DIR__.'/Env.php';
Env::load(__DIR__.'/.env');
```

## Quick Start with Schema

```php
$config = Env::schema([
  'APP_ENV'   => ['type'=>'string', 'default'=>'prod'],
  'APP_PORT'  => ['type'=>'int',    'required'=>true],
  'DB_PASS'   => ['type'=>'secret', 'required'=>true]
]);
```

## API Reference

### Basic Usage

```php
// Load environment file
Env::load(__DIR__.'/.env');

// Get variables with defaults
$appEnv = Env::get('APP_ENV', 'production');
$port = Env::int('APP_PORT', 8080);
$debug = Env::bool('APP_DEBUG', false);
```

### Typed Helpers

```php
// String (default)
$host = Env::string('DB_HOST', 'localhost');

// Integer
$port = Env::int('DB_PORT', 3306);

// Boolean
$debug = Env::bool('APP_DEBUG', false);

// Array (CSV format)
$allowed = Env::arr('ALLOWED_HOSTS', ['localhost']);

// JSON (with depth limit for security)
$config = Env::json('EXTRA_CONFIG', [], 512);

// Secret (unmasked - use carefully)
$password = Env::secret('DB_PASSWORD', '');

// Secret (masked for logging)
$passwordMasked = Env::secretMasked('DB_PASSWORD', '');
```

### Schema Validation

```php
$config = Env::schema([
    'APP_ENV' => [
        'type' => 'string',
        'default' => 'production',
        'required' => false
    ],
    'DB_PASSWORD' => [
        'type' => 'secret',
        'required' => true
    ],
    'APP_PORT' => [
        'type' => 'int',
        'default' => 8080,
        'required' => true
    ]
]);
```

### Multiple Files

```php
// Load multiple .env files
Env::loadStack([
    __DIR__.'/.env',
    __DIR__.'/.env.local',
    __DIR__.'/.env.production'
]);
```

### Docker/K8s Secrets

```bash
# In .env file
DB_PASSWORD_FILE=/run/secrets/db_password
API_KEY_FILE=/run/secrets/api_key
```

## Security Features

### Path Traversal Protection
```php
// File paths are validated with realpath() to prevent directory traversal
DB_PASSWORD_FILE=/run/secrets/db_password  // Safe
DB_PASSWORD_FILE=../../../etc/passwd       // Blocked
```

### JSON Depth Limiting
```php
// Prevent DoS attacks with deep JSON structures
$config = Env::json('COMPLEX_CONFIG', [], 10);  // Max depth: 10
```

### Secret Management
```php
// Unmasked secret (use carefully)
$password = Env::secret('DB_PASSWORD');

// Masked secret (safe for logging)
$passwordLog = Env::secretMasked('DB_PASSWORD');
```

## Test CLI

```bash
php test_cli.php
```

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for a complete list of changes and version history.

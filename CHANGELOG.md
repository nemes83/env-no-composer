# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2025-01-08

### Added
- Initial release of Env PHP library
- Zero-dependency environment variable loader
- Support for multiple .env file stacks
- Typed helper methods: `string()`, `int()`, `bool()`, `arr()`, `json()`
- Secret management with `secret()` and `secretMasked()` methods
- Schema validation with type checking and required field validation
- Docker/K8s secrets support via `_FILE` variables
- Path traversal protection for file-based secrets
- JSON depth limiting to prevent DoS attacks
- Comprehensive error handling with specific exception types
- Professional documentation with API reference
- Security test suite
- MIT license

### Security
- Implemented `realpath()` validation to prevent directory traversal attacks
- Added `is_file()` checks to ensure only files are processed
- JSON parsing depth limits to prevent stack overflow attacks
- Input validation with regex-based parsing
- Safe file handling with existence and readability checks

### Technical
- PHP 8.0+ compatibility
- Static class design for easy integration
- Memory efficient parsing
- No external dependencies
- Production-ready error handling
- Comprehensive test coverage

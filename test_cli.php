<?php
require_once __DIR__.'/Env.php';
Env::load(__DIR__.'/.env', false);
echo "APP_ENV: " . Env::get('APP_ENV') . PHP_EOL;
echo "APP_PORT: " . Env::int('APP_PORT') . PHP_EOL;
echo "DB_PASS: " . Env::secret('DB_PASS', 'not set') . PHP_EOL;

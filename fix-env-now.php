<?php

/**
 * Quick .env Fix for MySQL Database
 */

echo "🔧 Quick MySQL .env Fix\n";
echo "=======================\n\n";

// Read current .env file
if (!file_exists('.env')) {
    echo "❌ .env file not found!\n";
    exit(1);
}

$envContent = file_get_contents('.env');

echo "🔍 Fixing database configuration...\n";

// Replace or add MySQL configuration
$mysqlConfig = [
    'DB_CONNECTION=mysql',
    'DB_HOST=127.0.0.1',
    'DB_PORT=3306',
    'DB_DATABASE=tracker_app',
    'DB_USERNAME=root',
    'DB_PASSWORD=Zawadi'
];

// Remove existing DB_ lines and add new ones
$lines = explode("\n", $envContent);
$newLines = [];

foreach ($lines as $line) {
    // Skip existing DB_ configuration lines
    if (!preg_match('/^DB_/', trim($line))) {
        $newLines[] = $line;
    }
}

// Add MySQL configuration at the end
$newLines[] = '';
$newLines[] = '# Database Configuration';
foreach ($mysqlConfig as $config) {
    $newLines[] = $config;
}

$newContent = implode("\n", $newLines);

// Backup and write new .env
copy('.env', '.env.backup');
file_put_contents('.env', $newContent);

echo "✅ .env file updated with MySQL configuration\n";
echo "✅ Backup created as .env.backup\n\n";

echo "📋 New database configuration:\n";
foreach ($mysqlConfig as $config) {
    echo "   {$config}\n";
}

echo "\n🎯 Next steps:\n";
echo "1. php artisan config:clear\n";
echo "2. Create database: mysql -u root -p\n";
echo "   CREATE DATABASE tracker_app;\n";
echo "3. php artisan migrate:fresh --seed\n";
echo "4. php artisan serve\n\n";

echo "🚀 Ready to test!\n";

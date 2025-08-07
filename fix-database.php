<?php

/**
 * Database Configuration Fix Script
 * 
 * This script helps fix database configuration issues for the Laravel Ticketing System
 */

echo "🔧 Laravel Ticketing System - Database Configuration Fix\n";
echo "======================================================\n\n";

// Check if .env file exists
if (!file_exists('.env')) {
    echo "❌ .env file not found. Creating from .env.example...\n";
    if (file_exists('.env.example')) {
        copy('.env.example', '.env');
        echo "✅ .env file created from .env.example\n\n";
    } else {
        echo "❌ .env.example file not found. Cannot proceed.\n";
        exit(1);
    }
}

// Read current .env file
$envContent = file_get_contents('.env');
$envLines = explode("\n", $envContent);

echo "🔍 Current database configuration:\n";
echo "==================================\n";

$dbConfig = [];
foreach ($envLines as $line) {
    if (strpos($line, 'DB_') === 0) {
        echo "   {$line}\n";
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $dbConfig[trim($parts[0])] = trim($parts[1]);
        }
    }
}

echo "\n";

// Check for common issues
$issues = [];

if (!isset($dbConfig['DB_CONNECTION']) || $dbConfig['DB_CONNECTION'] !== 'mysql') {
    $issues[] = "DB_CONNECTION should be 'mysql'";
}

if (!isset($dbConfig['DB_HOST']) || empty($dbConfig['DB_HOST'])) {
    $issues[] = "DB_HOST is missing or empty";
}

if (!isset($dbConfig['DB_DATABASE']) || empty($dbConfig['DB_DATABASE'])) {
    $issues[] = "DB_DATABASE is missing or empty";
}

if (!isset($dbConfig['DB_USERNAME']) || empty($dbConfig['DB_USERNAME'])) {
    $issues[] = "DB_USERNAME is missing or empty";
}

if (!empty($issues)) {
    echo "⚠️  Issues found:\n";
    foreach ($issues as $issue) {
        echo "   • {$issue}\n";
    }
    echo "\n";
}

// Suggest fixes
echo "🛠️  Recommended MySQL configuration:\n";
echo "====================================\n";
echo "DB_CONNECTION=mysql\n";
echo "DB_HOST=127.0.0.1\n";
echo "DB_PORT=3306\n";
echo "DB_DATABASE=tracker_app\n";
echo "DB_USERNAME=root\n";
echo "DB_PASSWORD=Zawadi\n\n";

// Create corrected .env content
$correctedEnv = $envContent;

// Fix database configuration
$corrections = [
    'DB_CONNECTION' => 'mysql',
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_DATABASE' => 'tracker_app',
    'DB_USERNAME' => 'root',
    'DB_PASSWORD' => 'Zawadi'
];

foreach ($corrections as $key => $value) {
    $pattern = "/^{$key}=.*$/m";
    $replacement = "{$key}={$value}";
    
    if (preg_match($pattern, $correctedEnv)) {
        $correctedEnv = preg_replace($pattern, $replacement, $correctedEnv);
    } else {
        // Add the configuration if it doesn't exist
        $correctedEnv .= "\n{$replacement}";
    }
}

// Ask user if they want to apply the fix
echo "🤔 Would you like to apply these fixes automatically? (y/n): ";
$handle = fopen("php://stdin", "r");
$response = trim(fgets($handle));
fclose($handle);

if (strtolower($response) === 'y' || strtolower($response) === 'yes') {
    // Backup current .env
    copy('.env', '.env.backup.' . date('Y-m-d-H-i-s'));
    echo "✅ Current .env backed up\n";
    
    // Write corrected .env
    file_put_contents('.env', $correctedEnv);
    echo "✅ .env file updated with MySQL configuration\n\n";
    
    // Clear configuration cache
    echo "🔄 Clearing Laravel caches...\n";
    exec('php artisan config:clear', $output, $returnCode);
    if ($returnCode === 0) {
        echo "✅ Configuration cache cleared\n";
    }
    
    exec('php artisan cache:clear', $output, $returnCode);
    if ($returnCode === 0) {
        echo "✅ Application cache cleared\n";
    }
    
    echo "\n";
} else {
    echo "⏭️  Skipping automatic fix. Please update your .env file manually.\n\n";
}

// Test database connection
echo "🔍 Testing database connection...\n";
echo "=================================\n";

try {
    // Test MySQL connection
    $host = $corrections['DB_HOST'];
    $port = $corrections['DB_PORT'];
    $database = $corrections['DB_DATABASE'];
    $username = $corrections['DB_USERNAME'];
    $password = $corrections['DB_PASSWORD'];
    
    $dsn = "mysql:host={$host};port={$port}";
    $pdo = new PDO($dsn, $username, $password);
    echo "✅ MySQL connection successful\n";
    
    // Check if database exists
    $stmt = $pdo->query("SHOW DATABASES LIKE '{$database}'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Database '{$database}' exists\n";
    } else {
        echo "⚠️  Database '{$database}' does not exist\n";
        echo "   Run: CREATE DATABASE {$database}; in MySQL\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "\n";
    echo "   Please check your MySQL server and credentials\n";
}

echo "\n";

// Next steps
echo "📋 Next Steps:\n";
echo "==============\n";
echo "1. Ensure MySQL server is running\n";
echo "2. Create database if it doesn't exist:\n";
echo "   mysql -u root -p\n";
echo "   CREATE DATABASE tracker_app;\n";
echo "   exit;\n";
echo "3. Run migrations:\n";
echo "   php artisan migrate:fresh --seed\n";
echo "4. Generate application key if needed:\n";
echo "   php artisan key:generate\n";
echo "5. Start the development server:\n";
echo "   php artisan serve\n\n";

echo "🎉 Database configuration fix completed!\n";

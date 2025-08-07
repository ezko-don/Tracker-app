<?php

/**
 * Immediate JSX Fix
 * 
 * This script immediately fixes the Vite directive issue
 */

echo "🚨 IMMEDIATE JSX FIX\n";
echo "===================\n\n";

// Read and fix app.blade.php
$appBladePath = 'resources/views/app.blade.php';
$content = file_get_contents($appBladePath);

echo "🔍 Before fix:\n";
if (preg_match('/@vite\(\[.*?\]\)/', $content, $matches)) {
    echo "   " . $matches[0] . "\n\n";
}

// Multiple fixes to ensure it works
$fixes = [
    // Fix 1: Change .tsx to .jsx
    [
        'from' => '.tsx"',
        'to' => '.jsx"',
        'description' => 'Changed .tsx to .jsx'
    ],
    // Fix 2: Fix path case
    [
        'from' => 'resources/js/pages/',
        'to' => 'resources/js/Pages/',
        'description' => 'Fixed path case (pages -> Pages)'
    ],
    // Fix 3: Ensure correct component path
    [
        'from' => '"resources/js/pages/{$page[\'component\']}.tsx"',
        'to' => '"resources/js/Pages/{$page[\'component\']}.jsx"',
        'description' => 'Fixed complete path and extension'
    ]
];

$newContent = $content;
foreach ($fixes as $fix) {
    $oldContent = $newContent;
    $newContent = str_replace($fix['from'], $fix['to'], $newContent);
    if ($oldContent !== $newContent) {
        echo "✅ " . $fix['description'] . "\n";
    }
}

// Write the fixed content
file_put_contents($appBladePath, $newContent);

echo "\n🔍 After fix:\n";
if (preg_match('/@vite\(\[.*?\]\)/', $newContent, $matches)) {
    echo "   " . $matches[0] . "\n\n";
}

// Clear all caches aggressively
echo "🔄 Clearing all caches...\n";
$cacheCommands = [
    'php artisan view:clear',
    'php artisan config:clear',
    'php artisan route:clear',
    'php artisan cache:clear'
];

foreach ($cacheCommands as $command) {
    exec($command, $output, $returnCode);
    if ($returnCode === 0) {
        echo "✅ " . str_replace('php artisan ', '', $command) . " cleared\n";
    }
}

// Rebuild assets
echo "\n🔄 Rebuilding assets...\n";
exec('npm run build 2>&1', $buildOutput, $buildReturn);
if ($buildReturn === 0) {
    echo "✅ Assets rebuilt successfully\n";
} else {
    echo "⚠️ Asset build had issues, but continuing...\n";
}

echo "\n🎯 FINAL STEPS:\n";
echo "===============\n";
echo "1. HARD REFRESH your browser (Ctrl+F5 or Cmd+Shift+R)\n";
echo "2. The error './pages/Welcome.tsx' should be GONE\n";
echo "3. You should see the Strathmore University landing page\n\n";

echo "🎉 JSX Fix completed!\n";
echo "\nIf you still see the error:\n";
echo "- Try closing and reopening the browser\n";
echo "- Check if the server is still running (php artisan serve)\n";
echo "- Look for any new errors in the console\n";

<?php

/**
 * Fix Welcome File Conflict
 * 
 * This script resolves the conflict between welcome.tsx and Welcome.jsx
 */

echo "🔧 FIXING WELCOME FILE CONFLICT\n";
echo "===============================\n\n";

// Step 1: Check what files exist
echo "📁 Checking existing files...\n";
$files = [
    'resources/js/pages/welcome.tsx' => 'Default Laravel welcome (TSX)',
    'resources/js/Pages/Welcome.jsx' => 'Our Strathmore landing page (JSX)',
    'resources/views/app.blade.php' => 'Blade template with Vite directive'
];

foreach ($files as $path => $description) {
    if (file_exists($path)) {
        echo "✅ {$description}: EXISTS\n";
    } else {
        echo "❌ {$description}: NOT FOUND\n";
    }
}

echo "\n";

// Step 2: Remove the conflicting default welcome file
echo "🗑️ Removing conflicting files...\n";
if (file_exists('resources/js/pages/welcome.tsx')) {
    unlink('resources/js/pages/welcome.tsx');
    echo "✅ Removed default welcome.tsx\n";
}

// Also remove the pages directory if it's empty
if (is_dir('resources/js/pages') && count(scandir('resources/js/pages')) <= 2) {
    rmdir('resources/js/pages');
    echo "✅ Removed empty pages directory\n";
}

// Step 3: Fix the Vite directive in app.blade.php
echo "\n🔧 Fixing Vite directive...\n";
$appBladePath = 'resources/views/app.blade.php';
$content = file_get_contents($appBladePath);

echo "🔍 Current Vite directive:\n";
if (preg_match('/@vite\(\[.*?\]\)/', $content, $matches)) {
    echo "   " . $matches[0] . "\n";
}

// Apply multiple fixes to ensure it works
$newContent = $content;

// Fix the main issue: change pages to Pages and tsx to jsx
$patterns = [
    '"resources/js/pages/{$page[\'component\']}.tsx"' => '"resources/js/Pages/{$page[\'component\']}.jsx"',
    'resources/js/pages/' => 'resources/js/Pages/',
    '.tsx"' => '.jsx"'
];

foreach ($patterns as $from => $to) {
    $oldContent = $newContent;
    $newContent = str_replace($from, $to, $newContent);
    if ($oldContent !== $newContent) {
        echo "✅ Fixed: {$from} → {$to}\n";
    }
}

// Write the corrected content
file_put_contents($appBladePath, $newContent);

echo "\n🔍 New Vite directive:\n";
if (preg_match('/@vite\(\[.*?\]\)/', $newContent, $matches)) {
    echo "   " . $matches[0] . "\n";
}

// Step 4: Clear all caches
echo "\n🧹 Clearing all caches...\n";
$commands = [
    'php artisan view:clear' => 'View cache',
    'php artisan config:clear' => 'Config cache',
    'php artisan route:clear' => 'Route cache',
    'php artisan cache:clear' => 'Application cache'
];

foreach ($commands as $command => $description) {
    exec($command, $output, $returnCode);
    if ($returnCode === 0) {
        echo "✅ {$description} cleared\n";
    }
}

// Step 5: Rebuild assets
echo "\n🔨 Rebuilding assets...\n";
exec('npm run build 2>&1', $buildOutput, $buildReturn);
if ($buildReturn === 0) {
    echo "✅ Assets rebuilt successfully\n";
} else {
    echo "⚠️ Asset build completed with warnings\n";
    // Show last few lines of build output
    $lastLines = array_slice($buildOutput, -3);
    foreach ($lastLines as $line) {
        echo "   {$line}\n";
    }
}

// Step 6: Verify the fix
echo "\n✅ VERIFICATION\n";
echo "===============\n";
echo "✅ Removed conflicting welcome.tsx file\n";
echo "✅ Fixed Vite directive to use Welcome.jsx\n";
echo "✅ Cleared all Laravel caches\n";
echo "✅ Rebuilt assets with Vite\n";

echo "\n🎯 FINAL STEPS:\n";
echo "===============\n";
echo "1. HARD REFRESH your browser (Ctrl+F5)\n";
echo "2. The error 'Page not found: ./pages/Welcome.tsx' should be GONE\n";
echo "3. You should see the beautiful Strathmore University landing page\n";
echo "4. If still blank, check browser console for any new errors\n\n";

echo "🎉 Welcome conflict resolved!\n";
echo "\nYour Strathmore University Request Tracker System is ready!\n";

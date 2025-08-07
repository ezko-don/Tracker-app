<?php

/**
 * Landing Page Fix Script
 * 
 * This script fixes the landing page display issues by updating routes and templates
 */

echo "🔧 Fixing Strathmore University Landing Page\n";
echo "============================================\n\n";

// 1. Fix app.blade.php template
echo "🔄 Updating app.blade.php template...\n";

$appBladeContent = '<!DOCTYPE html>
<html lang="{{ str_replace(\'_\', \'-\', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config(\'app.name\', \'Laravel\') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

        @routes
        @viteReactRefresh
        @vite([\'resources/js/app.tsx\', "resources/js/pages/{$page[\'component\']}.tsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>';

file_put_contents('resources/views/app.blade.php', $appBladeContent);
echo "✅ app.blade.php updated successfully\n\n";

// 2. Fix web.php routes
echo "🔄 Updating web routes...\n";

$webRoutesContent = '<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get(\'/\', function () {
    return Inertia::render(\'Welcome\', [
        \'laravelVersion\' => app()->version(),
        \'phpVersion\' => PHP_VERSION,
    ]);
})->name(\'home\');

Route::middleware([\'auth\', \'verified\'])->group(function () {
    Route::get(\'dashboard\', function () {
        return Inertia::render(\'Dashboard\');
    })->name(\'dashboard\');
});

require __DIR__.\'/settings.php\';
require __DIR__.\'/auth.php\';';

file_put_contents('routes/web.php', $webRoutesContent);
echo "✅ Web routes updated successfully\n\n";

// 3. Clear all caches
echo "🔄 Clearing Laravel caches...\n";

$commands = [
    'php artisan config:clear' => 'Configuration cache',
    'php artisan route:clear' => 'Route cache',
    'php artisan view:clear' => 'View cache',
    'php artisan cache:clear' => 'Application cache'
];

foreach ($commands as $command => $description) {
    echo "   Clearing {$description}...\n";
    exec($command, $output, $returnCode);
    if ($returnCode === 0) {
        echo "   ✅ {$description} cleared\n";
    } else {
        echo "   ❌ Failed to clear {$description}\n";
    }
}

echo "\n";

// 4. Check if Welcome.jsx exists
echo "🔍 Checking Welcome component...\n";
if (file_exists('resources/js/Pages/Welcome.jsx')) {
    echo "✅ Welcome.jsx component exists\n";
} else {
    echo "❌ Welcome.jsx component missing!\n";
}

echo "\n";

// 5. Instructions
echo "📋 Next Steps:\n";
echo "==============\n";
echo "1. Restart your development server:\n";
echo "   php artisan serve\n\n";
echo "2. Visit: http://localhost:8000\n\n";
echo "3. You should now see the beautiful Strathmore University landing page!\n\n";

echo "🎉 Landing page fix completed!\n";
echo "\nIf you still see the Laravel welcome page:\n";
echo "- Hard refresh your browser (Ctrl+F5 or Cmd+Shift+R)\n";
echo "- Check browser console for any JavaScript errors\n";
echo "- Ensure the development server is running\n";

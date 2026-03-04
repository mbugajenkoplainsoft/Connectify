<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laravel</title>
    <!-- Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased">
    <div class="relative flex items-top justify-center min-h-screen bg-gray-100 dark:bg-gray-900">
        <div class="text-center">
            <h1 class="text-6xl font-bold">Laravel</h1>
            <div class="mt-6">
                <a href="{{ route('login') }}" class="text-sm text-gray-700">Login</a>
                <a href="{{ route('register') }}" class="ml-4 text-sm text-gray-700">Register</a>
            </div>
        </div>
    </div>
</body>
</html>

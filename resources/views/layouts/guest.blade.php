<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'eQMS') }} - Quality Management System</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-950 text-slate-100 min-h-screen flex flex-col justify-center items-center p-4 sm:p-6 relative overflow-hidden" style="font-family: 'Inter', sans-serif;">
        
        <!-- Ambient background glows -->
        <div class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[350px] bg-blue-600/10 rounded-full blur-3xl pointer-events-none -z-10"></div>
        <div class="absolute bottom-1/4 left-1/3 -translate-x-1/2 w-[400px] h-[300px] bg-indigo-600/10 rounded-full blur-3xl pointer-events-none -z-10"></div>

        <div class="w-full max-w-md">
            <!-- Header Branding -->
            <div class="flex flex-col items-center mb-8">
                <a href="/" class="transition-transform duration-200 hover:scale-105">
                    <x-application-logo />
                </a>
            </div>

            <!-- Main Auth Card -->
            <div class="w-full bg-slate-900/90 backdrop-blur-md border border-slate-700/60 shadow-2xl rounded-2xl p-6 sm:p-8">
                {{ $slot }}
            </div>

            <!-- Footer -->
            <div class="mt-8 text-center text-xs text-slate-500">
                <p>Enterprise Quality & Engineering Management System</p>
                <p class="mt-1">&copy; {{ date('Y') }} PT Daijo Industrial. All rights reserved.</p>
            </div>
        </div>
    </body>
</html>

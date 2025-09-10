<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Pomodoro - Study Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 text-gray-900">
<nav class="bg-white shadow p-4">
    <div class="container mx-auto flex items-center justify-between">
        <a href="{{ url('/') }}" class="font-bold text-lg">Pomodoro</a>

        <div class="flex items-center space-x-4">
            <a href="{{ url('/') }}"
               class="{{ request()->is('/') ? 'text-blue-600 font-semibold' : 'hover:underline text-gray-700' }}">
               Timer
            </a>

            <a href="{{ url('/dashboard') }}"
               class="{{ request()->is('dashboard*') ? 'text-blue-600 font-semibold' : 'hover:underline text-gray-700' }}">
               Dashboard
            </a>

            <a href="{{ route('themes.index') }}"
               class="{{ request()->is('themes*') ? 'text-blue-600 font-semibold' : 'hover:underline text-gray-700' }}">
               Temas
            </a>

            <a href="{{ route('presets.index') }}"
               class="{{ request()->is('presets*') ? 'text-blue-600 font-semibold' : 'hover:underline text-gray-700' }}">
               Presets
            </a>
        </div>
    </div>
</nav>

<main class="container mx-auto mt-6 p-4">
    @yield('content')
</main>

<script>
    window.Laravel = { csrfToken: '{{ csrf_token() }}' };
</script>

<script src="/js/pomodoro.js"></script>
</body>
</html>

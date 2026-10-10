<!DOCTYPE html>
<html lang="en" x-data="{ dark: $persist(false).as('{{ $darkKey ?? 'mmsc-dark' }}') }" x-bind:class="{ dark: dark }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/messiah-logo.png') }}">
    {{ $head ?? '' }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="{{ $bodyClass ?? '' }} antialiased">
    {{ $slot }}
</body>
</html>

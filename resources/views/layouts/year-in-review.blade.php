<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Träwelling</title>
    <link href="{{ asset('fonts/Nunito/Nunito.css') }}" rel="stylesheet">
    @vite(['resources/css/year-in-review.css', 'resources/js/year-in-review.js'])
</head>
<body class="overflow-hidden">
<div id="year-in-review-app"></div>
</body>
</html>

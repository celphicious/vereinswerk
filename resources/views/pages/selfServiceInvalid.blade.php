<!DOCTYPE html>
<html lang="de" {!! app(\App\Services\ThemeService::class)->htmlAttributes() !!}>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Link ungültig · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
    <x-theme.head />
    <link rel="icon" type="{{ \App\Support\Branding::faviconMime() }}" href="{{ \App\Support\Branding::faviconUrl() }}">
</head>
<body class="min-h-screen bg-slate-50">
    <div class="mx-auto max-w-lg px-4 py-16 text-center">
        <h1 class="text-2xl font-semibold text-slate-900">Link ungültig oder abgelaufen</h1>
        <p class="mt-3 text-sm text-slate-600">
            Bitte fordern Sie bei der Vereinsverwaltung einen neuen Selbstauskunfts-Link an.
        </p>
    </div>
</body>
</html>

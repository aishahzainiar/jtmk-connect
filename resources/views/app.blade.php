<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#0B0618">
        <meta name="robots" content="noindex, nofollow">

        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
        <link rel="manifest" href="/manifest.webmanifest">

        {{-- Read once by resources/js/lib/i18n.ts before any page module runs. --}}
        <script type="application/json" id="i18n" nonce="{{ Vite::cspNonce() }}">@json(['locale' => app()->getLocale(), 'messages' => [...trans('ui'), 'account' => trans('account')]], JSON_HEX_TAG | JSON_HEX_AMP)</script>

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>

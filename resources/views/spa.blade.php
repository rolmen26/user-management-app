<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name') }}</title>
        @viteReactRefresh
        @vite('resources/js/app.tsx')
    </head>
    <body class="bg-slate-50 text-slate-900 antialiased">
        <div id="root"></div>
        <noscript>Esta aplicación requiere JavaScript.</noscript>
    </body>
</html>

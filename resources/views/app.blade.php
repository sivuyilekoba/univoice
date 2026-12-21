<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <meta name="theme-color" content="#f9fafc">

        {{-- Inline script to apply the saved appearance before first paint --}}
        <script>
            (function() {
                var appearance = '{{ $appearance ?? "system" }}';
                var search = new URLSearchParams(window.location.search);
                var queryTheme = search.get('theme');

                if (queryTheme === 'light' || queryTheme === 'dark') {
                    appearance = queryTheme;
                } else {
                    try {
                        var stored = window.localStorage.getItem('appearance');

                        if (stored === 'light' || stored === 'dark' || stored === 'system') {
                            appearance = stored;
                        }
                    } catch (error) {
                        // Storage can be blocked; fall back to the SSR value.
                    }
                }

                var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                var resolved = appearance === 'system'
                    ? (prefersDark ? 'dark' : 'light')
                    : appearance;

                document.documentElement.classList.toggle('dark', resolved === 'dark');

                var colorScheme = document.querySelector('meta[name="color-scheme"]');

                if (colorScheme) {
                    colorScheme.content = appearance === 'system' ? 'light dark' : appearance;
                }

                var themeColor = document.querySelector('meta[name="theme-color"]');

                if (themeColor) {
                    themeColor.content = resolved === 'dark' ? '#0a0d13' : '#f9fafc';
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(0.985 0.003 260);
            }

            html.dark {
                background-color: oklch(0.16 0.012 262);
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Univoice') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>

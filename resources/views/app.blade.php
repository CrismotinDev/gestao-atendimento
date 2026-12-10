<!DOCTYPE html>
<html lang="pt-BR" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0e1729">
        <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
        <meta http-equiv="Pragma" content="no-cache">
        <meta http-equiv="Expires" content="0">

        <style>
            /* Bootstrap do tema Vuetify: evita o flash do tema claro antes do Vue montar. */
            :root {
                --v-theme-background: 14, 23, 41;
                --v-theme-surface: 29, 42, 61;
                --v-theme-surface-variant: 52, 64, 84;
                --v-theme-on-background: 245, 247, 251;
                --v-theme-on-surface: 245, 247, 251;
                --v-theme-on-surface-variant: 245, 247, 251;
                --v-theme-primary: 240, 107, 36;
                --v-theme-on-primary: 255, 255, 255;
                --v-theme-secondary: 37, 51, 72;
                --v-theme-on-secondary: 245, 247, 251;
                --v-theme-error: 243, 129, 118;
                --v-theme-on-error: 255, 255, 255;
                --v-theme-success: 117, 210, 156;
                --v-theme-on-success: 0, 0, 0;
                --v-theme-info: 148, 185, 239;
                --v-theme-on-info: 0, 0, 0;
                --v-theme-warning: 255, 177, 92;
                --v-theme-on-warning: 0, 0, 0;
                --v-border-color: 59, 72, 92;
                --v-border-opacity: 1;
                --v-high-emphasis-opacity: .94;
                --v-medium-emphasis-opacity: .68;
            }

            html,
            body,
            #app,
            .v-application,
            .v-application__wrap {
                margin: 0;
                min-height: 100%;
                background: #0e1729 !important;
                color: #f5f7fb !important;
            }

            body {
                min-height: 100vh;
            }

            #app,
            .v-application__wrap {
                min-height: 100vh;
            }

            #app:empty {
                background: #0e1729 !important;
            }
        </style>

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body>
        <x-inertia::app />
    </body>
</html>

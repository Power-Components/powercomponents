<!DOCTYPE html>
<html lang="en" @class(['dark' => $theme === 'dark']) style="color-scheme: {{ $theme }}; background: transparent">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>PowerGrid Table Builder preview</title>
    {{-- PowerGrid plugins inline scripts that call window.pgAlpine before the deferred Vite bundle runs. --}}
    <script>{!! file_get_contents(base_path('vendor/power-components/livewire-powergrid/resources/js/pg-alpine.js')) !!}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-transparent p-px font-sans text-zinc-800 antialiased dark:text-zinc-200">
    @if ($spec['opts']['edit'] || $spec['opts']['delete'])
        <livewire:builder-table-with-actions :spec="$spec" />
    @else
        <livewire:builder-table :spec="$spec" />
    @endif

    <div
        x-data="{ message: '', timer: null }"
        x-on:playground-toast.window="message = $event.detail.message; clearTimeout(timer); timer = setTimeout(() => message = '', 2500)"
        x-show="message"
        x-cloak
        x-text="message"
        class="mt-2 font-mono text-xs text-zinc-500 dark:text-zinc-400"
    ></div>

    <script>
        // Tell the docs page how tall the table is, so the iframe never scrolls.
        (() => {
            const origins = @json($docsOrigins);
            const send = () => origins.forEach((origin) => {
                try {
                    window.parent.postMessage({ type: 'pg-playground:height', height: Math.ceil(document.body.getBoundingClientRect().height) }, origin);
                } catch (e) {}
            });
            new ResizeObserver(send).observe(document.body);
            window.addEventListener('load', send);
        })();
    </script>
</body>
</html>

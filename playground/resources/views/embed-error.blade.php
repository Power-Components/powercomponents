<!DOCTYPE html>
<html lang="en" @class(['dark' => $theme === 'dark'])>
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex, nofollow">
    <title>Invalid table</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-transparent p-4 font-sans text-sm text-zinc-700 dark:text-zinc-300">
    <p class="font-semibold">This table can't be previewed live yet:</p>
    <ul class="mt-2 list-disc pl-5">
        @foreach (collect($errors)->flatten()->unique()->take(5) as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
</body>
</html>

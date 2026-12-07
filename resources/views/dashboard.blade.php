<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#003e29">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <title>Dashboard | {{ Site::name() }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <script>
        // Applies the saved theme before first paint (dark by default).
        try {
            if (localStorage.getItem('mc-dashboard-theme') === 'light') document.documentElement.classList.remove('dark')
        } catch {}
    </script>
    @viteReactRefresh
    @vite('resources/js/dashboard/main.tsx')
</head>
<body>
    <div id="root"></div>
</body>
</html>

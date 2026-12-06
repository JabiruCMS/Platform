{{--
    Fallback error pages, rendered by app/Exceptions/Handler.php when the frontend theme has no errors/404
    or errors/500 view (a theme's own views take precedence). Standalone on purpose: no theme layout,
    settings or DB access, so the error page itself cannot fail.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #2c3e50; background: #f5f7f8; }
        main { text-align: center; padding: 2rem; }
        .code { font-size: 4rem; font-weight: 700; margin: 0; color: #95a5a6; }
        h1 { font-size: 1.5rem; margin: .5rem 0 1rem; }
        a { color: #18bc9c; }
    </style>
</head>
<body>
<main>
    <p class="code">@yield('code')</p>
    <h1>@yield('title')</h1>
    <p>@yield('message')</p>
    <p><a href="{{ url('/') }}">{{ config('app.name') }}</a></p>
</main>
</body>
</html>

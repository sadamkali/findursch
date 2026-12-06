<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Page not found — FindURSCH</title>
    <meta name="description" content="We could not find the page you were looking for. Search FindURSCH or return to the homepage.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site-header.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/site-footer.css') }}?v=6">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; color: #1b2420; font: 15px/1.6 Inter,system-ui,sans-serif; }
        .error-shell { display: grid; min-height: 48vh; place-items: center; padding: 64px 24px; background: #f5f8f6; }
        .error-card { width: min(100%, 680px); padding: 44px; border: 1px solid #e4e8e6; border-radius: 20px; background: #fff; text-align: center; box-shadow: 0 14px 44px rgba(5,42,34,.07); }
        .error-code { display: inline-block; margin-bottom: 12px; color: #0c5a49; font-size: 12px; font-weight: 800; letter-spacing: .14em; }
        .error-card h1 { margin: 0 0 12px; color: #0c5a49; font: 700 clamp(28px,4vw,40px)/1.15 "Playfair Display",Georgia,serif; }
        .error-card p { margin: 0 auto 24px; max-width: 52ch; color: #5d6b65; }
        .error-search { display: flex; gap: 8px; width: min(100%, 520px); margin: 0 auto 18px; }
        .error-search input { flex: 1; min-width: 0; height: 44px; padding: 0 12px; border: 1px solid #d6dcd9; border-radius: 8px; font: inherit; }
        .error-search button { min-height: 44px; padding: 0 16px; border: 0; border-radius: 8px; background: #0c5a49; color: #fff; font-weight: 700; cursor: pointer; }
        .error-action { color: #0c5a49; font-weight: 700; text-decoration: underline; text-underline-offset: 3px; }
        @media(max-width:600px){.error-card{padding:32px 22px}.error-search{flex-direction:column}.error-search button{width:100%}}
    </style>
</head>
<body>
    <x-site-header :livewire-navigation="false" />
    <main class="error-shell">
        <section class="error-card" aria-labelledby="error-title">
            <span class="error-code">404 · PAGE NOT FOUND</span>
            <h1 id="error-title">We could not find that page</h1>
            <p>The address may have changed, or the page may have been removed. Search for a school or return to the homepage.</p>
            <form class="error-search" action="{{ route('schools.index') }}" method="GET" role="search">
                <input type="search" name="q" placeholder="Search schools across Uganda" aria-label="Search schools">
                <button type="submit">Search schools</button>
            </form>
            <a class="error-action" href="{{ route('home') }}">Go to the homepage</a>
        </section>
    </main>
    <x-site-footer />
</body>
</html>

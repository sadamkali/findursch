<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Access restricted — FindURSCH</title>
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
        .error-action { display: inline-flex; min-height: 44px; align-items: center; justify-content: center; padding: 0 22px; border-radius: 8px; background: #0c5a49; color: #fff; font-weight: 700; text-decoration: none; }
        .error-action:hover { background: #083f33; }
        @media(max-width:600px){.error-card{padding:32px 22px}}
    </style>
</head>
<body>
    <x-site-header :livewire-navigation="false" />
    <main class="error-shell">
        <section class="error-card" aria-labelledby="error-title">
            <span class="error-code">403 · ACCESS RESTRICTED</span>
            <h1 id="error-title">You do not have access to this page</h1>
            <p>{{ $exception->getMessage() ?: 'Your account does not have permission to open this page. Return to FindURSCH or contact support if you believe this is an error.' }}</p>
            <a class="error-action" href="{{ route('home') }}">Back to FindURSCH</a>
        </section>
    </main>
    <x-site-footer />
</body>
</html>

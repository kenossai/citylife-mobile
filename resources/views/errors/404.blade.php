<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Not found</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; padding: 32px; box-sizing: border-box; text-align: center; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #fff; color: #191919; }
        p { margin: 0 0 12px; color: #6b6b70; }
        a, button { width: 100%; max-width: 260px; padding: 14px; border-radius: 999px; border: 1px solid #d4d4d8; background: transparent; color: inherit; font: inherit; font-weight: 700; text-decoration: none; box-sizing: border-box; }
        a { background: #191919; border-color: #191919; color: #fff; }
        @media (prefers-color-scheme: dark) {
            body { background: #0b0b0b; color: #f4f4f5; }
            a { background: #f4f4f5; border-color: #f4f4f5; color: #111; }
            button { border-color: #3a3a3d; }
        }
    </style>
</head>
<body>
    <h1>We can't find that</h1>
    <p>It may have been removed or renamed.</p>
    <a href="{{ route('home') }}">Go to Home</a>
    <button type="button" onclick="window.history.back()">Go back</button>
</body>
</html>

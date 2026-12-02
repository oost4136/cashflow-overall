<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>You're Offline - CashFlow Circle</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            font-family: 'Segoe UI', sans-serif;
            text-align: center;
            padding: 1.5rem;
        }
        .card {
            background: #ffffff;
            border-radius: 16px;
            padding: 2.5rem 2rem;
            max-width: 360px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .icon {
            font-size: 3rem;
            color: #2563eb;
        }
        h1 { font-size: 1.3rem; margin: 1rem 0 0.5rem; color: #0f172a; }
        p { color: #64748b; margin: 0 0 1.5rem; }
        .btn {
            display: inline-block;
            background: #2563eb;
            color: #ffffff;
            text-decoration: none;
            padding: 0.6rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">&#128564;</div>
        <h1>You're offline</h1>
        <p>It looks like you lost your internet connection. Check your connection and try again.</p>
        <a class="btn" href="/">Try again</a>
    </div>
    <script>
        window.addEventListener('online', function () { window.location.reload(); });
    </script>
</body>
</html>

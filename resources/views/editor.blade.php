<!DOCTYPE html>
<html>
<head>
    <title>WAUTO Editor</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        body { font-family: sans-serif; margin: 0; padding: 0; background-color: #f3f4f6; }
        .header { background: white; padding: 1rem 2rem; border-bottom: 1px solid #e5e7eb; margin-bottom: 2rem; }
        .header h1 { margin: 0; font-size: 1.5rem; color: #111827; }
    </style>
</head>
<body>
    <div class="header">
        <h1>WAUTO</h1>
    </div>

    <div id="app">
        <trilingual-editor :tenant-id="{{ $tenantId ?? 1 }}"></trilingual-editor>
    </div>

    <script src="{{ asset('js/app.js') }}"></script>
</body>
</html>

<!DOCTYPE html>
<html>
<head>
    <title>WAUTO Editor</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div id="app">
        <trilingual-editor :tenant-id="{{ $tenantId ?? 1 }}"></trilingual-editor>
    </div>
    <script src="{{ asset('js/app.js') }}"></script>
</body>
</html>

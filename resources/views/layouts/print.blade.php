<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>@yield('title') · Dormly</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>@media print{.no-print{display:none!important}} body{background:#fff}</style>
</head>
<body class="p-4">
<div class="no-print mb-3"><button class="btn btn-primary" onclick="window.print()">Print</button> <a class="btn btn-outline-secondary" href="javascript:history.back()">Back</a></div>
@yield('content')
</body>
</html>

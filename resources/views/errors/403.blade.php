<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied — RNR Infra Admin</title>
    <link rel="icon" type="image/png" sizes="180x180" href="{{ asset('uploads/brand/favicon.png') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/rnr-tailwind.css') }}?v={{ @filemtime(public_path('css/rnr-tailwind.css')) ?: '1' }}">
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-md w-full p-8 text-center">
        <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center text-2xl font-extrabold">
            403
        </div>
        <h1 class="text-2xl font-extrabold text-[#0d1b2a] mb-2">Permission Required</h1>
        <p class="text-sm text-slate-600 mb-6">
            {{ $exception->getMessage() ?: 'You do not have permission to access this section or perform this action.' }}
        </p>
        <div class="flex flex-wrap justify-center gap-3">
            <a href="{{ route('admin.dashboard') }}" class="px-5 py-2.5 rounded-xl bg-[#09121d] hover:bg-cyan-600 text-white text-sm font-bold transition">
                &larr; Back to Dashboard
            </a>
            <a href="{{ route('home') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-bold transition">
                View Website
            </a>
        </div>
    </div>
</body>
</html>

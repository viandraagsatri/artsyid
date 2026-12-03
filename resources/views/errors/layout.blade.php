<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') - @yield('title') | Artsy ID</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css'])
</head>
<body class="min-h-dvh bg-bg-light text-slate-body font-heading antialiased flex items-center justify-center p-4 sm:p-6">
    <main class="w-full max-w-md bg-white rounded-2xl border border-stone-200/90 shadow-xs p-6 sm:p-8 space-y-6">
        <header>
            <a href="{{ url('/') }}"
                class="inline-flex items-center gap-2.5 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark">
                <img src="{{ asset('images/logo-artsy.png') }}" alt="Artsy ID" width="32" height="32"
                    class="h-8 w-8 object-contain">
                <span class="text-base font-extrabold font-heading text-slate-dark tracking-tight leading-none">
                    Artsy<span class="text-amber-500">.ID</span>
                </span>
            </a>
        </header>

        <section>
            <p class="text-5xl font-extrabold text-slate-dark tracking-tight tabular-nums">@yield('code')</p>
            <h1 class="text-lg sm:text-xl font-bold text-slate-dark mt-2">@yield('heading')</h1>
            <p class="text-sm text-slate-muted leading-relaxed mt-2 font-sans">@yield('message')</p>
        </section>

        <div class="flex flex-col sm:flex-row gap-2.5 pt-4 border-t border-stone-100">
            @yield('actions')
        </div>
    </main>
</body>
</html>

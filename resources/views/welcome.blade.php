<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        @include('partials.site-icons')
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>School Report Portal</title>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#f4f6fb] text-[#14286b] antialiased">
        <div class="mx-auto flex min-h-screen max-w-5xl flex-col px-6 py-8">
            <header class="flex items-center gap-3">
                <img src="{{ asset('images/school-logo.png') }}" alt="David Livingstone Memorial High School" class="h-9 w-auto" />
                <span class="font-display text-lg">School Report Portal <em class="ml-2 text-sm font-normal text-[#1e3a8a]">&mdash; We can do it.</em></span>

                <nav class="ml-auto flex items-center gap-3 text-sm">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="rounded-lg bg-[#14286b] px-4 py-2 text-white hover:bg-[#1e3a8a]">Open portal</a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-lg bg-[#14286b] px-4 py-2 text-white hover:bg-[#1e3a8a]">Sign in</a>
                    @endauth
                </nav>
            </header>

            <main class="grid flex-1 items-center gap-10 py-16 lg:grid-cols-2">
                <section>
                    <p class="text-xs font-semibold uppercase tracking-widest text-[#1e3a8a]">Term reporting, simplified</p>
                    <h1 class="font-display mt-3 text-5xl leading-tight">Marks in, reports out.</h1>
                    <p class="mt-5 max-w-md text-[#4b6478]">
                        Record marks by class and subject, compile term reports, approve them, and publish them to parents in one place.
                    </p>
                    <div class="mt-8 flex gap-3">
                        @auth
                            <a href="{{ url('/dashboard') }}" class="rounded-lg bg-[#d62b2b] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#b52222]">Go to dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="rounded-lg bg-[#d62b2b] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#b52222]">Sign in</a>
                        @endauth
                    </div>
                </section>

                <section class="paper-card grid gap-4 p-6">
                    <div class="rounded-xl bg-[#e3e9f7] p-5">
                        <p class="text-xs uppercase tracking-widest text-[#1e3a8a]">Published to parents</p>
                        <p class="font-display mt-1 text-4xl">Every term</p>
                    </div>
                    <div class="grid grid-cols-3 gap-3 text-center text-sm">
                        <div class="rounded-xl border border-[#dde3ee] p-4"><p class="font-display text-2xl">Draft</p><p class="text-[#4b6478]">Compile</p></div>
                        <div class="rounded-xl border border-[#dde3ee] p-4"><p class="font-display text-2xl">Review</p><p class="text-[#4b6478]">Approve</p></div>
                        <div class="rounded-xl border border-[#dde3ee] p-4"><p class="font-display text-2xl">Live</p><p class="text-[#4b6478]">Publish</p></div>
                    </div>
                </section>
            </main>
        </div>
    </body>
</html>

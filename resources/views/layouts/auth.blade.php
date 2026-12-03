<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        @include('partials.site-icons')
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'School Report Portal') · School Report Portal</title>

        {!! \Illuminate\Support\Facades\Vite::fonts() !!}

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#f4f6fb] text-[#14286b] antialiased">
        <div class="mx-auto grid min-h-screen max-w-5xl items-center gap-10 px-6 py-10 lg:grid-cols-2">
            <div class="hidden lg:block">
                <a href="{{ url('/') }}" class="flex items-center gap-3">
                    <img src="{{ asset('images/school-logo.png') }}" alt="David Livingstone Memorial High School" class="h-12 w-auto" />
                    <span class="font-display text-lg">School Report Portal</span>
                </a>
                <p class="mt-2 text-sm font-semibold italic text-[#1e3a8a]">We can do it.</p>
                <p class="font-display mt-10 text-4xl leading-tight">Every mark, every term, in one place.</p>
                <p class="mt-4 max-w-sm text-[#4b6478]">Sign in to record marks, compile reports and share them with parents.</p>
            </div>

            <main class="paper-card w-full max-w-md justify-self-center p-8">
                <p class="lg:hidden mb-6 font-display text-lg">School Report Portal</p>
                <h1 class="font-display text-2xl">@yield('heading')</h1>
                @hasSection('subheading')
                    <p class="mt-1 mb-6 text-sm text-[#4b6478]">@yield('subheading')</p>
                @endif

                @if (session('status'))
                    <div class="mb-4 rounded-lg border border-[#c5d2ec] bg-[#e3e9f7] px-4 py-2 text-sm text-[#1e3a8a]">
                        {{ session('status') }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </body>
</html>

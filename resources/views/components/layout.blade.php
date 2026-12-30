<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'JobHunter') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
        <header class="border-b border-slate-200 bg-white">
            <nav class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6">
                <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="font-semibold text-slate-950">
                    JobHunter
                </a>

                @auth
                    <div class="flex items-center gap-4">
                        <a href="{{ route('cvs.index') }}" class="hidden text-sm font-medium text-slate-700 hover:text-slate-950 sm:inline">CV Saya</a>
                        <a href="{{ route('discovery.index') }}" class="hidden text-sm font-medium text-slate-700 hover:text-slate-950 sm:inline">Pencarian</a>
                        <a href="{{ route('jobs.index') }}" class="hidden text-sm font-medium text-slate-700 hover:text-slate-950 sm:inline">Lowongan</a>
                        <a href="{{ route('ai.documents.index') }}" class="hidden text-sm font-medium text-slate-700 hover:text-slate-950 sm:inline">Draf</a>
                        <a href="{{ route('applications.index') }}" class="hidden text-sm font-medium text-slate-700 hover:text-slate-950 sm:inline">Lamaran</a>
                        <a href="{{ route('connected-browser.index') }}" class="hidden text-sm font-medium text-slate-700 hover:text-slate-950 sm:inline">Browser</a>
                        <span class="hidden text-sm text-slate-600 sm:inline">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                                Keluar
                            </button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-medium text-slate-700 hover:text-slate-950">Masuk</a>
                @endauth
            </nav>
        </header>

        <main class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6">
            {{ $slot }}
        </main>
    </body>
</html>

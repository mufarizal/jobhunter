<x-layout title="Masuk - JobHunter">
    <div class="mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-2xl font-semibold">Masuk</h1>
        <p class="mt-2 text-sm text-slate-600">Lanjutkan ke JobHunter.</p>

        @if (session('status'))
            <p class="mt-4 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-700">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 grid gap-5">
            @csrf

            <label class="grid gap-2 text-sm font-medium text-slate-700">
                Kata sandi
                <input type="password" name="password" required autofocus autocomplete="current-password"
                    class="rounded-lg border border-slate-300 px-3 py-2 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                @error('password')<span class="text-sm font-normal text-red-600">{{ $message }}</span>@enderror
            </label>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-blue-600">
                Ingat saya
            </label>

            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 font-medium text-white hover:bg-blue-700">
                Masuk
            </button>
        </form>
    </div>
</x-layout>

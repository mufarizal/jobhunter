<x-layout title="Dashboard - JobHunter">
    <section class="grid gap-6">
        <div>
            <p class="text-sm font-medium text-blue-700">Dashboard</p>
            <h1 class="mt-1 text-3xl font-semibold">Selamat datang, {{ auth()->user()->name }}</h1>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-sm text-slate-600">Lowongan baru</p>
                <p class="mt-2 text-2xl font-semibold">0</p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-sm text-slate-600">Lamaran aktif</p>
                <p class="mt-2 text-2xl font-semibold">0</p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-sm text-slate-600">CV tersimpan</p>
                <p class="mt-2 text-2xl font-semibold">0</p>
            </article>
        </div>
    </section>
</x-layout>

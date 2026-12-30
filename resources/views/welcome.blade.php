<x-layout title="JobHunter">
    <section class="mx-auto max-w-3xl py-12 text-center sm:py-20">
        <p class="text-sm font-semibold uppercase tracking-wider text-blue-700">AI-Powered Job Discovery</p>
        <h1 class="mt-4 text-4xl font-semibold tracking-tight sm:text-5xl">Temukan dan kelola peluang kerja</h1>
        <p class="mx-auto mt-5 max-w-2xl text-lg text-slate-600">
            JobHunter membantu menemukan lowongan, memahami kecocokan CV, dan menyiapkan materi lamaran.
        </p>

        @guest
            <a href="{{ route('login') }}" class="mt-8 inline-block rounded-lg bg-blue-600 px-5 py-3 font-medium text-white hover:bg-blue-700">Masuk</a>
        @else
            <a href="{{ route('dashboard') }}" class="mt-8 inline-block rounded-lg bg-blue-600 px-5 py-3 font-medium text-white hover:bg-blue-700">Buka dashboard</a>
        @endguest
    </section>
</x-layout>

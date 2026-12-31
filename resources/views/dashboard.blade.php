<x-layout title="Dashboard - JobHunter">
    <section class="grid gap-6">
        <div>
            <p class="text-sm font-medium text-blue-700">Dashboard</p>
            <h1 class="mt-1 text-3xl font-semibold">Selamat datang, {{ auth()->user()->name }}</h1>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-sm text-slate-600">Lowongan baru</p>
                <p class="mt-2 text-2xl font-semibold">{{ $newJobsCount }}</p>
                <p class="mt-1 text-xs text-slate-500">Dalam 24 jam terakhir</p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-sm text-slate-600">Lamaran aktif</p>
                <p class="mt-2 text-2xl font-semibold">{{ $activeApplicationsCount }}</p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-sm text-slate-600">CV tersimpan</p>
                <p class="mt-2 text-2xl font-semibold">{{ $cvCount }}</p>
            </article>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Lowongan terbaru</h2>
                    <a href="{{ route('jobs.index') }}" class="text-sm font-medium text-blue-700">Lihat semua</a>
                </div>
                <div class="mt-4 grid gap-3">
                    @forelse ($newJobs as $job)
                        <a href="{{ route('jobs.show', $job) }}" class="rounded-lg border border-slate-200 p-4 hover:bg-slate-50">
                            <p class="font-medium">{{ $job->title }}</p>
                            <p class="mt-1 text-sm text-slate-600">{{ $job->company }} · {{ $job->location ?: 'Lokasi tidak dicatat' }}</p>
                        </a>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada lowongan ditemukan.</p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Aktivitas pencarian</h2>
                    <a href="{{ route('discovery.index') }}" class="text-sm font-medium text-blue-700">Kelola</a>
                </div>
                <div class="mt-4 grid gap-3">
                    @forelse ($latestRuns as $run)
                        <div class="rounded-lg border border-slate-200 p-4">
                            <p class="text-sm font-medium">{{ $run->started_at->copy()->timezone(config('app.display_timezone'))->format('d M Y H:i T') }} · {{ ucfirst($run->status) }}</p>
                            <p class="mt-1 text-sm text-slate-600">{{ $run->result_count }} hasil diproses</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada pencarian.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </section>
</x-layout>

<x-layout title="Lowongan - JobHunter">
    <div>
        <p class="text-sm font-medium text-blue-700">Job Listings</p>
        <h1 class="mt-1 text-3xl font-semibold">Lowongan</h1>
    </div>

    <form method="GET" action="{{ route('jobs.index') }}" class="mt-6 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
        <label class="grid gap-1 text-xs font-medium text-slate-600">
            Cari
            <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Judul, perusahaan, lokasi"
                class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="grid gap-1 text-xs font-medium text-slate-600">
            Lokasi
            <input type="text" name="location" value="{{ $filters['location'] }}" placeholder="Remote"
                class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="grid gap-1 text-xs font-medium text-slate-600">
            Jenis kerja
            <select name="work_type" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua</option>
                @foreach (['Onsite', 'Hybrid', 'Remote'] as $workType)
                    <option value="{{ $workType }}" @selected($filters['work_type'] === $workType)>{{ $workType }}</option>
                @endforeach
            </select>
        </label>
        <label class="grid gap-1 text-xs font-medium text-slate-600">
            Score minimum
            <input type="number" name="min_score" min="0" max="100" value="{{ $filters['min_score'] ?: '' }}"
                class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="grid gap-1 text-xs font-medium text-slate-600">
            Urutkan
            <select name="sort" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="" @selected($filters['sort'] === '')>Terbaru</option>
                <option value="oldest" @selected($filters['sort'] === 'oldest')>Terlama</option>
                <option value="company" @selected($filters['sort'] === 'company')>Perusahaan</option>
                <option value="score" @selected($filters['sort'] === 'score')>Score tertinggi</option>
            </select>
        </label>
        <div class="sm:col-span-2 lg:col-span-5">
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Terapkan filter</button>
            <a href="{{ route('jobs.index') }}" class="ml-2 text-sm font-medium text-slate-600">Reset</a>
        </div>
    </form>

    <div class="mt-6 grid gap-4">
        @forelse ($jobs as $job)
            @php
                $latestMatch = $job->matches->sortByDesc('score')->first();
            @endphp
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <a href="{{ route('jobs.show', $job) }}" class="text-lg font-semibold text-slate-950">{{ $job->title }}</a>
                        <p class="mt-1 text-sm text-slate-600">{{ $job->company }} · {{ $job->location ?: 'Lokasi tidak dicatat' }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ $job->work_type ?: 'Remote' }}</p>
                    </div>
                    @if ($latestMatch)
                        <span class="rounded-full bg-blue-50 px-3 py-1 text-sm font-semibold text-blue-700">
                            Estimasi {{ $latestMatch->score }}%
                        </span>
                    @else
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-sm text-slate-600">Belum dinilai</span>
                    @endif
                </div>
                @if ($job->sourceListings->isNotEmpty())
                    <div class="mt-4 flex flex-wrap gap-3">
                        @foreach ($job->sourceListings as $sourceListing)
                            <a href="{{ $sourceListing->source_url }}" target="_blank" rel="noopener noreferrer"
                                class="text-sm font-medium text-blue-700 underline">
                                Buka sumber {{ $sourceListing->source->name }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <p class="text-slate-600">Tidak ada lowongan yang cocok dengan filter.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $jobs->links() }}</div>
</x-layout>

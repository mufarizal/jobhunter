<x-layout title="Application Tracker - JobHunter">
    <div>
        <p class="text-sm font-medium text-blue-700">Application Tracker</p>
        <h1 class="mt-1 text-3xl font-semibold">Lamaran Saya</h1>
    </div>

    @if (session('status'))
        <p class="mt-6 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</p>
    @endif

    <form method="GET" action="{{ route('applications.index') }}" class="mt-6 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-3">
        <label class="grid gap-1 text-xs font-medium text-slate-600">
            Cari
            <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Judul atau perusahaan"
                class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="grid gap-1 text-xs font-medium text-slate-600">
            Status
            <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex items-end gap-3">
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Filter</button>
            <a href="{{ route('applications.index') }}" class="text-sm font-medium text-slate-600">Reset</a>
        </div>
    </form>

    <div class="mt-6 grid gap-4">
        @forelse ($applications as $application)
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <a href="{{ route('jobs.show', $application->jobListing) }}" class="text-lg font-semibold">{{ $application->jobListing->title }}</a>
                        <p class="mt-1 text-sm text-slate-600">{{ $application->jobListing->company }}</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">{{ ucfirst($application->status) }}</span>
                </div>

                <form method="POST" action="{{ route('applications.update', $application) }}" class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @csrf
                    @method('PUT')
                    <label class="grid gap-1 text-xs font-medium text-slate-600">
                        Status
                        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected($application->status === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="grid gap-1 text-xs font-medium text-slate-600">
                        Tanggal applied
                        <input type="date" name="applied_at" value="{{ optional($application->applied_at)->format('Y-m-d') }}"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </label>
                    <label class="grid gap-1 text-xs font-medium text-slate-600 sm:col-span-2">
                        Catatan
                        <input type="text" name="notes" value="{{ $application->notes }}" maxlength="5000"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </label>
                    <button type="submit" class="h-fit self-end rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Simpan</button>
                </form>

                @if ($application->statusHistories->isNotEmpty())
                    <div class="mt-4 border-t border-slate-100 pt-4">
                        <p class="text-xs font-semibold uppercase text-slate-500">Riwayat status</p>
                        <div class="mt-2 grid gap-1">
                            @foreach ($application->statusHistories->sortByDesc('changed_at') as $history)
                                <p class="text-xs text-slate-600">
                                    {{ $history->changed_at->copy()->timezone(config('app.display_timezone'))->format('d M Y H:i T') }} —
                                    {{ $history->old_status ? ucfirst($history->old_status).' → ' : '' }}{{ ucfirst($history->new_status) }}
                                </p>
                            @endforeach
                        </div>
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-600">
                Belum ada application record.
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $applications->links() }}</div>
</x-layout>

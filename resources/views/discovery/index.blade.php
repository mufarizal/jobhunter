<x-layout title="Pencarian Pekerjaan - JobHunter">
    <div>
        <p class="text-sm font-medium text-blue-700">Job Discovery</p>
        <h1 class="mt-1 text-3xl font-semibold">Pencarian Pekerjaan</h1>
    </div>

    @if (session('status'))
        <p class="mt-6 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</p>
    @endif
    @error('search')
        <p class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>
    @enderror

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="text-lg font-semibold">Keyword</h2>
            <form method="POST" action="{{ route('discovery.keywords.store') }}" class="mt-4 flex gap-2">
                @csrf
                <input type="text" name="keyword" value="{{ old('keyword') }}" required maxlength="100" placeholder="PHP Developer"
                    class="min-w-0 grow rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white">Tambah</button>
            </form>
            @error('keyword')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
            <div class="mt-5 grid gap-2">
                @forelse ($keywords as $keyword)
                    <div class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2">
                        <span class="text-sm">{{ $keyword->keyword }}</span>
                        <form method="POST" action="{{ route('discovery.keywords.destroy', $keyword) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-medium text-red-700">Hapus</button>
                        </form>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada keyword.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="text-lg font-semibold">Lokasi</h2>
            <form method="POST" action="{{ route('discovery.locations.store') }}" class="mt-4 flex gap-2">
                @csrf
                <input type="text" name="location" value="{{ old('location') }}" required maxlength="100" placeholder="Remote"
                    class="min-w-0 grow rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white">Tambah</button>
            </form>
            @error('location')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
            <div class="mt-5 grid gap-2">
                @forelse ($locations as $location)
                    <div class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2">
                        <span class="text-sm">{{ $location->location }}</span>
                        <form method="POST" action="{{ route('discovery.locations.destroy', $location) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-medium text-red-700">Hapus</button>
                        </form>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada lokasi.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="text-lg font-semibold">Preferensi</h2>
            <form method="POST" action="{{ route('discovery.preferences.update') }}" class="mt-4 grid gap-4">
                @csrf
                @method('PUT')
                <fieldset class="grid gap-2 text-sm">
                    <legend class="font-medium text-slate-700">Jenis kerja</legend>
                    @foreach (['Onsite', 'Hybrid', 'Remote'] as $workType)
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="work_preferences[]" value="{{ $workType }}"
                                @checked(in_array($workType, $preference->work_preferences ?? [], true))
                                class="rounded border-slate-300">
                            {{ $workType }}
                        </label>
                    @endforeach
                </fieldset>
                <label class="grid gap-2 text-sm font-medium text-slate-700">
                    Interval pencarian
                    <input type="number" name="default_interval_hours" min="1" max="168"
                        value="{{ old('default_interval_hours', $preference->default_interval_hours) }}"
                        class="rounded-lg border border-slate-300 px-3 py-2">
                    <span class="text-xs font-normal text-slate-500">Jam (1–168). Contoh: 24 untuk sekali sehari.</span>
                </label>
                <label class="grid gap-2 text-sm font-medium text-slate-700">
                    Bahasa
                    <select name="locale" class="rounded-lg border border-slate-300 px-3 py-2">
                        <option value="id" @selected($preference->locale === 'id')>Indonesia</option>
                        <option value="en" @selected($preference->locale === 'en')>English</option>
                    </select>
                </label>
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-medium text-white">Simpan preferensi</button>
            </form>
        </section>
    </div>

    <section class="mt-8 rounded-xl border border-slate-200 bg-white p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold">Pencarian manual</h2>
                <p class="mt-1 text-sm text-slate-600">Sumber terintegrasi: Remotive, Jobicy, Arbeitnow, dan Remote OK.</p>
            </div>
            <form method="POST" action="{{ route('discovery.search') }}">
                @csrf
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700">
                    Cari sekarang
                </button>
            </form>
        </div>
    </section>

    <section class="mt-8">
        <h2 class="text-lg font-semibold">Riwayat pencarian</h2>
        <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-white">
            @forelse ($runs as $run)
                <div class="grid gap-2 border-b border-slate-100 px-5 py-4 last:border-0 sm:grid-cols-4 sm:items-center">
                    <span class="text-sm font-medium">{{ $run->started_at->copy()->timezone(config('app.display_timezone'))->format('d M Y H:i T') }}</span>
                    <span class="text-sm text-slate-600">{{ $run->status }}</span>
                    <span class="text-sm text-slate-600">{{ $run->result_count }} hasil diproses</span>
                    <span class="text-sm text-red-600">{{ $run->error_summary ?: '' }}</span>
                </div>
            @empty
                <p class="px-5 py-6 text-sm text-slate-500">Belum ada riwayat pencarian.</p>
            @endforelse
        </div>
    </section>
</x-layout>

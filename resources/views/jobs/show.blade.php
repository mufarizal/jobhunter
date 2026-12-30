<x-layout title="{{ $job->title }} - JobHunter">
    <a href="{{ route('jobs.index') }}" class="text-sm font-medium text-blue-700">← Semua lowongan</a>

    <div class="mt-4 grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <article class="rounded-xl border border-slate-200 bg-white p-6">
            <h1 class="text-3xl font-semibold">{{ $job->title }}</h1>
            <p class="mt-2 text-slate-600">{{ $job->company }} · {{ $job->location ?: 'Lokasi tidak dicatat' }}</p>

            <div class="mt-6">
                <h2 class="text-lg font-semibold">Deskripsi</h2>
                <div class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $job->description }}</div>
            </div>

            @if ($matches->isNotEmpty())
                <section class="mt-8 border-t border-slate-200 pt-6">
                    <h2 class="text-lg font-semibold">Hasil AI CV match</h2>
                    @foreach ($matches as $match)
                        @php
                            $explanation = json_decode((string) $match->explanation, true);
                        @endphp
                        <article class="mt-4 rounded-lg bg-blue-50 p-4">
                            <div class="flex items-center justify-between gap-3">
                                <p class="font-medium">{{ $match->cvVersion->profile->name }} — Versi {{ $match->cvVersion->version }}</p>
                                <span class="text-sm font-semibold text-blue-700">Estimasi {{ $match->score }}%</span>
                            </div>
                            <p class="mt-2 text-sm text-slate-700">{{ $explanation['summary'] ?? 'Ringkasan tidak tersedia.' }}</p>
                            @if (! empty($match->skill_gaps))
                                <p class="mt-3 text-sm text-slate-700"><strong>Skill gap / unknown:</strong> {{ implode(', ', $match->skill_gaps) }}</p>
                            @endif
                            <p class="mt-2 text-xs text-slate-500">Model: {{ $match->model }} · bukan probabilitas diterima kerja.</p>
                        </article>
                    @endforeach
                </section>
            @else
                <section class="mt-8 border-t border-slate-200 pt-6">
                    <h2 class="text-lg font-semibold">Hasil AI CV match</h2>
                    <p class="mt-2 text-sm text-slate-600">Lowongan ini belum memiliki match untuk CV aktif milik Anda.</p>
                </section>
            @endif
        </article>

        <aside class="grid content-start gap-4">
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="font-semibold">AI Application Assistant</h2>
                <a href="{{ route('ai.documents.create', $job) }}" class="mt-3 block rounded-lg bg-blue-600 px-3 py-2 text-center text-sm font-medium text-white">
                    Buat draf lamaran
                </a>
            </section>
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="font-semibold">Tautan sumber</h2>
                <div class="mt-3 grid gap-2">
                    @forelse ($job->sourceListings as $sourceListing)
                        <a href="{{ $sourceListing->source_url }}" target="_blank" rel="noopener noreferrer"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-center text-sm font-medium text-blue-700 hover:bg-slate-50">
                            Buka {{ $sourceListing->source->name }}
                        </a>
                    @empty
                        <p class="text-sm text-slate-500">Tidak ada URL sumber.</p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="font-semibold">Status lamaran</h2>
                @if ($application)
                    <p class="mt-3 text-sm text-slate-700">Status: <strong>{{ ucfirst($application->status) }}</strong></p>
                @else
                    <p class="mt-3 text-sm text-slate-600">Belum dicatat dalam Application Tracker.</p>
                    <form method="POST" action="{{ route('applications.interested', $job) }}" class="mt-3">
                        @csrf
                        <button type="submit" class="w-full rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white">Tandai Interested</button>
                    </form>
                @endif
                @if (! $application || $application->status !== 'applied')
                    <form method="POST" action="{{ route('applications.applied', $job) }}" class="mt-2">
                        @csrf
                        <button type="submit" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700">Tandai Applied</button>
                    </form>
                @endif
                <p class="mt-4 text-xs leading-5 text-slate-500">
                    JobHunter tidak mengirim lamaran atau mengklik Apply secara otomatis. Tinjau dan lakukan proses aplikasi secara manual.
                </p>
            </section>
        </aside>
    </div>
</x-layout>

<x-layout title="Draf Lamaran - JobHunter">
    <div class="flex items-center justify-between gap-4">
        <div>
            <p class="text-sm font-medium text-blue-700">AI Application Assistant</p>
            <h1 class="mt-1 text-3xl font-semibold">Draf Lamaran</h1>
        </div>
    </div>

    @if (session('status'))
        <p class="mt-6 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</p>
    @endif

    <div class="mt-8 grid gap-4">
        @forelse ($documents as $document)
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-medium uppercase text-slate-500">{{ str_replace('_', ' ', $document->type) }} · {{ strtoupper($document->language) }}</p>
                        <h2 class="mt-1 text-lg font-semibold">{{ $document->jobListing->title }}</h2>
                        <p class="mt-1 text-sm text-slate-600">{{ $document->jobListing->company }}</p>
                    </div>
                    <div class="flex gap-3">
                        <a href="{{ route('ai.documents.edit', $document) }}" class="text-sm font-medium text-blue-700">Tinjau/edit</a>
                        <a href="{{ route('ai.documents.download', $document) }}" class="text-sm font-medium text-slate-700">Unduh</a>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-600">
                Belum ada draf lamaran.
            </div>
        @endforelse
    </div>
</x-layout>

<x-layout title="Tinjau Draf - JobHunter">
    <a href="{{ route('ai.documents.index') }}" class="text-sm font-medium text-blue-700">← Semua draf</a>
    <h1 class="mt-4 text-3xl font-semibold">Tinjau Draf</h1>
    <p class="mt-2 text-sm text-slate-600">{{ str_replace('_', ' ', $document->type) }} · {{ $document->jobListing->title }}</p>

    @if (session('status'))
        <p class="mt-6 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('ai.documents.update', $document) }}" class="mt-6 grid gap-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @method('PUT')

        <label class="grid gap-2 text-sm font-medium text-slate-700">
            Isi draf
            <textarea name="content" required minlength="10" maxlength="50000" rows="24"
                class="rounded-lg border border-slate-300 px-3 py-3 font-mono text-sm">{{ old('content', $document->content) }}</textarea>
            @error('content')<span class="text-sm font-normal text-red-600">{{ $message }}</span>@enderror
        </label>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 font-medium text-white hover:bg-blue-700">Simpan perubahan</button>
            <a href="{{ route('ai.documents.download', $document) }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700">Unduh .txt</a>
        </div>
    </form>

    <form method="POST" action="{{ route('ai.documents.destroy', $document) }}" class="mt-6" onsubmit="return confirm('Hapus draf ini?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-sm font-medium text-red-700">Hapus draf</button>
    </form>
</x-layout>

<x-layout title="{{ $profile->name }} - JobHunter">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('cvs.index') }}" class="text-sm font-medium text-blue-700">← CV Saya</a>
            <h1 class="mt-2 text-3xl font-semibold">{{ $profile->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $profile->category ?: 'Tanpa kategori' }}</p>
        </div>
        <a href="{{ route('cvs.edit', $profile) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Edit</a>
    </div>

    @if (session('status'))
        <p class="mt-6 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</p>
    @endif

    <section class="mt-8 rounded-xl border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-semibold">Tambah versi baru</h2>
        <form method="POST" action="{{ route('cvs.versions.store', $profile) }}" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <label class="grid grow gap-2 text-sm font-medium text-slate-700">
                File PDF atau DOCX
                <input type="file" name="file" accept=".pdf,.docx" required
                    class="block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:font-medium file:text-slate-700">
            </label>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700">Tambah versi</button>
        </form>
        @error('file')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
    </section>

    <section class="mt-6">
        <h2 class="text-lg font-semibold">Versi CV</h2>
        <div class="mt-3 grid gap-3">
            @forelse ($profile->versions as $version)
                <article class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5">
                    <div>
                        <p class="font-medium">Versi {{ $version->version }}</p>
                        <p class="mt-1 text-sm text-slate-600">{{ $version->original_filename }} · {{ number_format($version->file_size / 1024, 1) }} KB</p>
                    </div>
                    <a href="{{ route('cvs.versions.download', [$profile, $version]) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Unduh
                    </a>
                </article>
            @empty
                <p class="text-sm text-slate-600">Belum ada versi CV.</p>
            @endforelse
        </div>
    </section>

    <form method="POST" action="{{ route('cvs.destroy', $profile) }}" class="mt-8" onsubmit="return confirm('Hapus CV beserta seluruh versinya?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-sm font-medium text-red-700">Hapus CV</button>
    </form>
</x-layout>

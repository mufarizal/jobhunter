<x-layout title="CV Saya - JobHunter">
    <div class="flex items-center justify-between gap-4">
        <div>
            <p class="text-sm font-medium text-blue-700">CV Management</p>
            <h1 class="mt-1 text-3xl font-semibold">CV Saya</h1>
        </div>
        <a href="{{ route('cvs.create') }}" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700">
            Unggah CV
        </a>
    </div>

    @if (session('status'))
        <p class="mt-6 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</p>
    @endif

    @if ($profiles->isEmpty())
        <div class="mt-8 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="text-slate-600">Belum ada CV yang tersimpan.</p>
            <a href="{{ route('cvs.create') }}" class="mt-4 inline-block text-sm font-medium text-blue-700">Unggah CV pertama</a>
        </div>
    @else
        <div class="mt-8 grid gap-4">
            @foreach ($profiles as $profile)
                <article class="rounded-xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <a href="{{ route('cvs.show', $profile) }}" class="text-lg font-semibold text-slate-950">{{ $profile->name }}</a>
                            <p class="mt-1 text-sm text-slate-600">{{ $profile->category ?: 'Tanpa kategori' }}</p>
                        </div>
                        <span class="{{ $profile->is_active ? 'bg-green-50 text-green-700' : 'bg-slate-100 text-slate-600' }} rounded-full px-3 py-1 text-xs font-medium">
                            {{ $profile->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</x-layout>

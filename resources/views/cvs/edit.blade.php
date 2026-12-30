<x-layout title="Edit CV - JobHunter">
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('cvs.show', $profile) }}" class="text-sm font-medium text-blue-700">← Kembali ke detail CV</a>
        <h1 class="mt-4 text-3xl font-semibold">Edit CV</h1>

        <form method="POST" action="{{ route('cvs.update', $profile) }}" class="mt-6 grid gap-5 rounded-xl border border-slate-200 bg-white p-6">
            @csrf
            @method('PUT')

            <label class="grid gap-2 text-sm font-medium text-slate-700">
                Nama CV
                <input type="text" name="name" value="{{ old('name', $profile->name) }}" required maxlength="255"
                    class="rounded-lg border border-slate-300 px-3 py-2">
                @error('name')<span class="text-sm font-normal text-red-600">{{ $message }}</span>@enderror
            </label>

            <label class="grid gap-2 text-sm font-medium text-slate-700">
                Kategori
                <input type="text" name="category" value="{{ old('category', $profile->category) }}" maxlength="100"
                    class="rounded-lg border border-slate-300 px-3 py-2">
            </label>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $profile->is_active)) class="rounded border-slate-300">
                CV aktif
            </label>

            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 font-medium text-white hover:bg-blue-700">
                Simpan
            </button>
        </form>
    </div>
</x-layout>

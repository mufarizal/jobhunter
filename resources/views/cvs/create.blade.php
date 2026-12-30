<x-layout title="Unggah CV - JobHunter">
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('cvs.index') }}" class="text-sm font-medium text-blue-700">← Kembali ke CV Saya</a>
        <h1 class="mt-4 text-3xl font-semibold">Unggah CV</h1>

        <form method="POST" action="{{ route('cvs.store') }}" enctype="multipart/form-data" class="mt-6 grid gap-5 rounded-xl border border-slate-200 bg-white p-6">
            @csrf

            <label class="grid gap-2 text-sm font-medium text-slate-700">
                Nama CV
                <input type="text" name="name" value="{{ old('name') }}" required maxlength="255"
                    class="rounded-lg border border-slate-300 px-3 py-2">
                @error('name')<span class="text-sm font-normal text-red-600">{{ $message }}</span>@enderror
            </label>

            <label class="grid gap-2 text-sm font-medium text-slate-700">
                Kategori
                <input type="text" name="category" value="{{ old('category') }}" maxlength="100"
                    class="rounded-lg border border-slate-300 px-3 py-2">
                @error('category')<span class="text-sm font-normal text-red-600">{{ $message }}</span>@enderror
            </label>

            <label class="grid gap-2 text-sm font-medium text-slate-700">
                File PDF atau DOCX
                <input type="file" name="file" accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required
                    class="block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:font-medium file:text-slate-700">
                @error('file')<span class="text-sm font-normal text-red-600">{{ $message }}</span>@enderror
            </label>

            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 font-medium text-white hover:bg-blue-700">
                Unggah
            </button>
        </form>
    </div>
</x-layout>

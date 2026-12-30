<x-layout title="Buat Draf - JobHunter">
    <a href="{{ route('jobs.show', $job) }}" class="text-sm font-medium text-blue-700">← Kembali ke lowongan</a>
    <h1 class="mt-4 text-3xl font-semibold">Buat Draf Lamaran</h1>
    <p class="mt-2 text-sm text-slate-600">{{ $job->title }} · {{ $job->company }}</p>

    @if ($errors->has('draft'))
        <p class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first('draft') }}</p>
    @endif

    <form method="POST" action="{{ route('ai.documents.store', $job) }}" class="mt-6 grid gap-5 rounded-xl border border-slate-200 bg-white p-6">
        @csrf

        <label class="grid gap-2 text-sm font-medium text-slate-700">
            Versi CV
            <select name="cv_version_id" required class="rounded-lg border border-slate-300 px-3 py-2">
                <option value="">Pilih CV</option>
                @foreach ($cvProfiles as $profile)
                    @foreach ($profile->versions as $version)
                        <option value="{{ $version->id }}">{{ $profile->name }} — Versi {{ $version->version }}</option>
                    @endforeach
                @endforeach
            </select>
            @error('cv_version_id')<span class="text-sm font-normal text-red-600">{{ $message }}</span>@enderror
        </label>

        <label class="grid gap-2 text-sm font-medium text-slate-700">
            Jenis draf
            <select name="type" required class="rounded-lg border border-slate-300 px-3 py-2">
                <option value="cv_tailoring">CV tailoring</option>
                <option value="cover_letter">Cover letter</option>
                <option value="application_email">Email lamaran</option>
            </select>
        </label>

        <label class="grid gap-2 text-sm font-medium text-slate-700">
            Bahasa
            <select name="language" required class="rounded-lg border border-slate-300 px-3 py-2">
                <option value="id">Indonesia</option>
                <option value="en">English</option>
            </select>
        </label>

        <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Draf dibuat berdasarkan CV dan informasi lowongan. Tinjau dan koreksi sebelum digunakan. Draf tidak mengirim lamaran atau email.
        </p>

        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 font-medium text-white hover:bg-blue-700">
            Buat draf
        </button>
    </form>
</x-layout>

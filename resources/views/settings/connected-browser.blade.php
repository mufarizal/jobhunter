<x-layout title="Connected Browser - JobHunter">
    <div>
        <p class="text-sm font-medium text-blue-700">Pengaturan</p>
        <h1 class="mt-1 text-3xl font-semibold">Connected Browser</h1>
    </div>

    @if (session('status'))
        <p class="mt-6 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</p>
    @endif

    <section class="mt-8 rounded-xl border border-amber-200 bg-amber-50 p-6">
        <h2 class="font-semibold text-amber-900">Belum tersedia untuk portal mana pun</h2>
        <p class="mt-2 text-sm leading-6 text-amber-900">
            Connected Browser tidak aktif sampai platform memberi izin eksplisit dan Playwright disetujui sebagai dependency.
            Sesi cookie, password portal, CAPTCHA bypass, MFA bypass, Apply otomatis, dan pengiriman lamaran tidak didukung.
        </p>
    </section>

    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-6">
        <h2 class="font-semibold">Sesi tersimpan</h2>
        @if ($sessions->isEmpty())
            <p class="mt-3 text-sm text-slate-600">Tidak ada browser session tersimpan.</p>
        @else
            <div class="mt-4 grid gap-3">
                @foreach ($sessions as $session)
                    <article class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 p-4">
                        <div>
                            <p class="font-medium">{{ $session->portal }}</p>
                            <p class="mt-1 text-xs text-slate-600">
                                Status: {{ $session->status }}
                                @if ($session->expires_at)
                                    · Berakhir {{ $session->expires_at->copy()->timezone(config('app.display_timezone'))->format('d M Y H:i T') }}
                                @endif
                            </p>
                        </div>
                        <form method="POST" action="{{ route('connected-browser.revoke', $session) }}" onsubmit="return confirm('Hapus browser session ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm font-medium text-red-700">Hapus sesi</button>
                        </form>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</x-layout>

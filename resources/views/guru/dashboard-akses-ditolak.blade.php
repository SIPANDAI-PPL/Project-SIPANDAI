{{-- Fitur: PBI-14 Dashboard Guru --}}
<x-layouts.app title="Akses Ditolak">
    <div class="mx-auto w-full max-w-3xl">
        <nav class="flex items-center gap-1.5 text-xs font-semibold text-[#6B7280]" aria-label="Breadcrumb">
            <a href="{{ route('guru.dashboard') }}" class="rounded hover:text-[#2E2580] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2E2580]/40">Dashboard</a>
            <span aria-hidden="true">/</span>
            <span class="text-[#374151]">Akses ditolak</span>
        </nav>

        <section class="mt-5 rounded-xl border border-[#E5E7EB] bg-white px-6 py-14 text-center shadow-sm sm:py-16">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#FDECEC] text-[#B91C1C]">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" /></svg>
            </div>
            <h1 class="mt-4 text-xl font-bold text-[#1F2937]">Anda tidak memiliki akses ke kelas ini</h1>
            <p class="mx-auto mt-2 max-w-lg text-sm leading-relaxed text-[#6B7280]">
                Dashboard hanya menampilkan kelas yang diampu oleh guru yang sedang login. Hubungi admin bila Anda merasa ini keliru.
            </p>
            <a href="{{ route('guru.dashboard') }}"
                class="mt-6 inline-flex min-h-10 items-center rounded-lg bg-[#2E2580] px-4 py-2 text-sm font-semibold text-white hover:bg-[#241C68] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2E2580]/40">
                Kembali ke dashboard
            </a>
        </section>
    </div>
</x-layouts.app>

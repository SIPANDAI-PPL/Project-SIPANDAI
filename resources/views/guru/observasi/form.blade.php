@php
    $draf = $draf ?? null;
    $adaDraf = $draf !== null;
    $isiDraf = $draf?->data ?? [];

    // Urutan prioritas nilai: old() (setelah gagal validasi) -> draf -> bawaan.
    $nilai = fn (string $kolom, $bawaan = null) => old($kolom, $isiDraf[$kolom] ?? $bawaan);

    $nilaiKelas = $nilai('kelas_id');
    $nilaiAnak = $nilai('anak_id');
    $nilaiTanggal = $nilai('tanggal', now()->format('Y-m-d'));
    $nilaiAktivitas = $nilai('aktivitas_id');
    $nilaiAspek = $nilai('aspek_id');
    $nilaiStrategi = $nilai('strategi_id');
    $nilaiRespons = $nilai('kategori_respons');
    $nilaiCatatan = $nilai('catatan_pendukung');

    // Jam simpan terakhir draf, contoh: "16.22"
    $waktuDraf = $draf?->diubah_pada?->format('H.i');

    $keteranganWaktuDraf = null;
    if ($draf?->diubah_pada) {
        $keteranganWaktuDraf = $draf->diubah_pada->isToday()
            ? 'hari ini pukul ' . $waktuDraf
            : $draf->diubah_pada->locale('id')->isoFormat('D MMMM YYYY') . ' pukul ' . $waktuDraf;
    }

    $maksCatatan = 2000;

    $deskripsiRespons = [
        'terlibat_aktif' => 'Anak antusias dan melakukan kegiatan dengan mandiri.',
        'terlibat_dengan_pendampingan' => 'Anak ikut serta setelah diarahkan atau didampingi guru.',
        'kurang_tertarik' => 'Anak terlihat kurang bersemangat atau mudah beralih.',
        'belum_terlibat' => 'Anak belum mau atau belum mampu ikut kegiatan.',
    ];

    // Hanya untuk tampilan: warna & ikon tiap kategori respons
    $tampilanRespons = [
        'terlibat_aktif' => [
            'kelas' => 'resp-hijau',
            'ikon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3.5l2.47 5 5.53.8-4 3.9.94 5.5L12 16.1l-4.94 2.6.94-5.5-4-3.9 5.53-.8L12 3.5z"/>',
        ],
        'terlibat_dengan_pendampingan' => [
            'kelas' => 'resp-biru',
            'ikon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16 19v-1.5a3.5 3.5 0 00-3.5-3.5h-5A3.5 3.5 0 004 17.5V19M10 10.5a3 3 0 100-6 3 3 0 000 6zM20 19v-1.5a3.5 3.5 0 00-2.5-3.35M15.5 4.6a3 3 0 010 5.8"/>',
        ],
        'kurang_tertarik' => [
            'kelas' => 'resp-oranye',
            'ikon' => '<circle cx="12" cy="12" r="8.5"/><path stroke-linecap="round" d="M8.5 15.5h7M9 9.75h.01M15 9.75h.01"/>',
        ],
        'belum_terlibat' => [
            'kelas' => 'resp-abu',
            'ikon' => '<circle cx="12" cy="12" r="8.5"/><path stroke-linecap="round" d="M10 9v6M14 9v6"/>',
        ],
    ];
@endphp

<x-layouts.app title="Tambah Observasi">
    <style>
        .obs {
            --brand: #2E2580;
            --brand-2: #4338CA;
            --text: #111827;
            --text-2: #374151;
            --muted: #6B7280;
            --line: #E5E7EB;
            --soft: #F9FAFB;

            display: flex;
            flex-direction: column;
            gap: 16px;
            width: 100%;
            color: var(--text);
        }

        .obs *,
        .obs *::before,
        .obs *::after { box-sizing: border-box; }

        .obs svg { display: block; }

        .obs [hidden] { display: none !important; }

        .obs-sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        /* ---------- Warna (tone) ---------- */
        .obs .tone-indigo  { --a: #4F46E5; --a-soft: #EEF2FF; --a-ring: rgba(79, 70, 229, .16); }
        .obs .tone-amber   { --a: #D97706; --a-soft: #FFF7E6; --a-ring: rgba(217, 119, 6, .16); }
        .obs .tone-orange  { --a: #EA580C; --a-soft: #FFF7ED; --a-ring: rgba(234, 88, 12, .16); }
        .obs .tone-emerald { --a: #059669; --a-soft: #ECFDF5; --a-ring: rgba(5, 150, 105, .16); }
        .obs .tone-blue    { --a: #2563EB; --a-soft: #EFF6FF; --a-ring: rgba(37, 99, 235, .16); }
        .obs .tone-violet  { --a: #7C3AED; --a-soft: #F5F3FF; --a-ring: rgba(124, 58, 237, .16); }
        .obs .tone-pink    { --a: #DB2777; --a-soft: #FDF2F8; --a-ring: rgba(219, 39, 119, .16); }

        /* ---------- Header ---------- */
        .obs-hero {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 22px 26px;
            color: #fff;
            background: linear-gradient(120deg, #2E2580 0%, #4338CA 55%, #6D5DF6 100%);
            border-radius: 20px;
            box-shadow: 0 12px 28px -14px rgba(46, 37, 128, .55);
        }

        .obs-hero::before,
        .obs-hero::after {
            content: "";
            position: absolute;
            border-radius: 999px;
            background: rgba(255, 255, 255, .08);
            pointer-events: none;
        }

        .obs-hero::before { width: 220px; height: 220px; top: -110px; right: -40px; }
        .obs-hero::after { width: 140px; height: 140px; bottom: -80px; right: 170px; }

        .obs-hero-main {
            position: relative;
            display: flex;
            align-items: center;
            gap: 16px;
            min-width: 0;
        }

        .obs-hero-icon {
            display: grid;
            place-items: center;
            flex-shrink: 0;
            width: 54px;
            height: 54px;
            background: rgba(255, 255, 255, .16);
            border: 1px solid rgba(255, 255, 255, .22);
            border-radius: 16px;
        }

        .obs-hero-icon svg { width: 28px; height: 28px; }

        .obs-hero-text { min-width: 0; }

        .obs-hero h1 {
            margin: 0;
            font-size: 26px;
            font-weight: 700;
            line-height: 1.25;
            letter-spacing: -0.01em;
            color: #fff;
        }

        .obs-hero p {
            margin: 4px 0 0;
            font-size: 14.5px;
            line-height: 1.5;
            color: rgba(255, 255, 255, .85);
        }

        .obs-hero-status { position: relative; flex-shrink: 0; }

        /* ---------- Indikator status autosave ---------- */
        .obs .obs-autosave {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            height: 32px;
            padding: 0 14px;
            font-size: 13px;
            font-weight: 600;
            line-height: 1;
            white-space: nowrap;
            border: 1px solid transparent;
            border-radius: 999px;
            transition: background-color .2s, color .2s, border-color .2s;
        }

        .obs .obs-autosave svg { display: none; flex-shrink: 0; width: 16px; height: 16px; }

        .obs .obs-autosave-waktu {
            font-size: 11.5px;
            font-weight: 500;
            opacity: .85;
        }

        .obs .obs-autosave[data-status="idle"]      { color: #4B5563; background: #F3F4F6; }
        .obs .obs-autosave[data-status="menyimpan"] { color: #4338CA; background: #EEF2FF; }
        .obs .obs-autosave[data-status="tersimpan"] { color: #15803D; background: #DCFCE7; }
        .obs .obs-autosave[data-status="gagal"]     { color: #DC2626; background: #FEE2E2; }

        .obs .obs-autosave[data-status="menyimpan"] .ik-putar {
            display: block;
            animation: obs-putar .8s linear infinite;
        }

        .obs .obs-autosave[data-status="tersimpan"] .ik-cek { display: block; }
        .obs .obs-autosave[data-status="gagal"] .ik-gagal { display: block; }
        .obs .obs-autosave:not([data-status="tersimpan"]) .obs-autosave-waktu { display: none; }

        /* Versi transparan untuk header */
        .obs .obs-autosave.is-hero {
            color: #fff;
            background: rgba(255, 255, 255, .14);
            border-color: rgba(255, 255, 255, .3);
        }

        .obs .obs-autosave.is-hero[data-status="gagal"] {
            color: #FFE4E6;
            background: rgba(225, 29, 72, .35);
            border-color: rgba(255, 228, 230, .45);
        }

        @keyframes obs-putar { to { transform: rotate(360deg); } }

        @media (prefers-reduced-motion: reduce) {
            .obs .obs-autosave[data-status="menyimpan"] .ik-putar { animation-duration: 2.4s; }
        }

        /* ---------- Informasi guru ---------- */
        .obs-info {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        .obs-info-card {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 16px;
            background: #fff;
            border: 1px solid var(--line);
            border-left: 4px solid var(--a);
            border-radius: 16px;
        }

        .obs-info-icon {
            display: grid;
            place-items: center;
            flex-shrink: 0;
            width: 42px;
            height: 42px;
            color: var(--a);
            background: var(--a-soft);
            border-radius: 12px;
        }

        .obs-info-icon svg { width: 22px; height: 22px; }

        .obs-info-body { min-width: 0; }

        .obs-info-label {
            margin: 0;
            font-size: 12.5px;
            color: var(--muted);
        }

        .obs-info-value {
            margin: 3px 0 0;
            font-size: 16px;
            font-weight: 600;
            color: var(--text);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Badge status observasi: Formulir baru / Draf */
        .obs-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 4px;
            padding: 3px 10px;
            font-size: 13.5px;
            font-weight: 600;
            border-radius: 999px;
            transition: background-color .2s, color .2s;
        }

        .obs-status::before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 999px;
        }

        .obs-status[data-jenis="baru"] { color: #4B5563; background: #F3F4F6; }
        .obs-status[data-jenis="baru"]::before { background: #9CA3AF; box-shadow: 0 0 0 3px rgba(156, 163, 175, .25); }

        .obs-status[data-jenis="draf"] { color: #C2410C; background: #FFEDD5; }
        .obs-status[data-jenis="draf"]::before { background: #F97316; box-shadow: 0 0 0 3px rgba(249, 115, 22, .22); }

        /* ---------- Banner lanjutkan draf ---------- */
        .obs-banner {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 14px;
            padding: 14px 16px;
            background: #FFFBEB;
            border: 1px solid #FDE68A;
            border-radius: 16px;
        }

        .obs-banner-icon {
            display: grid;
            place-items: center;
            flex-shrink: 0;
            width: 40px;
            height: 40px;
            color: #EA580C;
            background: #FFEDD5;
            border-radius: 12px;
        }

        .obs-banner-icon svg { width: 21px; height: 21px; }

        .obs-banner-text { flex: 1; min-width: 220px; }

        .obs-banner-title {
            margin: 0;
            font-size: 14.5px;
            font-weight: 600;
            color: var(--text);
        }

        .obs-banner-desc {
            margin: 3px 0 0;
            font-size: 13px;
            color: var(--text-2);
        }

        .obs-banner form { margin: 0; }

        /* ---------- Alert ---------- */
        .obs-alert {
            display: flex;
            gap: 12px;
            padding: 14px 16px;
            font-size: 14px;
            color: #9F1239;
            background: #FFF1F2;
            border: 1px solid #FECDD3;
            border-left: 4px solid #E11D48;
            border-radius: 14px;
        }

        .obs-alert svg { flex-shrink: 0; width: 20px; height: 20px; margin-top: 1px; }
        .obs-alert p { margin: 0; font-weight: 600; }
        .obs-alert ul { margin: 6px 0 0; padding-left: 18px; }
        .obs-alert li + li { margin-top: 2px; }

        /* ---------- Form & kartu bagian ---------- */
        .obs-form {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .obs-card {
            padding: 20px 24px 22px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
        }

        /* Garis warna di atas kartu — hanya dipakai di Respons Anak */
        .obs-card.has-accent { border-top: 4px solid var(--a); }

        .obs-card-head {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
        }

        .obs-card-icon {
            display: grid;
            place-items: center;
            flex-shrink: 0;
            width: 40px;
            height: 40px;
            color: var(--a);
            background: var(--a-soft);
            border-radius: 12px;
        }

        .obs-card-icon svg { width: 21px; height: 21px; }

        .obs-card-title {
            margin: 0;
            font-size: 17px;
            font-weight: 600;
            line-height: 1.3;
            color: var(--text);
        }

        .obs-card-desc {
            margin: 3px 0 0;
            font-size: 13.5px;
            line-height: 1.45;
            color: var(--muted);
        }

        .obs-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }

        .obs-label {
            display: block;
            margin: 0 0 7px;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--text-2);
        }

        .obs-wajib {
            margin-left: 2px;
            color: #E11D48;
        }

        .obs .obs-control {
            display: block;
            width: 100%;
            height: 46px;
            margin: 0;
            padding: 0 14px;
            font-family: inherit;
            font-size: 15px;
            line-height: 1.4;
            color: var(--text);
            background-color: var(--soft);
            background-image: none;
            border: 1.5px solid var(--line);
            border-radius: 10px;
            box-shadow: none;
            outline: none;
            transition: border-color .15s, box-shadow .15s, background-color .15s;
        }

        .obs .obs-control::placeholder { color: #9CA3AF; }
        .obs .obs-control:hover { border-color: #D1D5DB; }

        .obs .obs-control:focus {
            background-color: #fff;
            border-color: var(--a);
            box-shadow: 0 0 0 4px var(--a-ring);
        }

        .obs .obs-control:disabled {
            cursor: not-allowed;
            color: #9CA3AF;
            background-color: #F3F4F6;
        }

        .obs .obs-control.is-invalid {
            border-color: #F87171;
            background-color: #FEF2F2;
        }

        .obs-select { position: relative; }

        .obs .obs-select select {
            padding-right: 42px;
            cursor: pointer;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }

        .obs .obs-select select:disabled { cursor: not-allowed; }

        .obs-select svg {
            position: absolute;
            top: 50%;
            right: 14px;
            width: 18px;
            height: 18px;
            color: var(--a);
            transform: translateY(-50%);
            pointer-events: none;
        }

        .obs .obs-control[type="date"] { cursor: pointer; }

        .obs textarea.obs-control {
            height: auto;
            min-height: 112px;
            padding: 12px 14px;
            line-height: 1.5;
            resize: vertical;
        }

        .obs-error {
            margin: 6px 0 0;
            font-size: 12.5px;
            color: #DC2626;
        }

        /* "Belum diisi. Draf tetap tersimpan." */
        .obs-hint-kosong {
            margin: 6px 0 0;
            font-size: 12.5px;
            color: var(--muted);
        }

        .obs-hitung {
            margin: 8px 0 0;
            font-size: 12.5px;
            text-align: right;
            color: var(--muted);
        }

        .obs-hitung.is-penuh { color: #DC2626; font-weight: 600; }

        /* ---------- Respons anak ---------- */
        .obs .resp-hijau  { --r: #059669; --r-text: #065F46; --r-soft: #ECFDF5; --r-line: #A7F3D0; --r-ring: rgba(5, 150, 105, .16); }
        .obs .resp-biru   { --r: #2563EB; --r-text: #1E40AF; --r-soft: #EFF6FF; --r-line: #BFDBFE; --r-ring: rgba(37, 99, 235, .16); }
        .obs .resp-oranye { --r: #EA580C; --r-text: #9A3412; --r-soft: #FFF7ED; --r-line: #FED7AA; --r-ring: rgba(234, 88, 12, .16); }
        .obs .resp-abu    { --r: #6B7280; --r-text: #374151; --r-soft: #F3F4F6; --r-line: #D1D5DB; --r-ring: rgba(107, 114, 128, .16); }

        .obs-resp-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .obs-resp {
            position: relative;
            display: block;
            cursor: pointer;
        }

        .obs .obs-resp input {
            position: absolute;
            inset: 0;
            z-index: 1;
            width: 100%;
            height: 100%;
            margin: 0;
            opacity: 0;
            cursor: pointer;
        }

        .obs-resp-card {
            display: flex;
            align-items: center;
            gap: 14px;
            height: 100%;
            padding: 14px 16px;
            background: #fff;
            border: 1.5px solid var(--r-line);
            border-radius: 14px;
            transition: background-color .15s, border-color .15s, box-shadow .15s, transform .15s;
        }

        .obs-resp:hover .obs-resp-card {
            background: var(--r-soft);
            transform: translateY(-1px);
        }

        .obs-resp-icon {
            display: grid;
            place-items: center;
            flex-shrink: 0;
            width: 42px;
            height: 42px;
            color: var(--r);
            background: var(--r-soft);
            border-radius: 12px;
            transition: background-color .15s, color .15s;
        }

        .obs-resp-icon svg { width: 22px; height: 22px; }

        .obs-resp-text { flex: 1; min-width: 0; }

        .obs-resp-title {
            display: block;
            font-size: 14.5px;
            font-weight: 600;
            line-height: 1.35;
            color: var(--r-text);
        }

        .obs-resp-desc {
            display: block;
            margin-top: 3px;
            font-size: 12.5px;
            line-height: 1.45;
            color: var(--muted);
        }

        .obs-resp-check {
            display: grid;
            place-items: center;
            flex-shrink: 0;
            width: 22px;
            height: 22px;
            color: transparent;
            background: #fff;
            border: 2px solid #D1D5DB;
            border-radius: 999px;
            transition: background-color .15s, border-color .15s, color .15s;
        }

        .obs-resp-check svg { width: 13px; height: 13px; }

        .obs .obs-resp input:checked + .obs-resp-card {
            background: var(--r-soft);
            border-color: var(--r);
            box-shadow: 0 0 0 3px var(--r-ring);
        }

        .obs .obs-resp input:checked + .obs-resp-card .obs-resp-icon {
            color: #fff;
            background: var(--r);
        }

        .obs .obs-resp input:checked + .obs-resp-card .obs-resp-check {
            color: #fff;
            background: var(--r);
            border-color: var(--r);
        }

        .obs .obs-resp input:focus-visible + .obs-resp-card {
            outline: 2px solid var(--r);
            outline-offset: 2px;
        }

        /* ---------- Action bar bawah ---------- */
        .obs-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 14px 18px;
        }

        .obs-bar-info {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            min-width: 0;
            flex: 1;
        }

        .obs-bar-info p {
            margin: 0;
            font-size: 13px;
            color: var(--muted);
        }

        .obs-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .obs .obs-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            height: 46px;
            padding: 0 22px;
            font-family: inherit;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            border-radius: 12px;
            cursor: pointer;
            transition: background .15s, border-color .15s, box-shadow .15s, transform .15s, opacity .15s;
        }

        .obs .obs-btn svg { width: 18px; height: 18px; }

        .obs .obs-btn:focus-visible {
            outline: none;
            box-shadow: 0 0 0 4px rgba(67, 56, 202, .25);
        }

        .obs .obs-btn:disabled {
            cursor: wait;
            opacity: .7;
            transform: none;
        }

        .obs .obs-btn-outline {
            color: var(--text-2);
            background: #fff;
            border: 1.5px solid #D1D5DB;
        }

        .obs .obs-btn-outline:hover {
            background: var(--soft);
            border-color: #9CA3AF;
        }

        .obs .obs-btn-sm {
            height: 40px;
            padding: 0 16px;
            font-size: 14px;
            border-radius: 10px;
        }

        .obs .obs-btn-primary {
            color: #fff;
            background: linear-gradient(120deg, #2E2580, #4338CA);
            border: 0;
            box-shadow: 0 8px 18px -8px rgba(46, 37, 128, .6);
        }

        .obs .obs-btn-primary:hover:not(:disabled) {
            background: linear-gradient(120deg, #3A3196, #4F46E5);
            transform: translateY(-1px);
        }

        .obs .obs-retry {
            height: 32px;
            padding: 0 12px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            color: #fff;
            background: #E11D48;
            border: 0;
            border-radius: 999px;
            cursor: pointer;
            transition: background-color .15s;
        }

        .obs .obs-retry:hover { background: #BE123C; }

        .obs .obs-retry:focus-visible {
            outline: none;
            box-shadow: 0 0 0 4px rgba(225, 29, 72, .25);
        }

        /* ---------- Responsive ---------- */
        @media (max-width: 1023px) {
            .obs-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 767px) {
            .obs { gap: 12px; }
            .obs-form { gap: 12px; }

            .obs-hero { padding: 18px; border-radius: 16px; }
            .obs-hero-icon { width: 46px; height: 46px; border-radius: 14px; }
            .obs-hero-icon svg { width: 24px; height: 24px; }
            .obs-hero h1 { font-size: 21px; }
            .obs-hero p { font-size: 13.5px; }

            .obs-info,
            .obs-grid,
            .obs-resp-grid { grid-template-columns: 1fr; }

            .obs-card { padding: 16px; border-radius: 16px; }

            .obs-bar { flex-direction: column; align-items: stretch; }
            .obs-actions { flex-direction: column-reverse; }
            .obs .obs-btn { width: 100%; }

        }
    </style>

    <div class="obs">

        {{-- Notifikasi berhasil (pop-up, hilang otomatis setelah 5 detik) --}}
        @if (session('notifikasi'))
            @php $notif = session('notifikasi'); @endphp
            <x-notifikasi-toast
                :judul="$notif['judul']"
                :pesan="$notif['pesan'] ?? null" />
        @endif

        {{-- Judul halaman --}}
        <header class="obs-hero">
            <div class="obs-hero-main">
                <div class="obs-hero-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="5" y="4" width="14" height="17" rx="2.5" />
                        <path stroke-linecap="round" d="M9 4.5V3.5h6v1M8.5 10h7M8.5 13.5h7M8.5 17h4" />
                    </svg>
                </div>

                <div class="obs-hero-text">
                    <h1>Formulir Observasi Perkembangan</h1>
                    <p>
                        Catat respons anak terhadap kegiatan yang diamati,
                        beserta aspek perkembangan dan strategi yang digunakan.
                    </p>
                </div>
            </div>

            {{-- Indikator autosave (versi transparan) --}}
            <div class="obs-hero-status" aria-hidden="true">
                <span class="obs-autosave is-hero" data-autosave
                    data-status="{{ $adaDraf ? 'tersimpan' : 'idle' }}">
                    <svg class="ik-putar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                        <path stroke-linecap="round" d="M20 12a8 8 0 11-8-8" />
                    </svg>
                    <svg class="ik-cek" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m5 12.5 4.2 4.2L19 7" />
                    </svg>
                    <svg class="ik-gagal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="8.5" />
                        <path stroke-linecap="round" d="M12 7.5v5.5M12 16.5h.01" />
                    </svg>
                    <span data-autosave-teks>{{ $adaDraf ? 'Draf tersimpan' : 'Belum ada perubahan' }}</span>
                    <span class="obs-autosave-waktu" data-autosave-waktu>{{ $waktuDraf ? '· ' . $waktuDraf : '' }}</span>
                </span>
            </div>
        </header>

        {{-- Informasi guru --}}
        <section class="obs-info" aria-label="Informasi guru">
            <div class="obs-info-card tone-indigo">
                <div class="obs-info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="12" cy="8" r="3.5" />
                        <path stroke-linecap="round" d="M5 19.5c.8-3.3 3.6-5 7-5s6.2 1.7 7 5" />
                    </svg>
                </div>
                <div class="obs-info-body">
                    <p class="obs-info-label">Guru Pengajar</p>
                    <p class="obs-info-value">{{ auth()->user()->nama }}</p>
                </div>
            </div>

            <div class="obs-info-card tone-amber">
                <div class="obs-info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="4" y="5.5" width="16" height="14.5" rx="2.5" />
                        <path stroke-linecap="round" d="M4 10h16M8.5 3.5v4M15.5 3.5v4" />
                    </svg>
                </div>
                <div class="obs-info-body">
                    <p class="obs-info-label">Tahun Ajaran</p>
                    <p class="obs-info-value">{{ $tahunAjaran }}</p>
                </div>
            </div>

            {{-- Status observasi: "Formulir baru" atau "Draf" (menggantikan status Aktif) --}}
            <div class="obs-info-card tone-orange">
                <div class="obs-info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 3.5H8A2.5 2.5 0 005.5 6v12A2.5 2.5 0 008 20.5h8a2.5 2.5 0 002.5-2.5V8.5l-5-5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 3.5v5h5" />
                    </svg>
                </div>
                <div class="obs-info-body">
                    <p class="obs-info-label">Status Observasi</p>
                    <span class="obs-status" data-status-observasi data-jenis="{{ $adaDraf ? 'draf' : 'baru' }}">
                        {{ $adaDraf ? 'Draf' : 'Formulir baru' }}
                    </span>
                </div>
            </div>
        </section>

        {{-- Banner melanjutkan draf --}}
        @if ($adaDraf && ! $errors->any())
            <div class="obs-banner" data-banner-draf>
                <div class="obs-banner-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 12a8 8 0 102.3-5.6M4 4.5v3.5h3.5M12 8v4.25l2.75 1.75" />
                    </svg>
                </div>

                <div class="obs-banner-text">
                    <p class="obs-banner-title">Melanjutkan draf terakhir</p>
                    <p class="obs-banner-desc">
                        Data yang kamu isi sebelumnya sudah dimuat.
                        Terakhir disimpan otomatis {{ $keteranganWaktuDraf }}.
                    </p>
                </div>

                {{-- Form terpisah (tidak boleh di dalam form utama) --}}
                <form id="form-hapus-draf" method="POST" action="{{ route('guru.observasi.draf.hapus') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="obs-btn obs-btn-outline obs-btn-sm">
                        Mulai formulir baru
                    </button>
                </form>
            </div>
        @endif

        {{-- Pesan kesalahan --}}
        @if ($errors->any())
            <div class="obs-alert" role="alert">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="12" cy="12" r="8.5" />
                    <path stroke-linecap="round" d="M12 7.5v5.5M12 16.5h.01" />
                </svg>
                <div>
                    <p>Periksa kembali isian Anda:</p>
                    <ul>
                        @foreach ($errors->all() as $pesan)
                            <li>{{ $pesan }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{-- Form pencatatan observasi --}}
        <form id="form-observasi" class="obs-form" method="POST"
            action="{{ route('guru.observasi.store') }}"
            data-url-draf="{{ route('guru.observasi.draf.simpan') }}"
            data-ada-draf="{{ $adaDraf ? '1' : '0' }}">
            @csrf

            {{-- Identitas observasi --}}
            <section class="obs-card tone-blue">
                <div class="obs-card-head">
                    <div class="obs-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3.5" y="5" width="17" height="14" rx="2.5" />
                            <circle cx="9" cy="11" r="2" />
                            <path stroke-linecap="round" d="M6 16c.5-1.5 1.6-2.3 3-2.3s2.5.8 3 2.3M14.5 10h3M14.5 13.5h3" />
                        </svg>
                    </div>
                    <h2 class="obs-card-title">Identitas Observasi</h2>
                </div>

                <div class="obs-grid">
                    <div>
                        <label for="kelas_id" class="obs-label">
                            Pilih Kelas<span class="obs-wajib" aria-hidden="true">*</span>
                        </label>
                        <div class="obs-select">
                            <select id="kelas_id" name="kelas_id" required
                                class="obs-control @error('kelas_id') is-invalid @enderror">
                                <option value="">Pilih kelas</option>
                                @foreach ($kelasList as $k)
                                    <option value="{{ $k->id }}"
                                        @selected((string) $nilaiKelas === (string) $k->id)>
                                        {{ $k->nama }}
                                    </option>
                                @endforeach
                            </select>
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m5.5 7.75 4.5 4.5 4.5-4.5" />
                            </svg>
                        </div>

                        @error('kelas_id')
                            <p class="obs-error">{{ $message }}</p>
                        @enderror
                        <p class="obs-hint-kosong" data-hint-kosong="kelas_id" hidden>Belum diisi. Draf tetap tersimpan.</p>
                    </div>

                    <div>
                        <label for="anak_id" class="obs-label">
                            Pilih Anak<span class="obs-wajib" aria-hidden="true">*</span>
                        </label>
                        <div class="obs-select">
                            <select id="anak_id" name="anak_id" required
                                class="obs-control @error('anak_id') is-invalid @enderror">
                            </select>
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m5.5 7.75 4.5 4.5 4.5-4.5" />
                            </svg>
                        </div>

                        @error('anak_id')
                            <p class="obs-error">{{ $message }}</p>
                        @enderror
                        <p class="obs-hint-kosong" data-hint-kosong="anak_id" hidden>Belum diisi. Draf tetap tersimpan.</p>
                    </div>

                    <div>
                        <label for="tanggal" class="obs-label">
                            Tanggal Observasi<span class="obs-wajib" aria-hidden="true">*</span>
                        </label>
                        <input type="date" id="tanggal" name="tanggal"
                            value="{{ $nilaiTanggal }}"
                            max="{{ now()->format('Y-m-d') }}"
                            required
                            class="obs-control @error('tanggal') is-invalid @enderror">

                        @error('tanggal')
                            <p class="obs-error">{{ $message }}</p>
                        @enderror
                        <p class="obs-hint-kosong" data-hint-kosong="tanggal" hidden>Belum diisi. Draf tetap tersimpan.</p>
                    </div>
                </div>
            </section>

            {{-- Kegiatan dan strategi --}}
            <section class="obs-card tone-violet">
                <div class="obs-card-head">
                    <div class="obs-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="4" y="4" width="7" height="7" rx="1.8" />
                            <rect x="13" y="4" width="7" height="7" rx="1.8" />
                            <rect x="4" y="13" width="7" height="7" rx="1.8" />
                            <circle cx="16.5" cy="16.5" r="3.5" />
                        </svg>
                    </div>
                    <h2 class="obs-card-title">Kegiatan dan Strategi</h2>
                </div>

                <div class="obs-grid">
                    <div>
                        <label for="aktivitas_id" class="obs-label">
                            Aktivitas Observasi<span class="obs-wajib" aria-hidden="true">*</span>
                        </label>
                        <div class="obs-select">
                            <select id="aktivitas_id" name="aktivitas_id" required
                                class="obs-control @error('aktivitas_id') is-invalid @enderror">
                                <option value="">Pilih aktivitas</option>
                                @foreach ($aktivitasList as $a)
                                    <option value="{{ $a->id }}"
                                        @selected((string) $nilaiAktivitas === (string) $a->id)>
                                        {{ $a->nama }}
                                    </option>
                                @endforeach
                            </select>
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m5.5 7.75 4.5 4.5 4.5-4.5" />
                            </svg>
                        </div>

                        @error('aktivitas_id')
                            <p class="obs-error">{{ $message }}</p>
                        @enderror
                        <p class="obs-hint-kosong" data-hint-kosong="aktivitas_id" hidden>Belum diisi. Draf tetap tersimpan.</p>
                    </div>

                    <div>
                        <label for="aspek_id" class="obs-label">
                            Aspek Perkembangan<span class="obs-wajib" aria-hidden="true">*</span>
                        </label>
                        <div class="obs-select">
                            <select id="aspek_id" name="aspek_id" required
                                class="obs-control @error('aspek_id') is-invalid @enderror">
                                <option value="">Pilih aspek</option>
                                @foreach ($aspekList as $a)
                                    <option value="{{ $a->id }}"
                                        @selected((string) $nilaiAspek === (string) $a->id)>
                                        {{ $a->nama }}
                                    </option>
                                @endforeach
                            </select>
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m5.5 7.75 4.5 4.5 4.5-4.5" />
                            </svg>
                        </div>

                        @error('aspek_id')
                            <p class="obs-error">{{ $message }}</p>
                        @enderror
                        <p class="obs-hint-kosong" data-hint-kosong="aspek_id" hidden>Belum diisi. Draf tetap tersimpan.</p>
                    </div>

                    <div>
                        <label for="strategi_id" class="obs-label">
                            Strategi Pembelajaran<span class="obs-wajib" aria-hidden="true">*</span>
                        </label>
                        <div class="obs-select">
                            <select id="strategi_id" name="strategi_id" required
                                class="obs-control @error('strategi_id') is-invalid @enderror">
                                <option value="">Pilih strategi</option>
                                @foreach ($strategiList as $s)
                                    <option value="{{ $s->id }}"
                                        @selected((string) $nilaiStrategi === (string) $s->id)>
                                        {{ $s->nama }}
                                    </option>
                                @endforeach
                            </select>
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m5.5 7.75 4.5 4.5 4.5-4.5" />
                            </svg>
                        </div>

                        @error('strategi_id')
                            <p class="obs-error">{{ $message }}</p>
                        @enderror
                        <p class="obs-hint-kosong" data-hint-kosong="strategi_id" hidden>Belum diisi. Draf tetap tersimpan.</p>
                    </div>
                </div>
            </section>

            {{-- Respons anak --}}
            <section class="obs-card tone-pink has-accent">
                <div class="obs-card-head">
                    <div class="obs-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="8.5" />
                            <path stroke-linecap="round" d="M8.5 14c.8 1.3 2 2 3.5 2s2.7-.7 3.5-2M9 9.75h.01M15 9.75h.01" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="obs-card-title">Respons Anak</h2>
                        <p class="obs-card-desc">
                            Pilih satu respons yang paling menggambarkan keterlibatan anak pada kegiatan ini.
                        </p>
                    </div>
                </div>

                <div class="obs-resp-grid" role="radiogroup" aria-label="Respons anak">
                    @foreach ($responsList as $r)
                        <label class="obs-resp {{ $tampilanRespons[$r->value]['kelas'] ?? 'resp-abu' }}">
                            <input type="radio" name="kategori_respons"
                                value="{{ $r->value }}"
                                @checked((string) $nilaiRespons === $r->value)
                                required>

                            <span class="obs-resp-card">
                                <span class="obs-resp-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        {!! $tampilanRespons[$r->value]['ikon'] ?? '<circle cx="12" cy="12" r="8.5"/>' !!}
                                    </svg>
                                </span>

                                <span class="obs-resp-text">
                                    <span class="obs-resp-title">{{ $r->label() }}</span>
                                    <span class="obs-resp-desc">{{ $deskripsiRespons[$r->value] ?? '' }}</span>
                                </span>

                                <span class="obs-resp-check" aria-hidden="true">
                                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4 8.3 2.6 2.6L12 5.5" />
                                    </svg>
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>

                @error('kategori_respons')
                    <p class="obs-error">{{ $message }}</p>
                @enderror
            </section>

            {{-- Catatan pendukung --}}
            <section class="obs-card tone-amber">
                <div class="obs-card-head">
                    <div class="obs-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.5 5.5l4 4M4 20l1-4.5L15.8 4.7a1.8 1.8 0 012.5 0l1 1a1.8 1.8 0 010 2.5L8.5 19 4 20z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="obs-card-title">Catatan Pendukung</h2>
                        <p class="obs-card-desc">Opsional. Tambahkan hal penting yang kamu amati.</p>
                    </div>
                </div>

                <label for="catatan_pendukung" class="obs-sr-only">
                    Deskripsi pengamatan (opsional)
                </label>

                <textarea id="catatan_pendukung" name="catatan_pendukung"
                    rows="4" maxlength="{{ $maksCatatan }}"
                    placeholder="Tuliskan hasil pengamatan terhadap anak..."
                    aria-describedby="hitung-catatan"
                    class="obs-control @error('catatan_pendukung') is-invalid @enderror">{{ $nilaiCatatan }}</textarea>

                @error('catatan_pendukung')
                    <p class="obs-error">{{ $message }}</p>
                @enderror

                <p id="hitung-catatan" class="obs-hitung" data-hitung-catatan data-maks="{{ $maksCatatan }}">
                    {{ mb_strlen((string) $nilaiCatatan) }} / {{ number_format($maksCatatan, 0, ',', '.') }}
                </p>
            </section>

            {{-- Action bar: indikator autosave + tombol --}}
            <div class="obs-card obs-bar">
                <div class="obs-bar-info">
                    <span class="obs-autosave" data-autosave role="status" aria-live="polite"
                        data-status="{{ $adaDraf ? 'tersimpan' : 'idle' }}">
                        <svg class="ik-putar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" d="M20 12a8 8 0 11-8-8" />
                        </svg>
                        <svg class="ik-cek" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m5 12.5 4.2 4.2L19 7" />
                        </svg>
                        <svg class="ik-gagal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="8.5" />
                            <path stroke-linecap="round" d="M12 7.5v5.5M12 16.5h.01" />
                        </svg>
                        <span data-autosave-teks>{{ $adaDraf ? 'Draf tersimpan' : 'Belum ada perubahan' }}</span>
                        <span class="obs-autosave-waktu" data-autosave-waktu>{{ $waktuDraf ? '· ' . $waktuDraf : '' }}</span>
                    </span>

                    <button type="button" class="obs-retry" data-coba-lagi hidden>Coba lagi</button>

                    <p>Perubahan disimpan otomatis sebagai draf. Draf belum dihitung sebagai observasi final.</p>
                </div>

                <div class="obs-actions">
                    <a href="{{ route('guru.observasi.index') }}" class="obs-btn obs-btn-outline">
                        Batal
                    </a>

                    <button type="submit" class="obs-btn obs-btn-primary" data-tombol-simpan>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 6.5A1.5 1.5 0 016.5 5h9.4L19 8.1v9.4a1.5 1.5 0 01-1.5 1.5h-11A1.5 1.5 0 015 17.5v-11z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 5v4h6V5M8.5 19v-5h7v5" />
                        </svg>
                        <span data-teks-tombol>Simpan Observasi</span>
                    </button>
                </div>
            </div>
        </form>

        {{-- Template toast gagal autosave: memakai komponen notifikasi-toast (tanpa diubah).
             Disimpan di <template> agar tidak tampil saat halaman dimuat;
             JavaScript menyalinnya setiap kali autosave gagal. --}}
        <template id="template-toast-gagal">
            <x-notifikasi-toast judul="Draf gagal disimpan" pesan="-" data-toast-draf />
        </template>
    </div>

    <script>
        (() => {
            const form = document.getElementById('form-observasi');
            if (!form) return;

            /* =========================================================
             * 1. Daftar anak menyesuaikan kelas yang dipilih
             * ========================================================= */
            const anak = @json($anakList);
            const kelas = document.getElementById('kelas_id');
            const pilihAnak = document.getElementById('anak_id');
            const anakAwal = @json((string) $nilaiAnak);

            const renderAnak = (terpilih) => {
                pilihAnak.length = 0;

                pilihAnak.add(new Option(
                    kelas.value ? 'Pilih anak' : 'Pilih kelas terlebih dahulu',
                    ''
                ));

                anak
                    .filter(a => String(a.kelas_id) === kelas.value)
                    .forEach(a => {
                        const dipilih = String(a.id) === String(terpilih);
                        pilihAnak.add(new Option(a.nama, a.id, dipilih, dipilih));
                    });

                pilihAnak.disabled = !kelas.value;
            };

            kelas.addEventListener('change', () => renderAnak(''));

            /* =========================================================
             * 2. Autosave draf
             * ========================================================= */
            const URL_DRAF = form.dataset.urlDraf;
            const JEDA_MS = 2000; // simpan ±2 detik setelah guru berhenti mengisi

            const indikator = document.querySelectorAll('[data-autosave]');
            const badgeStatus = document.querySelector('[data-status-observasi]');
            const banner = document.querySelector('[data-banner-draf]');
            const formHapus = document.getElementById('form-hapus-draf');
            const tombolSimpan = form.querySelector('[data-tombol-simpan]');
            const teksTombol = tombolSimpan?.querySelector('[data-teks-tombol]');
            const templateToast = document.getElementById('template-toast-gagal');
            const tombolCobaLagi = form.querySelector('[data-coba-lagi]');
            const catatan = document.getElementById('catatan_pendukung');
            const hitung = document.querySelector('[data-hitung-catatan]');

            const TEKS_STATUS = {
                idle: 'Belum ada perubahan',
                menyimpan: 'Menyimpan...',
                tersimpan: 'Draf tersimpan',
                gagal: 'Draf gagal disimpan',
            };

            let adaDraf = form.dataset.adaDraf === '1';
            let versi = 0;          // bertambah setiap ada perubahan isian
            let versiTersimpan = 0; // versi terakhir yang sukses disimpan
            let timer = null;
            let prosesKirim = null; // Promise request yang sedang berjalan
            let terkunci = false;   // true saat submit final / hapus draf
            let statusSekarang = 'idle';

            const adaPerubahan = () => versi !== versiTersimpan;

            const setStatus = (status, waktu = null) => {
                statusSekarang = status;

                if (tombolCobaLagi) tombolCobaLagi.hidden = status !== 'gagal';

                indikator.forEach(el => {
                    el.dataset.status = status;
                    el.querySelector('[data-autosave-teks]').textContent = TEKS_STATUS[status];

                    if (waktu !== null) {
                        el.querySelector('[data-autosave-waktu]').textContent = waktu ? `· ${waktu}` : '';
                    }
                });
            };

            const perbaruiHint = () => {
                document.querySelectorAll('[data-hint-kosong]').forEach(hint => {
                    const kontrol = form.elements.namedItem(hint.dataset.hintKosong);
                    const kosong = !kontrol || !kontrol.value;
                    const adaError = kontrol?.classList?.contains('is-invalid');

                    hint.hidden = !(adaDraf && kosong && !adaError);
                });
            };

            const setAdaDraf = (nilai) => {
                adaDraf = nilai;

                if (badgeStatus) {
                    badgeStatus.dataset.jenis = nilai ? 'draf' : 'baru';
                    badgeStatus.textContent = nilai ? 'Draf' : 'Formulir baru';
                }

                perbaruiHint();
            };

            const perbaruiHitung = () => {
                if (!catatan || !hitung) return;

                const maks = Number(hitung.dataset.maks) || 2000;
                const panjang = catatan.value.length;

                hitung.textContent = `${panjang.toLocaleString('id-ID')} / ${maks.toLocaleString('id-ID')}`;
                hitung.classList.toggle('is-penuh', panjang >= maks);
            };

            /* ---------- Toast gagal (komponen x-notifikasi-toast) ---------- */
            const DURASI_TOAST_MS = 5000; // hilang otomatis setelah 5 detik
            const KELAS_TERSEMBUNYI = ['opacity-0', 'translate-x-4'];

            let toastAktif = null;
            let timerToast = null;

            const sembunyikanGagal = () => {
                clearTimeout(timerToast);
                timerToast = null;

                const el = toastAktif;
                if (!el) return;
                toastAktif = null;

                // Animasi keluar (kebalikan animasi masuk), lalu hapus dari halaman.
                el.querySelector('[data-kartu-popup]')?.classList.add(...KELAS_TERSEMBUNYI);
                setTimeout(() => el.remove(), 500);
            };

            const tampilkanGagal = (pesan) => {
                if (!templateToast) return;

                // Hanya satu toast gagal yang tampil dalam satu waktu.
                clearTimeout(timerToast);
                toastAktif?.remove();

                const el = templateToast.content.firstElementChild.cloneNode(true);

                // Paragraf kedua di kartu = teks "pesan" dari komponen.
                const teksPesan = el.querySelectorAll('[data-kartu-popup] p')[1];
                if (teksPesan) teksPesan.textContent = pesan;

                el.querySelector('[data-tutup-notifikasi]')?.addEventListener('click', sembunyikanGagal);

                document.body.appendChild(el);
                toastAktif = el;

                // Animasi masuk: tunggu 2 frame agar transisi CSS berjalan.
                const kartu = el.querySelector('[data-kartu-popup]');
                requestAnimationFrame(() => requestAnimationFrame(() => {
                    kartu?.classList.remove(...KELAS_TERSEMBUNYI);
                }));

                timerToast = setTimeout(sembunyikanGagal, DURASI_TOAST_MS);
            };

            const pesanGagal = (kode) => {
                switch (kode) {
                    case 401:
                    case 419:
                        return 'Sesi kamu sudah berakhir. Muat ulang halaman, lalu coba lagi.';
                    case 422:
                        return 'Ada isian yang tidak valid sehingga draf tidak bisa disimpan.';
                    case 429:
                        return 'Terlalu sering menyimpan. Tunggu sebentar, lalu coba lagi.';
                    case undefined:
                    case 0:
                        return 'Koneksi terputus. Periksa internet kamu, lalu coba lagi.';
                    default:
                        return 'Terjadi kendala di server. Coba lagi beberapa saat lagi.';
                }
            };

            // Isi formulir saat ini, dikirim sebagai PUT (method spoofing Laravel).
            const dataDraf = () => {
                const data = new FormData(form);
                data.set('_method', 'PUT');
                return data;
            };

            const kirimKeServer = async () => {
                const res = await fetch(URL_DRAF, {
                    method: 'POST',
                    body: dataDraf(),
                    credentials: 'same-origin',
                    keepalive: true, // tetap terkirim walau halaman ditutup/pindah
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!res.ok) {
                    const err = new Error('Autosave gagal');
                    err.kode = res.status;
                    throw err;
                }

                const hasil = await res.json().catch(() => null);

                if (!hasil || !hasil.status) {
                    const err = new Error('Respons tidak dikenali');
                    err.kode = 500;
                    throw err;
                }

                return hasil;
            };

            const simpan = () => {
                clearTimeout(timer);
                timer = null;

                if (terkunci) return Promise.resolve();
                if (prosesKirim) return prosesKirim; // setelah selesai akan dijadwalkan ulang bila masih ada perubahan
                if (!adaPerubahan()) return Promise.resolve();

                const versiDikirim = versi;
                setStatus('menyimpan');

                prosesKirim = kirimKeServer()
                    .then(hasil => {
                        versiTersimpan = versiDikirim;
                        sembunyikanGagal();

                        if (hasil.status === 'kosong') {
                            // Semua isian dikosongkan: draf dihapus di server.
                            if (banner) banner.hidden = true;
                            setAdaDraf(false);
                            setStatus('idle', '');
                        } else {
                            setAdaDraf(true);
                            setStatus('tersimpan', hasil.waktu ?? '');
                        }
                    })
                    .catch(err => {
                        setStatus('gagal');
                        tampilkanGagal(pesanGagal(err.kode));
                    })
                    .finally(() => {
                        prosesKirim = null;

                        // Ada ketikan baru selama request berjalan -> simpan lagi.
                        if (!terkunci && statusSekarang !== 'gagal' && adaPerubahan()) {
                            jadwalkan();
                        }
                    });

                return prosesKirim;
            };

            const jadwalkan = () => {
                clearTimeout(timer);
                timer = setTimeout(simpan, JEDA_MS);
            };

            const tandaiBerubah = () => {
                if (terkunci) return;

                versi++;
                perbaruiHint();
                jadwalkan(); // debounce: timer di-reset setiap ada ketikan
            };

            form.addEventListener('input', tandaiBerubah);
            form.addEventListener('change', tandaiBerubah);
            catatan?.addEventListener('input', perbaruiHitung);

            tombolCobaLagi?.addEventListener('click', () => {
                sembunyikanGagal();
                simpan();
            });

            /* ---------- Simpan saat pindah tab / meninggalkan halaman ---------- */
            const simpanSaatKeluar = () => {
                if (terkunci || !adaPerubahan()) return;

                clearTimeout(timer);
                timer = null;

                if (!prosesKirim) {
                    simpan();
                    return;
                }

                // Masih ada request berjalan: kirim isian terbaru sekalian
                // supaya ketikan terakhir tidak hilang saat halaman ditutup.
                kirimKeServer().catch(() => {});
            };

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'hidden') simpanSaatKeluar();
            });

            window.addEventListener('pagehide', simpanSaatKeluar);

            // Halaman dibuka lagi lewat tombol Back (bfcache): muat ulang agar data segar.
            window.addEventListener('pageshow', (e) => {
                if (e.persisted) window.location.reload();
            });

            /* ---------- Submit final ---------- */
            form.addEventListener('submit', (e) => {
                // Cegah klik ganda.
                if (terkunci) {
                    e.preventDefault();
                    return;
                }

                terkunci = true;
                clearTimeout(timer);
                timer = null;
                sembunyikanGagal();

                if (tombolSimpan) {
                    tombolSimpan.disabled = true;
                    if (teksTombol) teksTombol.textContent = 'Menyimpan...';
                }

                // Tunggu autosave yang sedang berjalan selesai dulu, supaya
                // draf tidak "hidup lagi" setelah observasi disimpan final.
                if (prosesKirim) {
                    e.preventDefault();
                    prosesKirim.finally(() => form.submit());
                }
            });

            /* ---------- Mulai formulir baru (hapus draf) ---------- */
            formHapus?.addEventListener('submit', (e) => {
                if (terkunci) {
                    e.preventDefault();
                    return;
                }

                if (!window.confirm('Mulai formulir baru? Draf yang tersimpan akan dihapus.')) {
                    e.preventDefault();
                    return;
                }

                terkunci = true;
                clearTimeout(timer);
                timer = null;
                sembunyikanGagal();

                if (prosesKirim) {
                    e.preventDefault();
                    prosesKirim.finally(() => formHapus.submit());
                }
            });

            /* ---------- Inisialisasi ---------- */
            renderAnak(anakAwal);
            perbaruiHitung();
            perbaruiHint();
        })();
    </script>
</x-layouts.app>
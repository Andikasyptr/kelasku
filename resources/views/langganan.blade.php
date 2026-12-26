<!doctype html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Kelasku, Sistem Administrasi Sekolah</title>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">

    @vite('resources/css/app.css')
</head>

<body class="bg-white text-slate-800 font-sans antialiased">

    @php
        $menu = [
            'fitur' => 'Fitur',
            'alur' => 'Alur',
            'video' => 'Video',
            'panduan' => 'Panduan',
            'harga' => 'Harga Aplikasi'
        ];
    @endphp

    {{-- NAVBAR --}}
    <nav class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between p-4">

            <b class="text-xl text-papan">Kelasku</b>

            <div class="hidden gap-6 text-sm font-semibold md:flex">
                @foreach ($menu as $id => $label)
                    <a href="#{{ $id }}" class="hover:text-papan">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="flex items-center gap-3">
                <a href="/login" class="btn !py-2">
                    Masuk
                </a>

                <details class="relative md:hidden">
                    <summary class="cursor-pointer list-none text-2xl">
                        ☰
                    </summary>

                    <div class="absolute right-0 mt-3 w-44 rounded-xl bg-white p-2 shadow-xl">
                        @foreach ($menu as $id => $label)
                            <a
                                href="#{{ $id }}"
                                onclick="this.closest('details').open = false"
                                class="block p-2"
                            >
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </details>
            </div>

        </div>
    </nav>

    {{-- HERO --}}
    @include('elgizer')
<header class="bg-papan text-white">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-16 md:grid-cols-2 md:py-28">

            <div>
                <h1 class="text-4xl font-extrabold leading-tight md:text-6xl">
                    Urusan kelas beres, guru fokus mengajar.
                </h1>

                <p class="mt-5 text-lg text-white/80">
                    Absensi QR, materi, tugas, nilai, dan rekap per mapel
                    untuk sekolah Anda, dengan nama dan logo sendiri.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="#harga" class="rounded-xl bg-kapur px-6 py-3 font-bold text-slate-900">
                        Langganan untuk Sekolah / Bimbel
                    </a>

                    <a href="#alur" class="rounded-xl border border-white/40 px-6 py-3 font-bold">
                        Lihat Cara Kerjanya
                    </a>
                </div>
            </div>

            <div class="rotate-0 rounded-3xl bg-white p-5 text-slate-800 shadow-2xl md:rotate-2">
                <p class="font-bold">
                    Contoh: Absensi XI RPL 1
                </p>

                @foreach ([
                    'Andi' => 'Hadir',
                    'Bunga' => 'Hadir',
                    'Citra' => 'Izin',
                    'Dimas' => 'Hadir'
                ] as $nama => $status)

                    <p class="mt-3 flex justify-between rounded-xl bg-slate-100 p-3">
                        {{ $nama }}
                        <b class="text-papan">{{ $status }}</b>
                    </p>

                @endforeach
            </div>

        </div>
    </header>

    {{-- FITUR --}}
    <section id="fitur" class="mx-auto max-w-6xl px-4 py-16">

        <h2 class="text-center text-3xl font-extrabold">
            Semua Administrasi dalam Satu Tempat
        </h2>

        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">

            @foreach ([
                '📷 Absensi QR' => 'Siswa memindai QR, kehadiran langsung tercatat.',
                '📚 ATP dan Materi' => 'Unggah dokumen dan tampilkan kepada siswa.',
                '🗓️ Agenda' => 'Catat kegiatan mengajar harian.',
                '📝 Tugas' => 'Siswa mengumpulkan tugas dan guru memberikan penilaian.',
                '📊 Rekap' => 'Unduh absensi dan nilai dalam format Excel atau PDF.',
                '🏫 Identitas Sekolah' => 'Nama dan logo sekolah tampil di aplikasi.'
            ] as $judul => $deskripsi)

                <div class="card reveal transition hover:-translate-y-1 hover:shadow-lg">
                    <h3 class="font-bold">
                        {{ $judul }}
                    </h3>

                    <p class="mt-2 text-slate-500">
                        {{ $deskripsi }}
                    </p>
                </div>

            @endforeach

        </div>
    </section>

    {{-- ALUR PENGGUNAAN --}}
    <section id="alur" class="bg-slate-50 px-4 py-16">
        <div class="mx-auto max-w-6xl">

            <h2 class="text-center text-3xl font-extrabold">
                Alur Penggunaan
            </h2>

            @forelse ($alur as $a)

                <div class="reveal mt-10 grid items-center gap-6 md:grid-cols-2">

                    <img
                        src="{{ $a->file }}"
                        alt="{{ $a->judul }}"
                        class="w-full rounded-2xl shadow-lg {{ $loop->even ? 'md:order-2' : '' }}"
                    >

                    <div>
                        <span class="grid size-10 place-items-center rounded-full bg-papan font-bold text-white">
                            {{ $loop->iteration }}
                        </span>

                        <h3 class="mt-3 text-2xl font-bold">
                            {{ $a->judul }}
                        </h3>

                        <p class="mt-2 whitespace-pre-line text-slate-500">
                            {{ $a->deskripsi }}
                        </p>
                    </div>

                </div>

            @empty

                <ol class="mt-8 grid gap-4 md:grid-cols-4">

                    @foreach ([
                        'Isi formulir langganan',
                        'Konfirmasi dan bayar lewat WhatsApp',
                        'Akun admin sekolah diaktifkan',
                        'Admin mendaftarkan guru dan siswa'
                    ] as $langkah)

                        <li class="card">
                            <b class="text-3xl text-papan">
                                {{ $loop->iteration }}
                            </b>

                            <p>{{ $langkah }}</p>
                        </li>

                    @endforeach

                </ol>

            @endforelse

        </div>
    </section>

    {{-- VIDEO PANDUAN --}}
    <section id="video" class="mx-auto max-w-6xl px-4 py-16">

        @if ($video->count())
            <h2 class="text-center text-3xl font-extrabold">
                Video Panduan
            </h2>
        @endif

        <div class="mt-8 grid gap-6 md:grid-cols-2">

            @foreach ($video as $v)

                <figure>

                    @if (str_starts_with($v->file, 'yt:'))

                        <iframe
                            class="aspect-video w-full rounded-2xl"
                            src="https://www.youtube-nocookie.com/embed/{{ substr($v->file, 3) }}"
                            title="{{ $v->judul }}"
                            allowfullscreen
                            loading="lazy">
                        </iframe>

                    @else

                        <video
                            class="aspect-video w-full rounded-2xl bg-black"
                            src="/media/{{ $v->id }}"
                            controls
                            preload="metadata"
                            playsinline>
                        </video>

                    @endif

                    <figcaption class="mt-3">
                        <b>{{ $v->judul }}</b>

                        <p class="text-slate-500">
                            {{ $v->deskripsi }}
                        </p>
                    </figcaption>

                </figure>

            @endforeach

        </div>
    </section>

    {{-- PANDUAN PENGGUNA --}}
    <section id="panduan" class="bg-slate-50 px-4 py-16">
        <div class="mx-auto max-w-3xl">

            <h2 class="mb-6 text-center text-3xl font-extrabold">
                Panduan Per Pengguna
            </h2>

            @foreach ([
                'Super Admin' => 'Mengaktifkan sekolah, mengatur masa langganan, dan mengelola isi halaman ini.',
                'Admin Sekolah' => 'Mengatur nama dan logo, mendaftarkan guru dan siswa, serta mengganti kata sandi.',
                'Guru' => 'Memilih mapel, mengisi agenda, menampilkan QR absensi, mengunggah materi, memberi nilai, dan mengunduh rekap.',
                'Siswa' => 'Memindai QR, membuka materi, mengumpulkan tugas, dan melihat rekap sendiri.'
            ] as $pengguna => $deskripsi)

                <details class="card mb-3">

                    <summary class="cursor-pointer font-bold">
                        {{ $pengguna }}
                    </summary>

                    <p class="mt-2 text-slate-500">
                        {{ $deskripsi }}
                    </p>

                </details>

            @endforeach

        </div>
    </section>

    {{-- PAKET LANGGANAN --}}
    <section id="harga" class="mx-auto max-w-3xl px-4 py-16">

        <h2 class="text-center text-3xl font-extrabold">
            Harga Aplikasi Kelasku
        </h2>

        <div class="mt-4 rounded-2xl border-2 border-amber-400 bg-amber-50 p-4 text-center text-slate-800">
            <p class="font-extrabold">Hanya untuk sekolah dan pemilik bimbel yang ingin memakai aplikasi ini.</p>
            <p class="mt-1 text-sm">Ini <b>BUKAN biaya les</b> Bimbel Elgizer. Wali murid tidak perlu membayar paket di bawah.</p>
        </div>

        {{-- INFORMASI PROMO --}}
        <div class="mx-auto mt-6 w-fit rounded-2xl border border-red-200 bg-red-50 px-6 py-4 text-center shadow-sm">

            <p class="text-sm font-extrabold text-red-600">
                🔥 PROMO TERBATAS!
            </p>

            <p class="mt-1 text-sm font-semibold text-red-500">
                Harga spesial berlaku sampai
            </p>

            <p class="text-xl font-extrabold text-red-700">
                28 Februari 2027
            </p>

        </div>

        {{-- PILIHAN PAKET --}}
        <div class="my-8 grid gap-5 sm:grid-cols-2">

            {{-- PAKET BULANAN --}}
            <div class="card relative text-center transition hover:-translate-y-1 hover:shadow-lg">

                <span class="absolute right-4 top-4 rounded-full bg-red-100 px-3 py-1 text-xs font-extrabold text-red-600">
                    PROMO
                </span>

                <h3 class="text-xl font-bold">
                    Bulanan
                </h3>

                <p class="mt-6 text-lg text-slate-400 line-through">
                    Rp750.000
                </p>

                <b class="mt-1 block text-4xl font-extrabold text-papan">
                    Rp250.000
                </b>

                <p class="mt-2 text-sm text-slate-500">
                    Per bulan
                </p>

                <div class="mt-4 inline-block rounded-full bg-green-100 px-4 py-2 text-xs font-bold text-green-700">
                    Hemat Rp500.000
                </div>

            </div>

            {{-- PAKET TAHUNAN --}}
            <div class="card relative border-2 border-papan text-center transition hover:-translate-y-1 hover:shadow-lg">

                <span class="absolute right-4 top-4 rounded-full bg-red-100 px-3 py-1 text-xs font-extrabold text-red-600">
                    PROMO
                </span>

                <h3 class="text-xl font-bold">
                    Tahunan
                </h3>

                <p class="mt-6 text-lg text-slate-400 line-through">
                    Rp2.500.000
                </p>

                <b class="mt-1 block text-4xl font-extrabold text-papan">
                    Rp1.500.000
                </b>

                <p class="mt-2 text-sm text-slate-500">
                    Per tahun
                </p>

                <div class="mt-4 inline-block rounded-full bg-green-100 px-4 py-2 text-xs font-bold text-green-700">
                    Hemat Rp1.000.000
                </div>

                <div class="mt-3">
                    <span class="rounded-full bg-papan px-4 py-1 text-xs font-bold text-white">
                        ⭐ Lebih Hemat
                    </span>
                </div>

            </div>

        </div>

        <p class="mb-6 text-center text-sm text-slate-500">
            Jangan lewatkan kesempatan mendapatkan harga spesial Kelasku.
            Promo berakhir pada 28 Februari 2027!
        </p>

        {{-- FORM LANGGANAN --}}
        @if ($errors->any())
            <div class="card mb-3 text-red-600">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="/langganan" class="form">
            @csrf

            @foreach ([
                'nama' => 'Nama sekolah atau bimbel',
                'admin_nama' => 'Nama admin',
                'email' => 'Email admin',
                'wa' => 'Nomor WhatsApp'
            ] as $name => $label)

                <input
                    type="{{ $name === 'email' ? 'email' : 'text' }}"
                    name="{{ $name }}"
                    value="{{ old($name) }}"
                    placeholder="{{ $label }}"
                    class="input"
                    required
                >

            @endforeach

            <select name="paket" class="input sm:col-span-2" required>

                <option value="Bulanan" {{ old('paket') == 'Bulanan' ? 'selected' : '' }}>
                    Bulanan - Rp250.000
                </option>

                <option value="Tahunan" {{ old('paket') == 'Tahunan' ? 'selected' : '' }}>
                    Tahunan - Rp1.500.000
                </option>

            </select>

            <button type="submit" class="btn sm:col-span-2">
                Konfirmasi Lewat WhatsApp
            </button>

        </form>

    </section>

    {{-- FOOTER --}}
    @include('sponsor')
<footer class="bg-papan px-4 py-8 text-center text-white">

        <p class="text-lg font-extrabold">
            Kelasku
        </p>

        <p class="mt-2 text-sm text-white/80">
            &copy; {{ date('Y') }} by
            <b class="text-kapur">
                Muhammad Andika Anjas Syaputra, S.Kom. Gr.
            </b>
        </p>

    </footer>

    {{-- ANIMASI --}}
    <script>
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.animate(
                        [
                            {
                                opacity: 0,
                                transform: 'translateY(30px)'
                            },
                            {
                                opacity: 1,
                                transform: 'none'
                            }
                        ],
                        {
                            duration: 600,
                            easing: 'ease-out'
                        }
                    );

                    io.unobserve(entry.target);
                }
            });
        });

        document.querySelectorAll('.reveal').forEach((el) => {
            io.observe(el);
        });
    </script>

</body>
</html>
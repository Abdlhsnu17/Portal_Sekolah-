<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Petugas — {{ $profil->nama }}</title>
    <meta name="theme-color" content="#163a5f">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=inter:400,500,600,700|plus-jakarta-sans:600,700,800&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-brand-50 font-sans text-slate-700 antialiased">

<main class="relative flex min-h-screen items-center justify-center overflow-hidden bg-slate-50 px-5 py-10 sm:px-10">
    <div class="pointer-events-none absolute -left-32 -top-32 size-96 rounded-full bg-brand-100/70 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-40 -right-32 size-96 rounded-full bg-accent-100/50 blur-3xl"></div>
    <section class="relative w-full max-w-md rounded-3xl bg-white p-6 shadow-xl ring-1 ring-slate-200/80 sm:p-8">
        <div class="mx-auto w-full">
            <div class="mb-7 flex items-center justify-center">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <x-logo class="size-11" />
                    <span class="max-w-48 text-sm font-bold leading-tight text-brand-950">{{ $profil->nama }}</span>
                </a>
            </div>

            <div class="mb-7 text-center">
                <h1 class="text-2xl font-bold tracking-tight text-brand-950">Masuk</h1>
            </div>

            <x-alert />

            <form method="POST" action="{{ route('login') }}" class="mt-5 space-y-4" x-data="{ tampilkanSandi: false, memuat: false }" @submit="memuat = true">
                @csrf
                <x-form.input name="email" label="Email" type="email" required autofocus placeholder="nama@sekolah.test" />

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700">
                        Kata Sandi <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative mt-1.5">
                        <input :type="tampilkanSandi ? 'text' : 'password'" name="password" id="password" required autocomplete="current-password"
                               class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 pr-12 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-brand-400 focus:ring-4 focus:ring-brand-100/70">
                        <button type="button" @click="tampilkanSandi = !tampilkanSandi" :aria-label="tampilkanSandi ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" :aria-pressed="tampilkanSandi" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 transition hover:text-brand-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500" autocomplete="off">
                            <svg x-show="!tampilkanSandi" class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12 18.25 18.75 12 18.75 2.25 12 2.25 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="tampilkanSandi" x-cloak class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.58 10.59a2 2 0 0 0 2.83 2.83M9.88 5.24A10.9 10.9 0 0 1 12 5.04c6.25 0 9.75 6.96 9.75 6.96a17 17 0 0 1-3.1 3.95M6.18 6.2C3.65 7.9 2.25 12 2.25 12s3.5 6.96 9.75 6.96c1.26 0 2.4-.3 3.4-.78"/></svg>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="captcha" class="block text-sm font-semibold text-slate-700">
                        Verifikasi keamanan <span class="text-rose-500">*</span>
                    </label>
                    <div class="mt-2 inline-flex items-center gap-2 rounded-lg border border-brand-100 bg-brand-50 px-3 py-2 text-sm font-bold" aria-label="Berapa {{ $captchaQuestion }}?">
                        @php([$angkaPertama, $angkaKedua] = explode(' + ', $captchaQuestion))
                        <span class="text-brand-600">{{ $angkaPertama }}</span>
                        <span class="text-slate-400">+</span>
                        <span class="text-accent-600">{{ $angkaKedua }}</span>
                        <span class="text-slate-400">=</span>
                        <span class="text-slate-500">?</span>
                    </div>
                    <input type="number" name="captcha" id="captcha" required inputmode="numeric" autocomplete="off" placeholder="Masukkan jawaban"
                           class="mt-2 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-brand-400 focus:ring-4 focus:ring-brand-100/70">
                    @error('captcha') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1"
                           class="size-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    Ingat saya di perangkat ini
                </label>

                <button type="submit"
                        :disabled="memuat"
                        class="group flex w-full items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 py-3.5 text-sm font-semibold text-white shadow-lift transition hover:bg-brand-600 disabled:cursor-wait disabled:opacity-70">
                    <span x-text="memuat ? 'Memproses...' : 'Masuk'"></span>
                    <x-icon name="login" class="size-4" />
                </button>
            </form>

            <div class="mt-5 text-center">
                <a href="{{ route('home') }}"
                   class="inline-flex rounded-lg px-3 py-2 text-sm font-semibold text-brand-700 transition hover:bg-brand-50 hover:text-brand-900">
                    Kembali ke Beranda
                </a>
            </div>

            <p class="mt-6 text-center text-xs text-slate-400">
                Mengalami kendala akses? Hubungi administrator sekolah.
            </p>
        </div>
    </section>
</main>

</body>
</html>

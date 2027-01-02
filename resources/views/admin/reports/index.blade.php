@extends('layouts.admin')

@section('title', 'Laporan & Ekspor')

@section('content')
    <div class="space-y-8">
        <section class="relative overflow-hidden rounded-2xl bg-brand-950 px-6 py-6 text-white shadow-card sm:px-8 sm:py-7">
            <div class="absolute -right-12 -top-20 size-64 rounded-full border-[28px] border-white/5"></div>
            <div class="absolute -bottom-24 right-36 size-52 rounded-full bg-white/5"></div>
            <div class="relative max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-blue-200">Pusat data sekolah</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Laporan & Ekspor</h2>
                <p class="mt-2 max-w-xl text-sm leading-6 text-blue-100 sm:text-base">Pilih laporan yang dibutuhkan dan unduh data terbaru untuk rekap, evaluasi, atau pengarsipan.</p>
                <div class="mt-5 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-semibold text-blue-50">
                    <span class="size-1.5 rounded-full bg-emerald-300"></span> 8 laporan tersedia
                </div>
            </div>
        </section>

        @php
            $groups = [
                ['title' => 'Data utama', 'description' => 'Data induk dan proses penerimaan sekolah.', 'items' => [
                    ['Data siswa', 'Data induk siswa, wali, dan status siswa.', 'admin.reports.students', 'users'],
                    ['Data guru', 'Daftar guru aktif maupun nonaktif.', 'admin.reports.teachers', 'academic'],
                    ['Pendaftar PSB', 'Pendaftar dan status penerimaan siswa baru.', 'admin.reports.registrations', 'newspaper'],
                ]],
                ['title' => 'Akademik & kesiswaan', 'description' => 'Capaian belajar, kehadiran, dan indikator tindak lanjut.', 'items' => [
                    ['Nilai siswa', 'Seluruh penilaian dan nilai yang telah dicatat.', 'admin.reports.scores', 'clipboard'],
                    ['Indikator risiko siswa', 'Data alpa, poin pelanggaran, dan tindak lanjut BK.', 'admin.reports.student-risks', 'shield-check'],
                ]],
                ['title' => 'Operasional sekolah', 'description' => 'Ringkasan keuangan dan aset sekolah.', 'items' => [
                    ['Keuangan siswa', 'Tagihan, pembayaran, dan sisa saldo per siswa.', 'admin.reports.finance', 'document'],
                    ['Inventaris aset', 'Daftar aset, kondisi, dan status operasional.', 'admin.reports.assets', 'building'],
                ]],
            ];
        @endphp

        @foreach ($groups as $group)
            <section>
                <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h3 class="text-lg font-bold text-brand-950">{{ $group['title'] }}</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ $group['description'] }}</p>
                    </div>
                </div>
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($group['items'] as [$title, $description, $route, $icon])
                        <article class="group flex min-h-48 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-card sm:p-6">
                            <div class="flex items-start justify-between gap-4">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700">
                                    <x-icon :name="$icon" class="size-5" />
                                </span>
                                <span class="rounded-full bg-slate-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-500">CSV</span>
                            </div>
                            <div class="mt-4 flex-1">
                                <h4 class="font-bold text-brand-950">{{ $title }}</h4>
                                <p class="mt-1.5 text-sm leading-5 text-slate-500">{{ $description }}</p>
                            </div>
                            <a href="{{ route($route) }}" data-download-csv class="mt-5 inline-flex w-fit items-center gap-2 rounded-lg bg-brand-700 px-3.5 py-2 text-sm font-bold text-white transition hover:bg-brand-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                                <x-icon name="download" class="size-4" /> Unduh laporan
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-start gap-4 border-b border-slate-100 bg-slate-50/70 px-5 py-5 sm:px-6">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-sky-100 text-sky-700"><x-icon name="clock" class="size-5" /></span>
                <div class="flex-1">
                    <div class="flex flex-wrap items-center gap-2"><h3 class="font-bold text-brand-950">Absensi siswa</h3><span class="rounded-full bg-sky-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-sky-700">Dengan filter tanggal</span></div>
                    <p class="mt-1 text-sm text-slate-500">Ekspor catatan kehadiran untuk periode yang dipilih.</p>
                </div>
            </div>
            <form method="GET" action="{{ route('admin.reports.attendances') }}" data-download-csv class="grid max-w-4xl gap-3 p-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-end sm:px-6">
                <x-form.input name="from" type="date" label="Dari tanggal" class="min-w-0" />
                <x-form.input name="until" type="date" label="Sampai tanggal" class="min-w-0" />
                <button class="inline-flex min-h-10 items-center justify-center gap-2 self-end rounded-lg bg-brand-700 px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-brand-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                    <x-icon name="download" class="size-4" /> Unduh CSV
                </button>
            </form>
        </section>
    </div>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.querySelectorAll('[data-download-csv]').forEach((element) => {
            element.addEventListener(element.tagName === 'FORM' ? 'submit' : 'click', async (event) => {
                event.preventDefault();
                const url = element.tagName === 'FORM'
                    ? `${element.action}?${new URLSearchParams(new FormData(element)).toString()}`
                    : element.href;
                const response = await fetch(url, { credentials: 'same-origin' });
                if (!response.ok) throw new Error('Laporan gagal diunduh.');
                const blob = await response.blob();
                const disposition = response.headers.get('Content-Disposition') || '';
                const filename = disposition.match(/filename="?([^";]+)"?/i)?.[1] || 'laporan.csv';
                const downloadUrl = URL.createObjectURL(blob);
                const downloadLink = document.createElement('a');
                downloadLink.href = downloadUrl;
                downloadLink.download = filename;
                document.body.appendChild(downloadLink);
                downloadLink.click();
                downloadLink.remove();
                URL.revokeObjectURL(downloadUrl);
            });
        });
    </script>
@endsection

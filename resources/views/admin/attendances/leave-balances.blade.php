@extends('layouts.admin')

@section('title', 'Jatah Cuti Tahunan')

@section('content')
    <nav class="mb-4 flex gap-2 overflow-x-auto border-b border-slate-200" aria-label="Halaman kepegawaian">
        <a href="{{ route('admin.attendances.index') }}" class="shrink-0 border-b-2 border-transparent px-4 py-3 text-sm font-semibold text-slate-500 hover:border-slate-300 hover:text-brand-700">Absensi Pegawai</a>
        <a href="{{ route('admin.attendances.leave-balances') }}" aria-current="page" class="shrink-0 border-b-2 border-brand-700 px-4 py-3 text-sm font-semibold text-brand-800">Jatah Cuti Tahunan</a>
    </nav>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-slate-100 px-4 py-4">
            <div>
                <p class="eyebrow text-slate-400">Kepegawaian</p>
                <h2 class="mt-1 text-lg font-bold text-brand-950">Jatah cuti tahunan</h2>
                <p class="mt-1 text-sm text-slate-500">Atur jatah cuti dan lihat pemakaian yang sudah disetujui.</p>
            </div>
            <form method="GET" class="flex items-end gap-2">
                <label class="text-xs font-semibold text-slate-600">Tahun
                    <input type="number" name="year" value="{{ $year }}" min="2000" max="2100" class="mt-1 block w-28 rounded-lg border-slate-200 text-sm">
                </label>
                <button class="admin-chip">Lihat</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Pegawai</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3">Terpakai</th>
                        <th class="px-4 py-3">Sisa</th>
                        <th class="px-4 py-3">Jatah (hari)</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach (['teacher' => $teachers, 'staff' => $staff] as $type => $people)
                        @foreach ($people as $person)
                            @php($key = $type.':'.$person->id)
                            @php($entitlement = (int) ($balances->get($key)?->entitlement_days ?? 12))
                            @php($taken = (int) ($used->get($key)?->total ?? 0))
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-semibold text-brand-950">{{ $person->nama }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $type === 'teacher' ? 'Guru' : 'Staf' }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $taken }} hari</td>
                                <td class="px-4 py-3 tabular-nums">{{ max(0, $entitlement - $taken) }} hari</td>
                                <td class="px-4 py-3">
                                    <form id="leave-balance-{{ $type }}-{{ $person->id }}" method="POST" action="{{ route('admin.attendances.leave-balance') }}" class="flex items-center gap-2">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="person" value="{{ $key }}">
                                        <input type="hidden" name="year" value="{{ $year }}">
                                        <input name="entitlement_days" type="number" min="{{ $taken }}" max="366" value="{{ $entitlement }}" aria-label="Jatah cuti {{ $person->nama }}" class="w-20 rounded-lg border-slate-200 px-2 py-1.5 text-sm">
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button form="leave-balance-{{ $type }}-{{ $person->id }}" class="rounded-lg bg-brand-700 px-3 py-2 text-xs font-bold text-white hover:bg-brand-800">Simpan</button>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                    @if ($teachers->isEmpty() && $staff->isEmpty())
                        <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-slate-500">Belum ada data pegawai aktif.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </section>
@endsection

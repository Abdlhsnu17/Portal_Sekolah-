<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\LeaveBalance;
use App\Support\SecurityAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttendanceCheckInController extends Controller
{
    public function create(Request $request)
    {
        [$type, $person] = $this->personFor($request);
        $attendance = Attendance::query()
            ->where($type === 'teacher' ? 'teacher_id' : 'staff_member_id', $person->id)
            ->whereDate('tanggal', now()->toDateString())
            ->first();

        $upcomingRequests = Attendance::query()
            ->where($type === 'teacher' ? 'teacher_id' : 'staff_member_id', $person->id)
            ->whereNotNull('requested_by')
            ->whereDate('tanggal', '>', now()->toDateString())
            ->whereIn('status', ['izin', 'sakit', 'dinas'])
            ->orderBy('tanggal')
            ->limit(10)
            ->get();

        $start = now()->startOfMonth();
        $records = Attendance::query()
            ->where($type === 'teacher' ? 'teacher_id' : 'staff_member_id', $person->id)
            ->whereBetween('tanggal', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->get()
            ->keyBy(fn (Attendance $record) => $record->tanggal->toDateString());
        $days = collect(range(1, $start->daysInMonth))->map(function (int $day) use ($start, $records) {
            $date = $start->copy()->day($day);

            return ['date' => $date, 'attendance' => $records->get($date->toDateString())];
        })->reverse()->values();

        $leaveYear = (int) now()->year;
        $balanceKey = $type === 'teacher' ? ['teacher_id' => $person->id] : ['staff_member_id' => $person->id];
        $leaveBalance = LeaveBalance::firstOrCreate($balanceKey + ['year' => $leaveYear], ['entitlement_days' => 12]);
        $foreignKey = $type === 'teacher' ? 'teacher_id' : 'staff_member_id';
        $leaveUsed = Attendance::query()->where($foreignKey, $person->id)
            ->where('request_type', 'cuti')->where('approval_status', 'approved')->where('leave_year', $leaveYear)
            ->count();
        return view('attendance.check-in', compact('type', 'person', 'attendance', 'start', 'days', 'upcomingRequests', 'leaveBalance', 'leaveUsed', 'leaveYear'));
    }

    public function history(Request $request)
    {
        [$type, $person] = $this->personFor($request);
        $month = $request->query('bulan', now()->format('Y-m'));
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));
        $order = $request->query('urut', 'desc');
        if (! preg_match('/^\\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = now()->format('Y-m');
        }
        if (! in_array($status, ['hadir', 'izin', 'sakit', 'alpa', 'dinas', 'belum_absen'], true)) {
            $status = null;
        }
        if (! in_array($order, ['asc', 'desc'], true)) {
            $order = 'desc';
        }

        $start = Carbon::createFromFormat('!Y-m', $month);
        $attendances = Attendance::query()
            ->where($type === 'teacher' ? 'teacher_id' : 'staff_member_id', $person->id)
            ->whereBetween('tanggal', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('tanggal')
            ->get()
            ->keyBy(fn (Attendance $attendance) => $attendance->tanggal->toDateString());

        $allDays = collect(range(1, $start->daysInMonth))->map(function (int $day) use ($start, $attendances) {
            $date = $start->copy()->day($day);

            return [
                'date' => $date,
                'attendance' => $attendances->get($date->toDateString()),
            ];
        });

        $summary = [
            'hadir' => $allDays->filter(fn (array $day) => $day['attendance']?->status === 'hadir')->count(),
            'izin' => $allDays->filter(fn (array $day) => $day['attendance']?->status === 'izin')->count(),
            'sakit' => $allDays->filter(fn (array $day) => $day['attendance']?->status === 'sakit')->count(),
            'alpa' => $allDays->filter(fn (array $day) => $day['attendance']?->status === 'alpa')->count(),
            'dinas' => $allDays->filter(fn (array $day) => $day['attendance']?->status === 'dinas')->count(),
            'belum_absen' => $allDays->filter(fn (array $day) => $day['attendance'] === null)->count(),
        ];

        $days = $allDays
            ->filter(function (array $day) use ($status, $search) {
                $attendanceStatus = $day['attendance']?->status;
                if ($status && ($status === 'belum_absen' ? $attendanceStatus !== null : $attendanceStatus !== $status)) {
                    return false;
                }

                if ($search === '') {
                    return true;
                }

                $haystack = strtolower(implode(' ', [
                    $day['date']->toDateString(),
                    $day['date']->translatedFormat('l d F Y'),
                    $attendanceStatus ?? 'belum absen',
                ]));

                return str_contains($haystack, strtolower($search));
            })
            ->sortBy('date', SORT_REGULAR, $order === 'desc')
            ->values();

        return view('attendance.history', compact('type', 'person', 'month', 'start', 'days', 'summary', 'status', 'search', 'order'));
    }

    public function store(Request $request)
    {
        [$type, $person] = $this->personFor($request);
        $data = $this->validatedFacePhoto($request, 'Ambil foto wajah terlebih dahulu.');

        $foreignKey = $type === 'teacher' ? 'teacher_id' : 'staff_member_id';
        $existing = Attendance::where($foreignKey, $person->id)->whereDate('tanggal', now()->toDateString())->first();
        if ($existing && $existing->face_review_status !== 'rejected') {
            throw ValidationException::withMessages(['face_photo' => 'Absensi Anda hari ini sudah tercatat.']);
        }

        $extension = $data['face_photo']->extension() === 'png' ? 'png' : 'jpg';
        $path = $data['face_photo']->storeAs(
            'attendance-faces/'.now()->format('Y/m'),
            Str::uuid().'.'.$extension,
            'local',
        );

        try {
            $oldPath = null;
            DB::transaction(function () use ($type, $person, $foreignKey, $path, $request, &$oldPath) {
                $person->newQuery()->whereKey($person->id)->lockForUpdate()->firstOrFail();
                $existing = Attendance::where($foreignKey, $person->id)->whereDate('tanggal', now()->toDateString())->first();
                if ($existing && $existing->face_review_status !== 'rejected') {
                    throw ValidationException::withMessages(['face_photo' => 'Absensi Anda hari ini sudah tercatat.']);
                }

                $attendanceData = [
                    'teacher_id' => $type === 'teacher' ? $person->id : null,
                    'staff_member_id' => $type === 'staff' ? $person->id : null,
                    'tanggal' => now()->toDateString(),
                    'jam_masuk' => $existing?->jam_masuk ?? now()->format('H:i'),
                    'status' => 'hadir',
                    'face_photo_path' => $path,
                    'face_review_status' => 'pending',
                    'face_review_note' => null,
                    'face_reviewed_at' => null,
                    'face_reviewed_by' => null,
                    'catatan' => 'Absensi mandiri dengan bukti foto wajah.',
                    'recorded_by' => $request->user()->id,
                ];

                if ($existing) {
                    $oldPath = $existing->face_photo_path;
                    $existing->update($attendanceData);
                } else {
                    Attendance::create($attendanceData);
                }
            });
            if ($oldPath) {
                Storage::disk('local')->delete($oldPath);
            }
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return redirect()->to(route('attendance.check-in').'#riwayat')->with('success', 'Kehadiran Anda berhasil dicatat.');
    }

    public function checkOut(Request $request)
    {
        [$type, $person] = $this->personFor($request);
        $data = $this->validatedFacePhoto($request, 'Ambil foto wajah saat absen pulang.');
        $foreignKey = $type === 'teacher' ? 'teacher_id' : 'staff_member_id';

        $attendance = Attendance::query()
            ->where($foreignKey, $person->id)
            ->whereDate('tanggal', now()->toDateString())
            ->first();

        if (! $attendance || $attendance->status !== 'hadir' || ! $attendance->jam_masuk) {
            throw ValidationException::withMessages([
                'check_out' => 'Absensi masuk hari ini belum tersedia untuk dilengkapi.',
            ]);
        }

        if ($attendance->face_review_status === 'rejected') {
            throw ValidationException::withMessages([
                'check_out' => 'Bukti wajah ditolak. Ambil foto masuk ulang sebelum mencatat jam pulang.',
            ]);
        }

        if ($attendance->jam_keluar) {
            throw ValidationException::withMessages([
                'check_out' => 'Jam pulang hari ini sudah tercatat.',
            ]);
        }

        $extension = $data['face_photo']->extension() === 'png' ? 'png' : 'jpg';
        $path = $data['face_photo']->storeAs(
            'attendance-faces/'.now()->format('Y/m'),
            Str::uuid().'-pulang.'.$extension,
            'local',
        );

        try {
            $oldPath = $attendance->face_checkout_photo_path;
            $attendance->update([
                'jam_keluar' => now()->format('H:i'),
                'face_checkout_photo_path' => $path,
            ]);
            if ($oldPath) {
                Storage::disk('local')->delete($oldPath);
            }
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return redirect()->to(route('attendance.check-in').'#riwayat')->with('success', 'Jam pulang berhasil dicatat.');
    }

    public function correct(Request $request)
    {
        [$type, $person] = $this->personFor($request);
        $data = $request->validate([
            'jam_masuk' => ['required', 'date_format:H:i'],
            'alasan_koreksi' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'jam_masuk.required' => 'Jam masuk koreksi wajib diisi.',
            'alasan_koreksi.required' => 'Tuliskan alasan koreksi.',
            'alasan_koreksi.min' => 'Alasan koreksi minimal 5 karakter.',
        ]);

        $foreignKey = $type === 'teacher' ? 'teacher_id' : 'staff_member_id';
        $attendance = Attendance::query()
            ->where($foreignKey, $person->id)
            ->whereDate('tanggal', now()->toDateString())
            ->firstOrFail();

        $oldTime = substr((string) $attendance->jam_masuk, 0, 5);
        $attendance->update(['jam_masuk' => $data['jam_masuk']]);

        SecurityAudit::record('attendance.check_in_corrected', $request->user(), $request, [
            'attendance_id' => $attendance->id,
            'tanggal' => $attendance->tanggal->toDateString(),
            'jam_masuk_sebelumnya' => $oldTime,
            'jam_masuk_baru' => $data['jam_masuk'],
            'alasan' => $data['alasan_koreksi'],
        ]);

        return redirect()->to(route('attendance.check-in').'#absen')->with('success', 'Koreksi jam masuk berhasil disimpan.');
    }

    public function requestAbsence(Request $request)
    {
        [$type, $person] = $this->personFor($request);
        $data = $request->validate([
            'tanggal_mulai' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', 'in:cuti,izin,sakit,dinas'],
            'catatan' => ['required', 'string', 'min:5', 'max:1000'],
            'bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'catatan.required' => 'Alasan pengajuan wajib diisi.',
            'catatan.min' => 'Alasan pengajuan minimal 5 karakter.',
            'bukti.mimes' => 'Bukti harus berupa PDF atau gambar JPG/PNG.',
        ]);

        $foreignKey = $type === 'teacher' ? 'teacher_id' : 'staff_member_id';
        $dates = collect();
        $cursor = Carbon::parse($data['tanggal_mulai']);
        $end = Carbon::parse($data['tanggal_selesai']);
        while ($cursor->lte($end)) {
            if ($cursor->isWeekday()) $dates->push($cursor->toDateString());
            $cursor->addDay();
        }
        if ($dates->isEmpty()) throw ValidationException::withMessages(['tanggal_mulai' => 'Rentang cuti harus mencakup minimal satu hari kerja.']);
        if ($data['status'] === 'cuti' && $dates->contains(fn ($date) => (int) substr($date, 0, 4) !== (int) substr($data['tanggal_mulai'], 0, 4))) {
            throw ValidationException::withMessages(['tanggal_selesai' => 'Pengajuan cuti harus berada dalam satu tahun kalender.']);
        }
        $existing = Attendance::query()->where($foreignKey, $person->id)->whereIn('tanggal', $dates)->get();
        if ($existing->contains(fn (Attendance $item) => $item->approval_status !== 'rejected')) {
            throw ValidationException::withMessages(['tanggal_mulai' => 'Ada tanggal yang sudah memiliki catatan absensi atau pengajuan.']);
        }
        $year = (int) substr($data['tanggal_mulai'], 0, 4);
        $balanceKey = $type === 'teacher' ? ['teacher_id' => $person->id] : ['staff_member_id' => $person->id];
        $balance = LeaveBalance::firstOrCreate($balanceKey + ['year' => $year], ['entitlement_days' => 12]);
        $used = Attendance::query()->where($foreignKey, $person->id)->where('request_type', 'cuti')->where('approval_status', 'approved')->where('leave_year', $year)->count();
        $pending = Attendance::query()->where($foreignKey, $person->id)->where('request_type', 'cuti')->where('approval_status', 'pending')->where('leave_year', $year)->count();
        if ($data['status'] === 'cuti' && $used + $pending + $dates->count() > $balance->entitlement_days) {
            throw ValidationException::withMessages(['status' => 'Sisa cuti tidak cukup untuk rentang tanggal tersebut.']);
        }

        $path = $data['bukti']?->store('attendance-requests/'.now()->format('Y/m'), 'local');
        $group = (string) Str::uuid();
        try {
            DB::transaction(function () use ($person, $foreignKey, $data, $path, $request, $dates, $existing, $group, $year, $balanceKey) {
                $person->newQuery()->whereKey($person->id)->lockForUpdate()->firstOrFail();
                $currentItems = Attendance::query()->where($foreignKey, $person->id)->whereIn('tanggal', $dates)->lockForUpdate()->get();
                if ($currentItems->contains(fn (Attendance $item) => $item->approval_status !== 'rejected')) {
                    throw ValidationException::withMessages(['tanggal_mulai' => 'Ada tanggal yang sudah memiliki catatan absensi atau pengajuan.']);
                }
                if ($data['status'] === 'cuti') {
                    $balance = LeaveBalance::where($balanceKey)->where('year', $year)->lockForUpdate()->firstOrFail();
                    $used = Attendance::query()->where($foreignKey, $person->id)->where('request_type', 'cuti')->where('approval_status', 'approved')->where('leave_year', $year)->count();
                    $pending = Attendance::query()->where($foreignKey, $person->id)->where('request_type', 'cuti')->where('approval_status', 'pending')->where('leave_year', $year)->count();
                    if ($used + $pending + $dates->count() > $balance->entitlement_days) throw ValidationException::withMessages(['status' => 'Sisa cuti tidak cukup untuk rentang tanggal tersebut.']);
                }
                foreach ($dates as $date) {
                    $item = $currentItems->first(fn (Attendance $attendance) => $attendance->tanggal->toDateString() === $date);
                    $attributes = ['status' => $data['status'] === 'cuti' ? 'izin' : $data['status'], 'request_type' => $data['status'], 'request_group' => $group, 'leave_year' => $data['status'] === 'cuti' ? $year : null, 'approval_status' => 'pending', 'approval_note' => null, 'request_evidence_path' => $path, 'requested_by' => $request->user()->id, 'request_reviewed_by' => null, 'request_reviewed_at' => null, 'jam_masuk' => null, 'jam_keluar' => null, 'catatan' => $data['catatan'], 'recorded_by' => $request->user()->id];
                    if ($item) $item->update($attributes);
                    else Attendance::create($attributes + [$foreignKey => $person->id, 'tanggal' => $date]);
                }
                $currentItems->reject(fn (Attendance $item) => $dates->contains($item->tanggal->toDateString()))->each(fn (Attendance $item) => $item->delete());
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        foreach ($existing->pluck('request_evidence_path')->unique()->filter() as $oldEvidence) {
            if ($oldEvidence !== $path) Storage::disk('local')->delete($oldEvidence);
        }

        return redirect()->to(route('attendance.check-in').'#pengajuan')->with('success', 'Pengajuan absensi terkirim dan menunggu persetujuan admin.');
    }

    private function personFor(Request $request): array
    {
        $user = $request->user()->loadMissing(['teacher', 'staffMember']);
        if (in_array($user->role, ['admin', 'guru'], true)
            && $user->teacher && $user->teacher->status === 'aktif') {
            return ['teacher', $user->teacher];
        }
        if (in_array($user->role, ['admin', 'staf'], true)
            && $user->staffMember && $user->staffMember->status === 'aktif') {
            return ['staff', $user->staffMember];
        }

        abort(403, 'Akun Anda belum terhubung dengan data guru atau staf aktif.');
    }

    private function validatedFacePhoto(Request $request, string $requiredMessage): array
    {
        return $request->validate([
            'face_photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'consent' => ['accepted'],
        ], [
            'face_photo.required' => $requiredMessage,
            'consent.accepted' => 'Persetujuan penyimpanan foto wajah wajib diberikan.',
        ]);
    }
}

<?php

namespace App\Console\Commands;

use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappLogType;
use App\Jobs\SendWhatsappNotificationJob;
use App\Models\AcademicYear;
use App\Models\Holiday;
use App\Models\JournalAttendance;
use App\Models\SchoolSetting;
use App\Models\TeachingJournal;
use App\Models\TeachingSchedule;
use App\Models\WhatsappLog;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendPrincipalDailyDigest extends Command
{
    protected $signature = 'jurnal:send-principal-digest {--date= : Tanggal target (YYYY-MM-DD)} {--force : Paksa kirim meski sudah terkirim hari ini}';

    protected $description = 'Mengirim laporan ringkasan harian keterlaksanaan KBM kepada Kepala Sekolah via WhatsApp';

    public function handle(): int
    {
        $setting = SchoolSetting::current();

        if (! $setting->wa_enabled || ! $setting->principal_phone) {
            $this->info('Fitur WhatsApp nonaktif atau nomor WA Kepala Sekolah belum diatur. Dilewati.');

            return self::SUCCESS;
        }

        $activeYear = AcademicYear::active();
        if (! $activeYear) {
            $this->warn('Tidak ada Tahun Ajaran aktif.');

            return self::SUCCESS;
        }

        $targetDate = $this->option('date')
            ? Carbon::parse((string) $this->option('date'))
            : now();

        if ($targetDate->dayOfWeekIso === 7 || Holiday::isHoliday($targetDate, $activeYear->id)) {
            $this->info("Tanggal {$targetDate->toDateString()} adalah hari Minggu / hari libur. Dilewati.");

            return self::SUCCESS;
        }

        if (! $this->option('force')) {
            $alreadySent = WhatsappLog::query()
                ->where('type', WhatsappLogType::DailyDigest)
                ->whereDate('created_at', $targetDate->toDateString())
                ->exists();

            if ($alreadySent) {
                $this->info('Ringkasan harian Kepala Sekolah sudah terkirim untuk tanggal ini.');

                return self::SUCCESS;
            }
        }

        $schedules = TeachingSchedule::query()
            ->with(['teacher', 'classroom'])
            ->where('academic_year_id', $activeYear->id)
            ->where('day_of_week', $targetDate->dayOfWeekIso)
            ->get();

        if ($schedules->isEmpty()) {
            $this->info('Tidak ada jadwal mengajar hari ini.');

            return self::SUCCESS;
        }

        $journalsToday = TeachingJournal::query()
            ->whereDate('date', $targetDate->toDateString())
            ->get();

        $completedScheduleIds = [];
        foreach ($journalsToday as $journal) {
            /** @var TeachingJournal $journal */
            if ($journal->schedule_id !== null && in_array($journal->status, [JournalStatus::Submitted, JournalStatus::Verified], true)) {
                $completedScheduleIds[$journal->schedule_id] = true;
            }
        }

        $totalSchedules = $schedules->count();
        $filledSchedules = 0;
        /** @var array<string, bool> $missingTeachersSet */
        $missingTeachersSet = [];

        foreach ($schedules as $schedule) {
            /** @var TeachingSchedule $schedule */
            if (isset($completedScheduleIds[$schedule->id])) {
                $filledSchedules++;
            } elseif ($schedule->teacher?->name) {
                $missingTeachersSet[$schedule->teacher->name] = true;
            }
        }

        $unfilledSchedules = max(0, $totalSchedules - $filledSchedules);
        $percentage = $totalSchedules > 0 ? round(($filledSchedules / $totalSchedules) * 100, 1) : 0;

        $journalIds = $journalsToday->pluck('id');
        $sakit = JournalAttendance::query()->whereIn('teaching_journal_id', $journalIds)->where('status', AttendanceStatus::Sakit)->count();
        $izin = JournalAttendance::query()->whereIn('teaching_journal_id', $journalIds)->where('status', AttendanceStatus::Izin)->count();
        $alpa = JournalAttendance::query()->whereIn('teaching_journal_id', $journalIds)->where('status', AttendanceStatus::Alpa)->count();

        $missingTeacherNames = array_keys($missingTeachersSet);
        $missingTeachersText = $missingTeacherNames === []
            ? 'Semua guru telah mengisi jurnal.'
            : implode("\n", array_map(fn (string $name): string => "• {$name}", $missingTeacherNames));

        $dateFormatted = $targetDate->format('d/m/Y');
        $monitorUrl = route('kepsek.dashboard');

        $message = "*[RINGKASAN HARIAN KBM]*\n"
            ."Yth. {$setting->principal_name}\n"
            ."Tanggal: {$dateFormatted}\n\n"
            ."*Statistik Keterlaksanaan:*\n"
            ."• Total Jadwal Hari Ini: {$totalSchedules}\n"
            ."• Terlaksana / Terisi: {$filledSchedules} ({$percentage}%)\n"
            ."• Belum Terisi / Jam Kosong: {$unfilledSchedules}\n\n"
            ."*Rekap Ketidakhadiran Siswa:*\n"
            ."• Sakit: {$sakit} | Izin: {$izin} | Alpa: {$alpa}\n\n"
            ."*Guru Belum Mengisi Jurnal:*\n"
            ."{$missingTeachersText}\n\n"
            ."Panel Monitoring: {$monitorUrl}\n"
            ."_{$setting->name}_";

        $log = WhatsappLog::query()->create([
            'recipient_phone' => $setting->principal_phone,
            'recipient_name' => $setting->principal_name.' (Kepala Sekolah)',
            'type' => WhatsappLogType::DailyDigest,
            'message' => $message,
            'status' => WhatsappLogStatus::Pending,
        ]);

        SendWhatsappNotificationJob::dispatch($log->id);

        $this->info('Ringkasan harian Kepala Sekolah berhasil dimasukkan ke antrean WhatsApp.');

        return self::SUCCESS;
    }
}

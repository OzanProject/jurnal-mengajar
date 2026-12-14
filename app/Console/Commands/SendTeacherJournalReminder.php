<?php

namespace App\Console\Commands;

use App\Enums\JournalStatus;
use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappLogType;
use App\Jobs\SendWhatsappNotificationJob;
use App\Models\AcademicYear;
use App\Models\Holiday;
use App\Models\SchoolSetting;
use App\Models\TeachingJournal;
use App\Models\TeachingSchedule;
use App\Models\WhatsappLog;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendTeacherJournalReminder extends Command
{
    protected $signature = 'jurnal:send-teacher-reminder {--date= : Tanggal target (YYYY-MM-DD)} {--force : Paksa kirim meski sudah terkirim hari ini}';

    protected $description = 'Mengirim pengingat WhatsApp harian kepada guru yang belum mengisi/mengirim jurnal mengajar hari ini';

    public function handle(): int
    {
        $setting = SchoolSetting::current();

        if (! $setting->wa_enabled) {
            $this->info('Fitur WhatsApp sedang nonaktif. Dilewati.');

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

        $schedules = TeachingSchedule::query()
            ->with(['teacher', 'classroom', 'subject'])
            ->where('academic_year_id', $activeYear->id)
            ->where('day_of_week', $targetDate->dayOfWeekIso)
            ->orderBy('start_period')
            ->get();

        if ($schedules->isEmpty()) {
            $this->info('Tidak ada jadwal mengajar pada tanggal ini.');

            return self::SUCCESS;
        }

        $completedScheduleIds = TeachingJournal::query()
            ->whereDate('date', $targetDate->toDateString())
            ->whereNotNull('schedule_id')
            ->whereIn('status', [JournalStatus::Submitted->value, JournalStatus::Verified->value])
            ->pluck('schedule_id')
            ->flip();

        /** @var array<int, list<TeachingSchedule>> $missingByTeacher */
        $missingByTeacher = [];
        foreach ($schedules as $schedule) {
            /** @var TeachingSchedule $schedule */
            if (! $completedScheduleIds->has($schedule->id)) {
                $missingByTeacher[$schedule->teacher_id][] = $schedule;
            }
        }

        $dispatched = 0;

        foreach ($missingByTeacher as $teacherSchedules) {
            $teacher = $teacherSchedules[0]->teacher;
            if (! $teacher || ! $teacher->is_active || ! $teacher->phone) {
                continue;
            }

            if (! $this->option('force')) {
                $alreadySent = WhatsappLog::query()
                    ->where('type', WhatsappLogType::Reminder)
                    ->where('recipient_phone', $teacher->phone)
                    ->whereDate('created_at', $targetDate->toDateString())
                    ->exists();

                if ($alreadySent) {
                    continue;
                }
            }

            $listLines = implode("\n", array_map(
                fn (TeachingSchedule $s): string => "• {$s->classroom?->name} - {$s->subject?->name} ({$s->period_range})",
                $teacherSchedules
            ));

            $dashboardUrl = route('guru.dashboard');
            $dateFormatted = $targetDate->format('d/m/Y');

            $message = "*[PENGINGAT JURNAL MENGAJAR]*\n"
                ."Yth. {$teacher->name},\n\n"
                ."Berikut jadwal KBM tanggal {$dateFormatted} yang belum diisi/dikirim:\n"
                ."{$listLines}\n\n"
                ."Mohon segera lengkapi jurnal Anda melalui:\n"
                ."{$dashboardUrl}\n\n"
                ."Terima kasih.\n_{$setting->name}_";

            $log = WhatsappLog::query()->create([
                'recipient_phone' => $teacher->phone,
                'recipient_name' => $teacher->name,
                'type' => WhatsappLogType::Reminder,
                'message' => $message,
                'status' => WhatsappLogStatus::Pending,
            ]);

            SendWhatsappNotificationJob::dispatch($log->id);
            $dispatched++;
        }

        $this->info("Pengingat jurnal berhasil dimasukkan ke antrean untuk {$dispatched} guru.");

        return self::SUCCESS;
    }
}

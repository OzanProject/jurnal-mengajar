<?php

namespace App\Actions\Journal;

use App\Enums\JournalStatus;
use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappLogType;
use App\Jobs\SendWhatsappNotificationJob;
use App\Models\SchoolSetting;
use App\Models\TeachingJournal;
use App\Models\User;
use App\Models\WhatsappLog;
use Illuminate\Support\Facades\DB;

class VerifyJournalAction
{
    public function approve(TeachingJournal $journal, User $principal): TeachingJournal
    {
        $journal->update([
            'status' => JournalStatus::Verified,
            'verified_by' => $principal->id,
            'verified_at' => now(),
        ]);

        return $journal->fresh();
    }

    /**
     * Bulk verify all selected journals currently in Submitted status.
     *
     * @param  list<int>  $journalIds
     */
    public function bulkApprove(array $journalIds, User $principal): int
    {
        return DB::transaction(function () use ($journalIds, $principal): int {
            return TeachingJournal::query()
                ->whereIn('id', $journalIds)
                ->where('status', JournalStatus::Submitted)
                ->update([
                    'status' => JournalStatus::Verified->value,
                    'verified_by' => $principal->id,
                    'verified_at' => now(),
                ]);
        });
    }

    public function requestRevision(TeachingJournal $journal, User $principal, string $note): TeachingJournal
    {
        $journal->update([
            'status' => JournalStatus::Revision,
            'principal_note' => trim($note),
            'verified_by' => null,
            'verified_at' => null,
        ]);

        $journal->load(['teacher', 'classroom', 'subject']);
        $this->dispatchRevisionNotification($journal, $principal);

        return $journal->fresh();
    }

    /**
     * Bulk request revision on selected journals currently in Submitted status.
     *
     * @param  list<int>  $journalIds
     */
    public function bulkRequestRevision(array $journalIds, User $principal, string $note): int
    {
        $journals = TeachingJournal::query()
            ->whereIn('id', $journalIds)
            ->where('status', JournalStatus::Submitted)
            ->get();

        foreach ($journals as $journal) {
            /** @var TeachingJournal $journal */
            $this->requestRevision($journal, $principal, $note);
        }

        return $journals->count();
    }

    protected function dispatchRevisionNotification(TeachingJournal $journal, User $principal): void
    {
        $setting = SchoolSetting::current();

        if (! $setting->wa_enabled || ! $journal->teacher?->phone) {
            return;
        }

        $dateFormatted = $journal->date->format('d/m/Y');
        $classroomName = $journal->classroom?->name ?? '-';
        $subjectName = $journal->subject?->name ?? '-';
        $editUrl = route('guru.journals.edit', $journal);

        $message = "*[PERMINTAAN REVISI JURNAL MENGAJAR]*\n"
            ."Yth. {$journal->teacher->name},\n\n"
            ."Jurnal mengajar Anda memerlukan perbaikan:\n"
            ."• Tanggal: {$dateFormatted} ({$journal->period_range})\n"
            ."• Kelas / Mapel: {$classroomName} / {$subjectName}\n"
            ."• Catatan Kepala Sekolah ({$principal->name}):\n"
            ."\"{$journal->principal_note}\"\n\n"
            ."Silakan lakukan perbaikan melalui tautan berikut:\n"
            ."{$editUrl}\n\n"
            ."_{$setting->name}_";

        $log = WhatsappLog::query()->create([
            'recipient_phone' => $journal->teacher->phone,
            'recipient_name' => $journal->teacher->name,
            'type' => WhatsappLogType::Revision,
            'message' => $message,
            'status' => WhatsappLogStatus::Pending,
        ]);

        SendWhatsappNotificationJob::dispatch($log->id);
    }
}

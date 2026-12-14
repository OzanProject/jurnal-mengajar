<?php

namespace App\Policies;

use App\Enums\JournalStatus;
use App\Models\ExtracurricularJournal;
use App\Models\User;

class ExtracurricularJournalPolicy
{
    public function view(User $user, ExtracurricularJournal $journal): bool
    {
        if ($user->isAdmin() || $user->isKepsek()) {
            return true;
        }

        return $journal->coach_id === $user->id
            || ($journal->extracurricular !== null && $journal->extracurricular->isCoachedBy($user));
    }

    public function update(User $user, ExtracurricularJournal $journal): bool
    {
        if ($journal->status === JournalStatus::Verified) {
            return false;
        }

        return $user->isAdmin()
            || $journal->coach_id === $user->id
            || ($journal->extracurricular !== null && $journal->extracurricular->isCoachedBy($user));
    }

    public function delete(User $user, ExtracurricularJournal $journal): bool
    {
        if ($journal->status === JournalStatus::Verified) {
            return false;
        }

        return $user->isAdmin()
            || $journal->coach_id === $user->id
            || ($journal->extracurricular !== null && $journal->extracurricular->isCoachedBy($user));
    }

    public function verify(User $user, ExtracurricularJournal $journal): bool
    {
        return $user->isKepsek() && $journal->status === JournalStatus::Submitted;
    }

    public function requestRevision(User $user, ExtracurricularJournal $journal): bool
    {
        return $user->isKepsek() && $journal->status === JournalStatus::Submitted;
    }
}

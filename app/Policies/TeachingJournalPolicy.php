<?php

namespace App\Policies;

use App\Enums\JournalStatus;
use App\Enums\UserRole;
use App\Models\TeachingJournal;
use App\Models\User;

class TeachingJournalPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [UserRole::Admin, UserRole::Kepsek, UserRole::Guru], true);
    }

    public function view(User $user, TeachingJournal $journal): bool
    {
        if (in_array($user->role, [UserRole::Admin, UserRole::Kepsek], true)) {
            return true;
        }

        return $user->role === UserRole::Guru && $journal->teacher_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Guru;
    }

    public function update(User $user, TeachingJournal $journal): bool
    {
        return $user->role === UserRole::Guru
            && $journal->teacher_id === $user->id
            && $journal->status->isEditableByTeacher();
    }

    public function delete(User $user, TeachingJournal $journal): bool
    {
        return $user->role === UserRole::Guru
            && $journal->teacher_id === $user->id
            && $journal->status->isEditableByTeacher();
    }

    public function verify(User $user, TeachingJournal $journal): bool
    {
        return $user->role === UserRole::Kepsek
            && $journal->status === JournalStatus::Submitted;
    }

    public function requestRevision(User $user, TeachingJournal $journal): bool
    {
        return $user->role === UserRole::Kepsek
            && in_array($journal->status, [JournalStatus::Submitted, JournalStatus::Verified], true);
    }
}

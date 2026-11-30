<?php

namespace App\Policies;

use App\Models\{EmployeeDocument, Role, User};

class EmployeeDocumentPolicy
{
    public function view(User $user, EmployeeDocument $document): bool
    {
        return $this->download($user, $document);
    }

    public function download(User $user, EmployeeDocument $document): bool
    {
        if ($user->isDirector() || $user->isHrManager() || $user->isHR()) {
            return true;
        }

        return $user->employee_id !== null && (int) $user->employee_id === (int) $document->employee_id;
    }

    public function create(User $user): bool
    {
        return $user->isHR() || $user->isHrManager() || $user->isDirector();
    }

    public function delete(User $user, EmployeeDocument $document): bool
    {
        if (!($user->isHR() || $user->isHrManager() || $user->isDirector())) {
            return false;
        }

        if ($user->employee_id !== null && (int) $user->employee_id === (int) $document->employee_id) {
            return false;
        }

        $targetRole = strtolower((string) $document->employee?->user?->role?->name);
        if (in_array($targetRole, [Role::DIRECTOR, Role::HR_MANAGER], true)) {
            return $user->isDirector() || $user->isHrManager();
        }

        return true;
    }
}

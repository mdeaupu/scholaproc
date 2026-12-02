<?php

use App\Models\ProcurementRequest;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('procurement.{id}', function (User $user, int|string $id): bool {
    $procurement = ProcurementRequest::find((int) $id);

    if (! $procurement) {
        return false;
    }

    if ($user->isSuperAdmin() || $user->isAdmin()) {
        return true;
    }

    return $user->isSchool() && (int) $user->school_id === (int) $procurement->school_id;
});

Broadcast::channel('procurement-list.admin', function (User $user): bool {
    return $user->isAdmin() || $user->isSuperAdmin();
});

Broadcast::channel('procurement-list.school.{id}', function (User $user, int|string $id): bool {
    return $user->isSchool() && (int) $user->school_id === (int) $id;
});

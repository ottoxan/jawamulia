<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PackingDay;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class PackingDayPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PackingDay');
    }

    public function view(AuthUser $authUser, PackingDay $packingDay): bool
    {
        return $authUser->can('View:PackingDay');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PackingDay');
    }

    public function update(AuthUser $authUser, PackingDay $packingDay): bool
    {
        return $authUser->can('Update:PackingDay');
    }

    public function delete(AuthUser $authUser, PackingDay $packingDay): bool
    {
        return $authUser->can('Delete:PackingDay');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PackingDay');
    }

    public function restore(AuthUser $authUser, PackingDay $packingDay): bool
    {
        return $authUser->can('Restore:PackingDay');
    }

    public function forceDelete(AuthUser $authUser, PackingDay $packingDay): bool
    {
        return $authUser->can('ForceDelete:PackingDay');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PackingDay');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PackingDay');
    }

    public function replicate(AuthUser $authUser, PackingDay $packingDay): bool
    {
        return $authUser->can('Replicate:PackingDay');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PackingDay');
    }
}

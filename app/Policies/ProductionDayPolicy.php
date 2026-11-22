<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ProductionDay;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class ProductionDayPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ProductionDay');
    }

    public function view(AuthUser $authUser, ProductionDay $productionDay): bool
    {
        return $authUser->can('View:ProductionDay');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ProductionDay');
    }

    public function update(AuthUser $authUser, ProductionDay $productionDay): bool
    {
        return $authUser->can('Update:ProductionDay');
    }

    public function delete(AuthUser $authUser, ProductionDay $productionDay): bool
    {
        return $authUser->can('Delete:ProductionDay');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ProductionDay');
    }

    public function restore(AuthUser $authUser, ProductionDay $productionDay): bool
    {
        return $authUser->can('Restore:ProductionDay');
    }

    public function forceDelete(AuthUser $authUser, ProductionDay $productionDay): bool
    {
        return $authUser->can('ForceDelete:ProductionDay');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ProductionDay');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ProductionDay');
    }

    public function replicate(AuthUser $authUser, ProductionDay $productionDay): bool
    {
        return $authUser->can('Replicate:ProductionDay');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ProductionDay');
    }
}

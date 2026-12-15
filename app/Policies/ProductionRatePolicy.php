<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ProductionRate;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class ProductionRatePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ProductionRate');
    }

    public function view(AuthUser $authUser, ProductionRate $productionRate): bool
    {
        return $authUser->can('View:ProductionRate');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ProductionRate');
    }

    public function update(AuthUser $authUser, ProductionRate $productionRate): bool
    {
        return $authUser->can('Update:ProductionRate');
    }

    public function delete(AuthUser $authUser, ProductionRate $productionRate): bool
    {
        return $authUser->can('Delete:ProductionRate');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ProductionRate');
    }

    public function restore(AuthUser $authUser, ProductionRate $productionRate): bool
    {
        return $authUser->can('Restore:ProductionRate');
    }

    public function forceDelete(AuthUser $authUser, ProductionRate $productionRate): bool
    {
        return $authUser->can('ForceDelete:ProductionRate');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ProductionRate');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ProductionRate');
    }

    public function replicate(AuthUser $authUser, ProductionRate $productionRate): bool
    {
        return $authUser->can('Replicate:ProductionRate');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ProductionRate');
    }
}

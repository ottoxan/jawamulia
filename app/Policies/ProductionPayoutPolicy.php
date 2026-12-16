<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ProductionPayout;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class ProductionPayoutPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ProductionPayout');
    }

    public function view(AuthUser $authUser, ProductionPayout $productionPayout): bool
    {
        return $authUser->can('View:ProductionPayout');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ProductionPayout');
    }

    public function update(AuthUser $authUser, ProductionPayout $productionPayout): bool
    {
        return $authUser->can('Update:ProductionPayout');
    }

    public function delete(AuthUser $authUser, ProductionPayout $productionPayout): bool
    {
        return $authUser->can('Delete:ProductionPayout');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ProductionPayout');
    }

    public function restore(AuthUser $authUser, ProductionPayout $productionPayout): bool
    {
        return $authUser->can('Restore:ProductionPayout');
    }

    public function forceDelete(AuthUser $authUser, ProductionPayout $productionPayout): bool
    {
        return $authUser->can('ForceDelete:ProductionPayout');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ProductionPayout');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ProductionPayout');
    }

    public function replicate(AuthUser $authUser, ProductionPayout $productionPayout): bool
    {
        return $authUser->can('Replicate:ProductionPayout');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ProductionPayout');
    }
}

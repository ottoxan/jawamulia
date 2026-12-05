<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ProductionStandards;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class ProductionStandardsPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ProductionStandards');
    }

    public function view(AuthUser $authUser, ProductionStandards $productionStandards): bool
    {
        return $authUser->can('View:ProductionStandards');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ProductionStandards');
    }

    public function update(AuthUser $authUser, ProductionStandards $productionStandards): bool
    {
        return $authUser->can('Update:ProductionStandards');
    }

    public function delete(AuthUser $authUser, ProductionStandards $productionStandards): bool
    {
        return $authUser->can('Delete:ProductionStandards');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ProductionStandards');
    }

    public function restore(AuthUser $authUser, ProductionStandards $productionStandards): bool
    {
        return $authUser->can('Restore:ProductionStandards');
    }

    public function forceDelete(AuthUser $authUser, ProductionStandards $productionStandards): bool
    {
        return $authUser->can('ForceDelete:ProductionStandards');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ProductionStandards');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ProductionStandards');
    }

    public function replicate(AuthUser $authUser, ProductionStandards $productionStandards): bool
    {
        return $authUser->can('Replicate:ProductionStandards');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ProductionStandards');
    }
}

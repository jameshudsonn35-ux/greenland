<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Page;

class PagePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('pages.view');
    }

    public function view(Admin $admin, Page $page): bool
    {
        return $admin->can('pages.view');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('pages.create');
    }

    public function update(Admin $admin, Page $page): bool
    {
        return $admin->can('pages.update');
    }

    public function delete(Admin $admin, Page $page): bool
    {
        return $admin->can('pages.delete');
    }

    public function deleteAny(Admin $admin): bool
    {
        return $admin->can('pages.delete');
    }

    public function restore(Admin $admin, Page $page): bool
    {
        return $admin->can('pages.delete');
    }

    public function forceDelete(Admin $admin, Page $page): bool
    {
        return $admin->can('pages.delete');
    }

    public function forceDeleteAny(Admin $admin): bool
    {
        return $admin->can('pages.delete');
    }
}

<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\PageSection;

class PageSectionPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('pages.view');
    }

    public function view(Admin $admin, PageSection $pageSection): bool
    {
        return $admin->can('pages.view');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('pages.manage-sections');
    }

    public function update(Admin $admin, PageSection $pageSection): bool
    {
        return $admin->can('pages.manage-sections');
    }

    public function delete(Admin $admin, PageSection $pageSection): bool
    {
        return $admin->can('pages.manage-sections');
    }

    public function deleteAny(Admin $admin): bool
    {
        return $admin->can('pages.manage-sections');
    }

    public function restore(Admin $admin, PageSection $pageSection): bool
    {
        return false;
    }

    public function forceDelete(Admin $admin, PageSection $pageSection): bool
    {
        return false;
    }
}

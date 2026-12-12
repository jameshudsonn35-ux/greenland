<?php

namespace App\Livewire\Websites;

use App\Models\User;
use App\Models\WebsiteProject;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'My website projects'])]
class Projects extends Component
{
    use WithPagination;

    public function render(): View
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        $projects = WebsiteProject::query()
            ->where('user_id', $user->getKey())
            ->with(['orderItem.order.hold', 'acceptedQuotation'])
            ->orderByDesc('last_activity_at')
            ->orderByDesc('id')
            ->paginate(10);

        return view('livewire.websites.projects', ['projects' => $projects]);
    }
}

<?php

namespace App\Livewire\Business;

use App\Livewire\Messages\Index as MessagesIndex;
use Livewire\Attributes\Layout;

#[Layout('layouts.app', ['title' => 'Customer messages'])]
final class Conversations extends MessagesIndex
{
    protected function isBusinessWorkspace(): bool
    {
        return true;
    }
}

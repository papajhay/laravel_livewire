<?php

namespace App\Livewire;

use Livewire\Attributes\Session;
use Livewire\Attributes\Url;
use Livewire\Component;

class TaskSearchForm extends Component
{
    #[Url]
    #[Session]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->dispatch('search-updated', search: $this->search);
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->dispatch('search-updated', search: '');
    }

    public function render()
    {
        return view('livewire.task-search-form');
    }
}

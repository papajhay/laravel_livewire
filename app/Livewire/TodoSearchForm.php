<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Url;
use Livewire\Attributes\Session;
use Livewire\Attributes\On;

class TodoSearchForm extends Component
{
    #[Url]
    #[Session]
    public string $search = '';

    public function updatedSearch()
    {
        $this->dispatch('search-updated', search: $this->search);
    }

    public function resetFilters()
    {
        $this->search = '';
        $this->dispatch('search-updated', search: '');
    }

    public function render()
    {
        return view('livewire.todo-search-form');
    }
}
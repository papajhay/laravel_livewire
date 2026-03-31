<?php

namespace App\Livewire;

use App\Models\Todo;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Ma Todo List')]
class TodoList extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $search = '';
   
    public function updatedSearch()
    {
        $this->resetPage(); 
    }

    #[Computed]
    public function todos()
    {
       return Todo::query()
            ->when($this->search ?? '', function ($query, $search) {
                $query->where('title', 'like', '%' . $search . '%');
            })
            ->latest()
            ->paginate(5);
    }
    
    // Écoute l'événement envoyé par le composant de recherche
    #[On('search-updated')]
    public function handleSearchUpdated($search)
    {
        $this->search = $search;     
        $this->resetPage();         
    }

    public function resetFilters()
    {
        $this->dispatch('reset-all-filters');   
        $this->resetPage();
    }

    // Écoute les événements venant d'autres composants
    #[On('todo-created')]
    #[On('todo-deleted')]
    #[On('todo-updated')]
    public function refreshList()
    {
        // Les computed properties seront recalculées automatiquement
        $this->resetPage();
    }
   
    public function render()
    {
        return view('livewire.todo-list');
    }   
}
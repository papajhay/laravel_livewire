<?php

namespace App\Livewire;

use App\Models\Task;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('My Task List')]
class TaskList extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function tasks()
    {
        return Task::query()
            ->when($this->search, fn ($query, $search) => $query->where('title', 'like', "%$search%"))
            ->latest()->paginate(5);
    }

    #[On('search-updated')]
    public function handleSearchUpdated($search): void
    {
        $this->search = $search;
        $this->resetPage();
    }

    #[On('task-created')]
    #[On('task-deleted')]
    #[On('task-updated')]
    public function refreshList(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.task-list');
    }
}

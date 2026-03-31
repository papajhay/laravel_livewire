<?php

namespace App\Livewire;

use App\Models\Todo;
use Livewire\Component;
use Livewire\Attributes\Computed;

class TodoStats extends Component
{
    #[Computed]
    public function totalTodos()
    {
        return Todo::count();
    }

    #[Computed]
    public function remaining()
    {
        return Todo::where('done', false)->count();
    }

    #[Computed]
    public function completedCount()
    {
        return Todo::where('done', true)->count();
    }

    public function render()
    {
        return view('livewire.todo-stats');
    }
}
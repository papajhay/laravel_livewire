<?php

namespace App\Livewire;

use App\Enums\Status;
use App\Models\Task;
use Livewire\Attributes\Computed;
use Livewire\Component;

class TaskStats extends Component
{
    #[Computed]
    public function totalTasks()
    {
        return Task::count();
    }

    #[Computed]
    public function remaining()
    {
        return Task::where('status', '!=', Status::Done->value)->count();
    }

    #[Computed]
    public function completedCount()
    {
        return Task::where('status', Status::Done->value)->count();
    }

    public function render()
    {
        return view('livewire.task-stats');
    }
}

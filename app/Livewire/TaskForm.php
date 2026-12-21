<?php

namespace App\Livewire;

use App\Enums\Status;
use App\Models\Task;
use Illuminate\Validation\Rules\Enum;
use Livewire\Component;

class TaskForm extends Component
{
    public string $title = '';

    public ?string $description = null;

    public string $status = Status::Todo->value;

    protected function rules(): array
    {
        return [
            'title' => 'required|string|min:5|max:150',
            'description' => 'nullable|string|max:1000',
            'status' => ['required', new Enum(Status::class)],
        ];
    }

    public function addTask(): void
    {
        $this->validate();
        Task::create([
            'title' => trim($this->title),
            'description' => $this->description ? trim($this->description) : null,
            'status' => $this->status,
        ]);
        $this->reset(['title', 'description']);
        $this->status = Status::Todo->value;
        $this->dispatch('task-created');
    }

    public function render()
    {
        return view('livewire.task-form');
    }
}

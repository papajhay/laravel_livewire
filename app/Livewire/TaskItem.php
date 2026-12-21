<?php

namespace App\Livewire;

use App\Enums\Status;
use App\Models\Task;
use Illuminate\Validation\Rules\Enum;
use Livewire\Component;

class TaskItem extends Component
{
    public int $taskId;

    public ?int $editingId = null;

    public bool $showDeleteModal = false;

    public string $editingTitle = '';

    public ?string $editingDescription = null;

    public string $editingStatus = Status::Todo->value;

    public function mount($taskId): void
    {
        $this->taskId = $taskId;
    }

    public function openDeleteModal(): void
    {
        $this->showDeleteModal = true;
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
    }

    public function removeTask(): void
    {
        $this->showDeleteModal = false;
        Task::destroy($this->taskId);
        $this->dispatch('task-deleted');
    }

    public function updateStatus(string $status): void
    {
        $this->editingStatus = $status;
        $this->validate(['editingStatus' => ['required', new Enum(Status::class)]]);
        Task::whereKey($this->taskId)->update(['status' => $this->editingStatus]);
        $this->dispatch('task-updated');
    }

    public function startEdit(): void
    {
        $task = Task::find($this->taskId);
        if ($task) {
            $this->editingId = $task->id;
            $this->editingTitle = $task->title;
            $this->editingDescription = $task->description;
            $this->editingStatus = $task->status->value;
        }
    }

    public function saveEdit(): void
    {
        $this->validate([
            'editingTitle' => 'required|string|min:5|max:150',
            'editingDescription' => 'nullable|string|max:1000',
            'editingStatus' => ['required', new Enum(Status::class)],
        ]);
        Task::whereKey($this->taskId)->update([
            'title' => trim($this->editingTitle),
            'description' => $this->editingDescription ? trim($this->editingDescription) : null,
            'status' => $this->editingStatus,
        ]);
        $this->cancelEdit();
        $this->dispatch('task-updated');
    }

    public function cancelEdit(): void
    {
        $this->editingId = null;
        $this->editingTitle = '';
        $this->editingDescription = null;
        $this->editingStatus = Status::Todo->value;
    }

    public function render()
    {
        return view('livewire.task-item', ['task' => Task::find($this->taskId)]);
    }
}

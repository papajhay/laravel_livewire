<?php

namespace App\Livewire;

use App\Models\Todo;
use Livewire\Component;
use Livewire\Attributes\Validate;
use Livewire\Attributes\Locked;

class TodoItem extends Component
{
    public int $todoId;

    #[Locked]
    public ?int $editingId = null;

    public bool $showDeleteModal = false;

    #[Validate('required|string|min:5|max:150')]
    public string $editingTitle = '';

    public function mount($todoId)
    {
        $this->todoId = $todoId;
    }

    public function toggleTodo()
    {
        $todo = Todo::find($this->todoId);
        if ($todo) {
            $todo->done = !$todo->done;
            $todo->save();
            $this->dispatch('todo-updated');
        }
    }

    public function openDeleteModal(): void
    {
        $this->showDeleteModal = true;
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
    }

    public function removeTodo(): void
    {
        $this->showDeleteModal = false;
        Todo::destroy($this->todoId);
        $this->dispatch('todo-deleted');
    }

    public function startEdit()
    {
        $todo = Todo::find($this->todoId);
        if ($todo) {
            $this->editingId = $todo->id;
            $this->editingTitle = $todo->title;
        }
    }

    public function saveEdit()
    {
        $this->validateOnly('editingTitle');

        $todo = Todo::find($this->todoId);
        if ($todo) {
            $todo->title = trim($this->editingTitle);
            $todo->save();
        }

        $this->cancelEdit();
        $this->dispatch('todo-updated');
    }

    public function cancelEdit()
    {
        $this->editingId = null;
        $this->editingTitle = '';
    }

    public function render()
    {
        $todo = Todo::find($this->todoId);
        return view('livewire.todo-item', compact('todo'));
    }
}

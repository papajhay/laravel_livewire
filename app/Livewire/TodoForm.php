<?php
// app/Livewire/TodoForm.php

namespace App\Livewire;

use App\Models\Todo;
use Livewire\Component;
use Livewire\Attributes\Validate;
use Livewire\Attributes\On;

class TodoForm extends Component
{
    #[Validate('required|min:5')]
    public string $newTodo = '';

    public function addTodo()
    {
        $this->validateOnly('newTodo');

        Todo::create([
            'title' => trim($this->newTodo),
            'done'  => false,
        ]);

        $this->newTodo = '';
        $this->dispatch('todo-created');
    }

    #[On('todo-created')]
    public function resetSearch()
    {
        // Reset si nécessaire
    }

    public function render()
    {
        return view('livewire.todo-form');
    }
}
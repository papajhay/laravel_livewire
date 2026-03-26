<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;

#[Layout('components.layouts.app')]
class TodoList extends Component
{
    public array $todos = [];

    #[Rule('required|string|min:2|max:150')]
    public string $newTodo = '';

    #[Url]
    public string $search = '';

    // Pour l'édition : on garde juste l'index en cours d'édition
    public ?int $editingIndex = null;

    #[Rule('required|string|min:2|max:150')]
    public string $editingTitle = '';

    #[Computed]
    public function totalTodos(): int
    {
        return count($this->todos);
    }

    public function addTodo()
    {
        $this->validateOnly('newTodo');

        $this->todos[] = [
            'title' => trim($this->newTodo),
            'done'  => false,
        ];

        $this->newTodo = '';

         //  Reset search pour afficher le nouveau Todo
        $this->search = '';
    }

    public function toggleTodo($index)
    {
        if (isset($this->todos[$index])) {
            $this->todos[$index]['done'] = !$this->todos[$index]['done'];
        }
    }

    public function removeTodo($index)
    {
        if (isset($this->todos[$index])) {
            unset($this->todos[$index]);
            $this->todos = array_values($this->todos);
        }
    }

    public function startEdit($index)
    {
        $this->editingIndex = $index;
        $this->editingTitle = $this->todos[$index]['title'];
    }

    public function saveEdit($index)
    {
        $this->validateOnly('editingTitle');

        if (isset($this->todos[$index])) {
            $this->todos[$index]['title'] = trim($this->editingTitle);
        }

        $this->cancelEdit();
    }

    public function cancelEdit()
    {
        $this->editingIndex = null;
        $this->editingTitle = '';
    }

    #[Computed]
    public function filteredTodos()
    {
        if ($this->search === '') {
            return $this->todos; 
        }

        return collect($this->todos)
            ->filter(fn($todo) => str_contains(strtolower($todo['title']), strtolower($this->search)))
            ->values();
    }
}
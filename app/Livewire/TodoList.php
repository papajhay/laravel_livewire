<?php

namespace App\Livewire;

use App\Models\Todo;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Attributes\Validate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Session;

#[Layout('components.layouts.app')]
#[Title('Ma Todo List')]
class TodoList extends Component
{

    #[Validate('required|min:5')]
    public string $newTodo = '';

    #[Url]
    #[Session]
    public string $search = '';

    #[Url]
    #[Session]
    public string $filter = 'all';

    // Pour l'édition : on garde juste l'index en cours d'édition
    #[Locked]
    public ?int $editingId = null;

    #[Rule('required|string|min:2|max:150')]
    public string $editingTitle = '';

    #[Computed]
    public function totalTodos()
    {
        return Todo::count();
    }

     // Récupère tous les todos depuis la DB
    #[Computed]
    public function todos()
    {
        $query = Todo::query();

        // Recherche
        if ($this->search !== '') {
            $query->where('title', 'like', '%' . $this->search . '%');
        }

        // Filtre
        //if ($this->filter === 'active') {
        //    $query->where('done', false);
        //} elseif ($this->filter === 'completed') {
        //    $query->where('done', true);
        //}

        return $query->latest()->get();
    }

    public function addTodo()
    {
        $this->validateOnly('newTodo');

        Todo::create([
            'title' => trim($this->newTodo),
            'done'  => false,
        ]);

        $this->newTodo = '';

         //  Reset search pour afficher le nouveau Todo
        $this->search = '';

        $this->dispatch('todo-created');
    }

    #[Renderless]
    public function toggleTodo($id)
    {
        $todo = Todo::find($id);
        if ($todo) {
            $todo->done = !$todo->done;
            $todo->save();
        }
    }

    public function removeTodo($id)
    {
        //$todo = Todo::find($id);
        //if ($todo) {
        //    $todo->delete();
        //}
        Todo::destroy($id);
        $this->dispatch('todo-deleted');
    }

    public function startEdit($id)
    {
        $todo = Todo::find($id);
        if ($todo) {
            $this->editingId = $todo->id;
            $this->editingTitle = $todo->title;
        }
    }

    public function saveEdit($id)
    {
        $this->validateOnly('editingTitle');

         if ($this->editingId) {
            $todo = Todo::find($this->editingId);
            if ($todo) {
                $todo->title = trim($this->editingTitle);
                $todo->save();
            }
        }

        $this->cancelEdit();
        $this->dispatch('todo-updated');
    }

    public function cancelEdit()
    {
        $this->editingId = null;
        $this->editingTitle = '';
    }

    public function resetFilters()
    {
        $this->search = '';
        $this->filter = 'all';
    }

    // Écoute les événements venant d'autres composants
    #[On('todo-created')]
    #[On('todo-deleted')]
    #[On('todo-updated')]
    public function refreshList()
    {
        // Les computed properties seront recalculées automatiquement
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
    

    #[Title('Create Post')]
    public function render()
    {
        return view('livewire.todo-list');
    }
    
}
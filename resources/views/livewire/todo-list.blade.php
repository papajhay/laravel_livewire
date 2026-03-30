<div class="container mt-4 p-4 border rounded shadow-sm bg-light">
    
    <h2 class="mb-3 text-center">Ma Todo List avec Livewire</h2>

    <!-- Statistiques -->
    <div class="row mb-3 text-center">
        <div class="col">
            <h1 class="text-muted fs-5">
                Total : <strong>{{ $this->totalTodos }}</strong> |
                Restantes : <strong class="text-danger">{{ $this->remaining }}</strong> |
                Terminées : <strong class="text-success">{{ $this->completedCount }}</strong>
            </h1>
        </div>
    </div>

   <!-- Search + Filter -->
    <div class="row mb-4">
        <div class="col-md-12">
            <input
                type="text"
                class="form-control"
                placeholder="Rechercher une tâche..."
                wire:model.live.debounce.300ms="search"
            >
        </div>
    </div>
    
    <!--  Liste -->
    <ul class="list-group mb-5">
           @forelse ($this->todos as $todo)
            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                
                <div class="d-flex align-items-center flex-grow-1">
                    
                    <!-- Checkbox -->
                    <input
                        class="form-check-input me-3"
                        type="checkbox"
                        {{ $todo->done ? 'checked' : '' }}
                        wire:click="toggleTodo({{ $todo->id }})"
                    >

                    @if ($editingId === $todo->id)

                        <!--  EDIT -->
                        <div class="d-flex flex-grow-1 gap-2 align-items-center">
                            <input
                                type="text"
                                class="form-control form-control-sm"
                                wire:model.live.debounce.400ms="editingTitle"
                                wire:keydown.enter="saveEdit({{ $todo->id }})"
                                autofocus
                            >

                            <button 
                                class="btn btn-sm btn-success"
                                wire:click="saveEdit({{ $todo->id }})">
                               Enregistrer
                            </button>

                            <button 
                                class="btn btn-sm btn-outline-secondary"
                                wire:click="cancelEdit">
                                Annuler
                            </button>
                        </div>

                    @else

                        <!--  VIEW -->
                        <span class="flex-grow-1 {{ $todo->done ? 'text-decoration-line-through text-muted' : '' }}">
                            {{ $todo->title }}
                        </span>

                        <button 
                            class="btn btn-sm btn-outline-primary ms-3"
                            wire:click="startEdit({{ $todo->id }})">
                                Modifier
                        </button>

                    @endif
                </div>

                <!--  DELETE -->
                <button 
                    class="btn btn-sm btn-danger ms-2"
                    wire:click="removeTodo({{ $todo->id}})">
                    Supprimmer
                </button>

            </li>
        @empty
            <li class="list-group-item text-muted text-center py-4">
                Aucune tâche pour le moment...
            </li>
        @endforelse
    </ul>

    <!-- ADD -->
    <div class="input-group input-group-lg">
        <input
            type="text"
            class="form-control"
            placeholder="Nouvelle tâche..."
            wire:model.live.debounce.300ms="newTodo"
            wire:keydown.enter="addTodo"
        >

        <button 
            class="btn btn-primary"
            wire:click="addTodo"
            {{ trim($newTodo) === '' ? 'disabled' : '' }}
        >
            Ajouter
        </button>
    </div>

    <!-- ❗ Errors -->
    @error('newTodo')
        <div class="alert alert-danger mt-3 mb-0">
            {{ $message }}
        </div>
    @enderror

    @error('editingTitle')
        <div class="alert alert-danger mt-3 mb-0">
            {{ $message }}
        </div>
    @enderror

</div>
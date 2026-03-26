<div class="container mt-4 p-4 border rounded shadow-sm bg-light">
    
    <h2 class="mb-3 text-center">Ma Todo List avec Livewire</h2>

      <h1 class="text-muted">
             Total: {{ $this->totalTodos }}
      </h1>

    <!-- Search -->
    <input
        type="text"
        class="form-control mb-3"
        placeholder="Rechercher..."
        wire:model.live.debounce.300ms="search"
    >
    
    <!--  Liste -->
    <ul class="list-group mb-5">
           @forelse ($this->filteredTodos as $index => $todo)
            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                
                <div class="d-flex align-items-center flex-grow-1">
                    
                    <!-- Checkbox -->
                    <input
                        class="form-check-input me-3"
                        type="checkbox"
                        {{ $todo['done'] ? 'checked' : '' }}
                        wire:click="toggleTodo({{ $index }})"
                    >

                    @if ($editingIndex === $index)

                        <!--  EDIT -->
                        <div class="d-flex flex-grow-1 gap-2 align-items-center">
                            <input
                                type="text"
                                class="form-control form-control-sm"
                                wire:model.live.debounce.400ms="editingTitle"
                                wire:keydown.enter="saveEdit({{ $index }})"
                                autofocus
                            >

                            <button 
                                class="btn btn-sm btn-success"
                                wire:click="saveEdit({{ $index }})">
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
                        <span class="flex-grow-1 {{ $todo['done'] ? 'text-decoration-line-through text-muted' : '' }}">
                            {{ $todo['title'] }}
                        </span>

                        <button 
                            class="btn btn-sm btn-outline-primary ms-3"
                            wire:click="startEdit({{ $index }})">
                                Modifier
                        </button>

                    @endif
                </div>

                <!--  DELETE -->
                <button 
                    class="btn btn-sm btn-danger ms-2"
                    wire:click="removeTodo({{ $index }})">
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
            {{ trim($newTodo) === '' ? 'disabled' : '' }}>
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
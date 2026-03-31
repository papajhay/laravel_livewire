<li class="list-group-item d-flex justify-content-between align-items-center py-3">
    <div class="d-flex align-items-center flex-grow-1">
        <input
            class="form-check-input me-3"
            type="checkbox"
            {{ $todo->done ? 'checked' : '' }}
            wire:click="toggleTodo"
        >

        @if ($editingId === $todo->id)
            <!-- EDIT -->
            <div class="d-flex flex-grow-1 gap-2 align-items-center">
                <input
                    type="text"
                    class="form-control form-control-sm"
                    wire:model.live.debounce.400ms="editingTitle"
                    wire:keydown.enter="saveEdit"
                    autofocus
                >
                <!-- Message d'erreur juste en dessous du champ -->
                @error('editingTitle')
                    <div class="alert alert-danger mt-1 mb-0 py-1 small">
                        {{ $message }}
                    </div>
                @enderror

                <button 
                    class="btn btn-sm btn-success"
                    wire:click="saveEdit">
                    Enregistrer
                </button>

                <button 
                    class="btn btn-sm btn-outline-secondary"
                    wire:click="cancelEdit">
                    Annuler
                </button>
            </div>
        @else
            <!-- VIEW -->
            <span class="flex-grow-1 {{ $todo->done ? 'text-decoration-line-through text-muted' : '' }}">
                {{ $todo->title }}
            </span>

            <button 
                class="btn btn-sm btn-outline-primary ms-3"
                wire:click="startEdit">
                Modifier
            </button>
        @endif
      
   </div>

    <!-- DELETE -->
    <button 
        class="btn btn-sm btn-danger ms-2"
        wire:click="removeTodo">
        Supprimer
    </button>

</li>

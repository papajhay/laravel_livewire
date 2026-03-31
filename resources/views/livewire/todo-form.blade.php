<div class="input-group input-group-lg flex-column">
    <div class="d-flex">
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

   @error('newTodo')
        <div class="alert alert-danger mt-2 w-100">
            {{ $message }}
        </div>
    @enderror

</div>
<div class="filters mb-4">
    <div class="input-group">
        <input 
            class="form-control" 
            wire:model.live="search" 
            placeholder="Rechercher une tâche..."
         >
        <button class="btn btn-outline-secondary" wire:click="resetFilters">
            Reset
        </button>
    </div>
</div>
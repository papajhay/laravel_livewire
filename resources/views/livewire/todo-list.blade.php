<div class="container mt-4 p-4 border rounded shadow-sm bg-light">
    
    <h2 class="mb-3 text-center">Ma Todo List avec Livewire</h2>

   <div>
        {{-- Stats --}}
        <livewire:todo-stats />

        {{-- Filtres --}}
        <livewire:todo-search-form />

        {{-- Liste des todos --}}
        <ul class="list-group mb-5">
            @forelse($this->todos as $todo)
                <livewire:todo-item :todo-id="$todo->id" :key="$todo->id" />
            @empty
                <li class="list-group-item text-muted text-center py-4">
                    Aucune tâche pour le moment...
                </li>
            @endforelse
        </ul>

         <div class="m-3 d-flex justify-content-center">
            {{ $this->todos->links() }}
        </div>

        {{-- Formulaire d'ajout --}}
        <livewire:todo-form />
    </div>

</div>
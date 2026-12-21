<div class="container mt-4 p-4 border rounded shadow-sm bg-light">
    <h2 class="mb-3 text-center">My Task List</h2>
    <livewire:task-stats />
    <livewire:task-search-form />
    <ul class="list-group mb-5">
        @forelse($this->tasks as $task)
            <livewire:task-item :task-id="$task->id" :key="$task->id" />
        @empty
            <li class="list-group-item text-muted text-center py-4">No tasks yet...</li>
        @endforelse
    </ul>
    <div class="m-3 d-flex justify-content-center">{{ $this->tasks->links() }}</div>
    <livewire:task-form />
</div>

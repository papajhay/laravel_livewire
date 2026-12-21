<li class="list-group-item py-3">
    @if ($task)
        @if ($editingId === $task->id)
            <div class="d-grid gap-2">
                <input class="form-control" wire:model="editingTitle">
                <textarea class="form-control" wire:model="editingDescription"></textarea>
                <select class="form-select" wire:model="editingStatus">
                    @foreach (\App\Enums\Status::cases() as $availableStatus)
                        <option value="{{ $availableStatus->value }}">{{ ucfirst($availableStatus->value) }}</option>
                    @endforeach
                </select>
                <div><button class="btn btn-success btn-sm" wire:click="saveEdit">Save</button> <button class="btn btn-outline-secondary btn-sm" wire:click="cancelEdit">Cancel</button></div>
            </div>
        @else
            <div class="d-flex justify-content-between align-items-start gap-3">
                <div class="flex-grow-1">
                    <strong>{{ $task->title }}</strong>
                    <span class="badge text-bg-secondary ms-2">{{ $task->status->value }}</span>
                    @if ($task->description)<p class="mb-0 text-muted">{{ $task->description }}</p>@endif
                </div>
                <select class="form-select form-select-sm w-auto" wire:change="updateStatus($event.target.value)">
                    @foreach (\App\Enums\Status::cases() as $status)<option value="{{ $status->value }}" @selected($task->status === $status)>{{ $status->value }}</option>@endforeach
                </select>
                <button class="btn btn-sm btn-outline-primary" wire:click="startEdit">Edit</button>
                <button class="btn btn-sm btn-danger" wire:click="openDeleteModal">Delete</button>
            </div>
        @endif
    @endif
    @if ($showDeleteModal && $task)
        <div class="modal d-block" style="background-color: rgba(0,0,0,.5)" role="dialog">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5">Delete task?</h2><button class="btn-close" wire:click="closeDeleteModal"></button></div><div class="modal-body">This action cannot be undone.</div><div class="modal-footer"><button class="btn btn-outline-secondary" wire:click="closeDeleteModal">Cancel</button><button class="btn btn-danger" wire:click="removeTask">Delete</button></div></div></div>
        </div>
    @endif
</li>

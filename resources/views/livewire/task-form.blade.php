<form wire:submit="addTask" class="mb-4">
    <input class="form-control mb-2" type="text" placeholder="Task title" wire:model="title">
    @error('title') <div class="text-danger">{{ $message }}</div> @enderror
    <textarea class="form-control mb-2" placeholder="Description (optional)" wire:model="description"></textarea>
    @error('description') <div class="text-danger">{{ $message }}</div> @enderror
    <div class="d-flex gap-2">
        <select class="form-select" wire:model="status">
            @foreach (\App\Enums\Status::cases() as $availableStatus)
                <option value="{{ $availableStatus->value }}">{{ ucfirst($availableStatus->value) }}</option>
            @endforeach
        </select>
        <button class="btn btn-primary" type="submit">Add</button>
    </div>
    @error('status') <div class="text-danger">{{ $message }}</div> @enderror
</form>

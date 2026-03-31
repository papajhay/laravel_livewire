  <div class="row mb-3 text-center">
        <div class="col">
            <h1 class="text-muted fs-5">
                Total : <strong>{{ $this->totalTodos }}</strong> |
                Restantes : <strong class="text-danger">{{ $this->remaining }}</strong> |
                Terminées : <strong class="text-success">{{ $this->completedCount }}</strong>
            </h1>
        </div>
    </div>
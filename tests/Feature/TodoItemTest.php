<?php

namespace Tests\Feature;

use App\Livewire\TodoItem;
use App\Models\Todo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TodoItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_todo_does_not_render_a_missing_todo(): void
    {
        $todo = Todo::create(['title' => 'Tâche à supprimer']);

        Livewire::test(TodoItem::class, ['todoId' => $todo->id])
            ->call('openDeleteModal')
            ->assertSet('showDeleteModal', true)
            ->assertSee('Delete Todo?')
            ->assertSee('Are you sure you want to delete this Todo? This action cannot be undone.')
            ->call('removeTodo');

        $this->assertDatabaseMissing('todos', ['id' => $todo->id]);
    }
}

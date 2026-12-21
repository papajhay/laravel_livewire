<?php

namespace Tests\Feature;

use App\Enums\Status;
use App\Livewire\TaskForm;
use App\Livewire\TaskItem;
use App\Livewire\TaskList;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_tasks_have_the_expected_structure_and_default_status(): void
    {
        $task = Task::create(['title' => 'Write tests']);

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Write tests', 'status' => 'todo']);
        $this->assertNull($task->description);
        $this->assertSame(Status::Todo, $task->fresh()->status);
        $this->assertNotNull($task->created_at);
        $this->assertNotNull($task->updated_at);
    }

    public function test_task_can_be_created_listed_and_updated(): void
    {
        Livewire::test(TaskList::class)
            ->set('search', '')
            ->assertSee('No tasks yet...');

        Livewire::test(TaskForm::class)
            ->set('title', 'Build the task form')
            ->set('description', 'Optional details')
            ->set('status', Status::Progress->value)
            ->call('addTask')
            ->assertHasNoErrors();

        $task = Task::firstOrFail();
        $this->assertSame(Status::Progress, $task->status);

        Livewire::test(TaskItem::class, ['taskId' => $task->id])
            ->call('startEdit')
            ->set('editingTitle', 'Updated task title')
            ->set('editingStatus', Status::Done->value)
            ->call('saveEdit')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Updated task title', 'status' => 'done']);
    }

    public function test_invalid_status_is_rejected(): void
    {
        Livewire::test(TaskForm::class)
            ->set('title', 'A valid title')
            ->set('status', 'invalid')
            ->call('addTask')
            ->assertHasErrors(['status']);
    }

    public function test_deleting_a_task_removes_it_after_confirmation(): void
    {
        $task = Task::create(['title' => 'Task to delete']);

        Livewire::test(TaskItem::class, ['taskId' => $task->id])
            ->call('openDeleteModal')
            ->assertSet('showDeleteModal', true)
            ->call('removeTask');

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }
}

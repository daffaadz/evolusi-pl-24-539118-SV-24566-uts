<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskChecklist;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskChecklistApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_checklists(): void
    {
        $response = $this->getJson('/api/tasks/1/checklists');

        $response->assertStatus(401);
    }

    public function test_user_can_create_and_list_checklists_for_their_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending',
        ]);

        $createFirst = $this->actingAs($user, 'sanctum')
            ->postJson('/api/tasks/'.$task->id.'/checklists', [
                'title' => 'Tulis spesifikasi PRD',
                'note' => 'Maksimal satu halaman',
            ]);

        $createFirst->assertStatus(201)
            ->assertJson([
                'message' => 'Checklist item created successfully',
                'data' => [
                    'task_id' => $task->id,
                    'title' => 'Tulis spesifikasi PRD',
                    'note' => 'Maksimal satu halaman',
                    'is_done' => false,
                ],
            ]);

        $createSecond = $this->actingAs($user, 'sanctum')
            ->postJson('/api/tasks/'.$task->id.'/checklists', [
                'title' => 'Siapkan file migrasi',
            ]);

        $createSecond->assertStatus(201)
            ->assertJson([
                'data' => [
                    'task_id' => $task->id,
                    'title' => 'Siapkan file migrasi',
                    'note' => null,
                    'is_done' => false,
                ],
            ]);

        $listResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/tasks/'.$task->id.'/checklists');

        $listResponse->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $this->assertDatabaseHas('task_checklists', [
            'task_id' => $task->id,
            'title' => 'Tulis spesifikasi PRD',
        ]);
    }

    public function test_fourth_checklist_item_on_same_task_is_rejected_with_422(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create([
            'user_id' => $user->id,
            'status' => 'in_progress',
        ]);

        TaskChecklist::create(['task_id' => $task->id, 'title' => 'Langkah 1']);
        TaskChecklist::create(['task_id' => $task->id, 'title' => 'Langkah 2']);
        TaskChecklist::create(['task_id' => $task->id, 'title' => 'Langkah 3']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/tasks/'.$task->id.'/checklists', [
                'title' => 'Langkah 4 melebihi batas',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Maksimal 3 item checklist per tugas.',
            ])
            ->assertJsonValidationErrors(['checklist']);

        $this->assertSame(3, $task->checklists()->count());
    }

    public function test_modifying_checklist_on_completed_task_is_rejected_with_422(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create([
            'user_id' => $user->id,
            'status' => 'completed',
        ]);

        $item = TaskChecklist::create([
            'task_id' => $task->id,
            'title' => 'Langkah terkunci',
            'is_done' => false,
        ]);

        $postResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/tasks/'.$task->id.'/checklists', [
                'title' => 'Tambah saat selesai',
            ]);

        $postResponse->assertStatus(422)
            ->assertJson([
                'message' => 'Checklist tidak dapat diubah karena tugas sudah selesai.',
            ])
            ->assertJsonValidationErrors(['status']);

        $patchResponse = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/tasks/'.$task->id.'/checklists/'.$item->id, [
                'is_done' => true,
            ]);

        $patchResponse->assertStatus(422)
            ->assertJson([
                'message' => 'Checklist tidak dapat diubah karena tugas sudah selesai.',
            ]);

        $deleteResponse = $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/tasks/'.$task->id.'/checklists/'.$item->id);

        $deleteResponse->assertStatus(422)
            ->assertJson([
                'message' => 'Checklist tidak dapat diubah karena tugas sudah selesai.',
            ]);
    }

    public function test_duplicate_checklist_title_on_same_task_is_rejected_with_422(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending',
        ]);
        $otherTask = Task::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending',
        ]);

        TaskChecklist::create([
            'task_id' => $task->id,
            'title' => 'Setup database',
        ]);

        $duplicateResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/tasks/'.$task->id.'/checklists', [
                'title' => 'Setup database',
            ]);

        $duplicateResponse->assertStatus(422)
            ->assertJsonValidationErrors(['title']);

        $otherTaskResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/tasks/'.$otherTask->id.'/checklists', [
                'title' => 'Setup database',
            ]);

        $otherTaskResponse->assertStatus(201);
    }

    public function test_user_can_toggle_and_delete_checklist_item_on_active_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create([
            'user_id' => $user->id,
            'status' => 'in_progress',
        ]);

        $item = TaskChecklist::create([
            'task_id' => $task->id,
            'title' => 'Uji integrasi frontend',
            'is_done' => false,
        ]);

        $patchResponse = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/tasks/'.$task->id.'/checklists/'.$item->id, [
                'is_done' => true,
                'note' => 'Sudah lulus uji',
            ]);

        $patchResponse->assertStatus(200)
            ->assertJson([
                'message' => 'Checklist item updated successfully',
                'data' => [
                    'id' => $item->id,
                    'is_done' => true,
                    'note' => 'Sudah lulus uji',
                ],
            ]);

        $deleteResponse = $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/tasks/'.$task->id.'/checklists/'.$item->id);

        $deleteResponse->assertStatus(200)
            ->assertJson([
                'message' => 'Checklist item deleted successfully',
            ]);

        $this->assertDatabaseMissing('task_checklists', [
            'id' => $item->id,
        ]);
    }

    public function test_user_cannot_access_or_modify_other_users_task_checklists(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $task = Task::factory()->create([
            'user_id' => $owner->id,
            'status' => 'pending',
        ]);
        $item = TaskChecklist::create([
            'task_id' => $task->id,
            'title' => 'Checklist rahasia',
        ]);

        $this->actingAs($intruder, 'sanctum')
            ->getJson('/api/tasks/'.$task->id.'/checklists')
            ->assertStatus(404);

        $this->actingAs($intruder, 'sanctum')
            ->postJson('/api/tasks/'.$task->id.'/checklists', [
                'title' => 'Sisipan ilegal',
            ])
            ->assertStatus(404);

        $this->actingAs($intruder, 'sanctum')
            ->patchJson('/api/tasks/'.$task->id.'/checklists/'.$item->id, [
                'is_done' => true,
            ])
            ->assertStatus(404);

        $this->actingAs($intruder, 'sanctum')
            ->deleteJson('/api/tasks/'.$task->id.'/checklists/'.$item->id)
            ->assertStatus(404);
    }
}

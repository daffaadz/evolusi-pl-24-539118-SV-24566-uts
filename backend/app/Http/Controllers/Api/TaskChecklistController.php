<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskChecklist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskChecklistController extends Controller
{
    private const MAX_CHECKLIST_ITEMS = 3;

    /**
     * List checklist items for a specific task owned by the authenticated user.
     */
    public function index(Request $request, int $task): JsonResponse
    {
        $taskModel = $this->findUserTask($request, $task);

        if (! $taskModel) {
            return $this->taskNotFoundResponse();
        }

        return response()->json([
            'data' => $taskModel->checklists()->orderBy('id')->get(),
        ], 200);
    }

    /**
     * Store a new checklist item for an active (non-completed) task.
     */
    public function store(Request $request, int $task): JsonResponse
    {
        $taskModel = $this->findUserTask($request, $task);

        if (! $taskModel) {
            return $this->taskNotFoundResponse();
        }

        if ($taskModel->status === 'completed') {
            return $this->completedTaskLockedResponse();
        }

        if ($taskModel->checklists()->count() >= self::MAX_CHECKLIST_ITEMS) {
            return response()->json([
                'message' => 'Maksimal 3 item checklist per tugas.',
                'errors' => [
                    'checklist' => ['Maksimal 3 item checklist per tugas.'],
                ],
            ], 422);
        }

        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'max:120',
                Rule::unique('task_checklists', 'title')->where('task_id', $taskModel->id),
            ],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $item = $taskModel->checklists()->create([
            'title' => $validated['title'],
            'note' => $validated['note'] ?? null,
            'is_done' => false,
        ]);

        return response()->json([
            'message' => 'Checklist item created successfully',
            'data' => $item,
        ], 201);
    }

    /**
     * Update an existing checklist item on an active task.
     */
    public function update(Request $request, int $task, int $checklist): JsonResponse
    {
        $taskModel = $this->findUserTask($request, $task);

        if (! $taskModel) {
            return $this->taskNotFoundResponse();
        }

        $item = $this->findTaskChecklist($taskModel, $checklist);

        if (! $item) {
            return $this->checklistNotFoundResponse();
        }

        if ($taskModel->status === 'completed') {
            return $this->completedTaskLockedResponse();
        }

        $validated = $request->validate([
            'title' => [
                'sometimes',
                'required',
                'string',
                'max:120',
                Rule::unique('task_checklists', 'title')
                    ->where('task_id', $taskModel->id)
                    ->ignore($item->id),
            ],
            'note' => ['nullable', 'string', 'max:255'],
            'is_done' => ['sometimes', 'boolean'],
        ]);

        $item->update($validated);

        return response()->json([
            'message' => 'Checklist item updated successfully',
            'data' => $item,
        ], 200);
    }

    /**
     * Delete a checklist item from an active task.
     */
    public function destroy(Request $request, int $task, int $checklist): JsonResponse
    {
        $taskModel = $this->findUserTask($request, $task);

        if (! $taskModel) {
            return $this->taskNotFoundResponse();
        }

        $item = $this->findTaskChecklist($taskModel, $checklist);

        if (! $item) {
            return $this->checklistNotFoundResponse();
        }

        if ($taskModel->status === 'completed') {
            return $this->completedTaskLockedResponse();
        }

        $item->delete();

        return response()->json([
            'message' => 'Checklist item deleted successfully',
        ], 200);
    }

    private function findUserTask(Request $request, int $taskId): ?Task
    {
        return $request->user()->tasks()->find($taskId);
    }

    private function findTaskChecklist(Task $task, int $checklistId): ?TaskChecklist
    {
        return $task->checklists()->find($checklistId);
    }

    private function taskNotFoundResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Task not found',
        ], 404);
    }

    private function checklistNotFoundResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Checklist not found',
        ], 404);
    }

    private function completedTaskLockedResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Checklist tidak dapat diubah karena tugas sudah selesai.',
            'errors' => [
                'status' => ['Checklist tidak dapat diubah karena tugas sudah selesai.'],
            ],
        ], 422);
    }
}

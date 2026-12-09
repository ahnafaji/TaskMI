<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TaskController extends Controller
{
    // GET /api/tasks — ambil semua tugas
    public function index(Request $request): JsonResponse
    {
        $query = Task::query()->orderBy('deadline')->orderBy('created_at', 'desc');

        // Map incoming status code (todo/wip/done) to DB label before filtering.
        if ($request->status && $request->status !== 'all') {
            $statusFilter = Task::$statusLabels[$request->status] ?? $request->status;
            $query->where('status', $statusFilter);
        }

        $tasks = $query->get()->map(fn($t) => $this->formatTask($t instanceof Task ? $t : Task::findOrFail($t->id)));

        return response()->json([
            'data'  => $tasks,
            'stats' => [
                    'total' => Task::count(),
                    // counts use DB labels
                    'todo'  => Task::where('status', Task::$statusLabels['todo'])->count(),
                    'wip'   => Task::where('status', Task::$statusLabels['wip'])->count(),
                    'done'  => Task::where('status', Task::$statusLabels['done'])->count(),
            ],
        ]);
    }

    // POST /api/tasks — buat tugas baru
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'mata_kuliah' => 'required|in:pwl,ppm,api,ppl,stat,uix',
            'status'      => 'sometimes|in:todo,wip,done',
            'deadline'    => 'nullable|date',
        ]);

        // map incoming `mata_kuliah` to DB column `category`
        if (isset($validated['mata_kuliah'])) {
            $validated['category'] = $validated['mata_kuliah'];
            unset($validated['mata_kuliah']);
        }

        // map incoming `status` code to DB label (e.g. 'done' -> 'Selesai')
        if (isset($validated['status'])) {
            $validated['status'] = Task::$statusLabels[$validated['status']] ?? $validated['status'];
        }

        $task = Task::create($validated);

        return response()->json([
            'message' => 'Tugas berhasil ditambahkan',
            'data'    => $this->formatTask($task),
        ], 201);
    }

    // PUT /api/tasks/{id} — update tugas
    public function update(Request $request, Task $task): JsonResponse
    {
        $validated = $request->validate([
            'title'       => 'sometimes|string|max:255',
            'mata_kuliah' => 'sometimes|in:pwl,ppm,api,ppl,stat,uix',
            'status'      => 'sometimes|in:todo,wip,done',
            'deadline'    => 'nullable|date',
        ]);

        // map incoming `mata_kuliah` to DB column `category` for updates too
        if (isset($validated['mata_kuliah'])) {
            $validated['category'] = $validated['mata_kuliah'];
            unset($validated['mata_kuliah']);
        }

        // map incoming `status` code to DB label for updates too
        if (isset($validated['status'])) {
            $validated['status'] = Task::$statusLabels[$validated['status']] ?? $validated['status'];
        }

        $task->update($validated);

        return response()->json([
            'message' => 'Tugas berhasil diperbarui',
            'data'    => $this->formatTask($task->fresh()),
        ]);
    }

    // DELETE /api/tasks/{id} — hapus tugas
    public function destroy(Task $task): JsonResponse
    {
        $task->delete();
        return response()->json(['message' => 'Tugas berhasil dihapus']);
    }

    // Helper: format task untuk response
    private function formatTask(Task $task): array
    {
        return [
            'id'                 => $task->id,
            'title'              => $task->title,
            // keep response key `mata_kuliah` for frontend compatibility
            'mata_kuliah'        => $task->category,
            'mata_kuliah_label'  => $task->mata_kuliah_label,
            // expose `status` as the internal code (todo/wip/done) when possible
            'status'             => (array_search($task->status, Task::$statusLabels, true) !== false)
                                    ? array_search($task->status, Task::$statusLabels, true)
                                    : $task->status,
            // `status_label` is the human readable label
            'status_label'       => $task->status_label,
            'deadline'           => $task->deadline ? \Illuminate\Support\Carbon::make($task->deadline)->format('Y-m-d') : null,
            'days_left'          => $task->days_left,
            'is_urgent'          => $task->is_urgent,
            'created_at'         => $task->created_at->toDateTimeString(),
        ];
    }
}

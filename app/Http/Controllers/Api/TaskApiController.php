<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\Task;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TaskApiController extends Controller
{
    /**
     * List Tasks Matching Web Authorization & Filters
     */
    public function index(Request $request)
    {
        $authUser = $request->user();
        $currentEmp = $authUser->employee;

        if (!$currentEmp) {
            return response()->json([
                'success' => false,
                'message' => 'Profil karyawan tidak ditemukan untuk akun ini.',
            ], 422);
        }

        $scope = $request->query('scope'); // null | department | individual | daily
        $status = $request->query('status');
        $department = $request->query('department');

        $query = Task::with(['creator', 'assignedEmployee'])->orderBy('created_at', 'desc');

        if ($authUser->isDirektur()) {
            if ($department) {
                $query->where('department', $department);
            }
        } else {
            $userDept = $authUser->department;
            $query->where('department', $userDept);

            if ($scope === 'daily') {
                $query->where('is_daily', true);
                if ($authUser->isKaryawan()) {
                    $query->where('assigned_to', $currentEmp->id);
                }
            } elseif ($scope === 'individual') {
                $query->where('scope', 'individual')
                    ->where(function ($sub) use ($currentEmp) {
                        $sub->where('assigned_to', $currentEmp->id)
                            ->orWhere('created_by', $currentEmp->id);
                    });
            } elseif ($scope === 'department') {
                $query->where('scope', 'department');
            } elseif ($authUser->isKaryawan()) {
                $query->where(function ($q) use ($currentEmp) {
                    $q->where('scope', 'department')
                      ->orWhere('assigned_to', $currentEmp->id)
                      ->orWhere('created_by', $currentEmp->id);
                });
            }
        }

        if ($authUser->isDirektur() && $scope) {
            if ($scope === 'daily') {
                $query->where('is_daily', true);
            } elseif (in_array($scope, ['department', 'individual'], true)) {
                $query->where('scope', $scope);
            }
        }

        if ($status) {
            $query->where('status', $status);
        }

        $tasks = $query->take(50)->get()->map(function (Task $task) use ($currentEmp) {
            return [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'department' => $task->department,
                'scope' => $task->scope,
                'is_daily' => (bool) $task->is_daily,
                'task_date' => $task->task_date ? Carbon::parse($task->task_date)->toDateString() : null,
                'due_date' => $task->due_date ? Carbon::parse($task->due_date)->toDateString() : null,
                'priority' => $task->priority,
                'status' => $task->status,
                'progress_percentage' => (int) $task->progress_percentage,
                'created_by' => $task->created_by,
                'creator_name' => $task->creator?->name ?? 'Sistem',
                'assigned_to' => $task->assigned_to,
                'assigned_name' => $task->assignedEmployee?->name ?? ($task->scope === 'department' ? "Tim {$task->department}" : '-'),
                'can_delete' => (int) $task->created_by === (int) $currentEmp->id,
                'created_at' => $task->created_at?->toIso8601String(),
            ];
        });

        // Daftar karyawan untuk dropdown PIC (Manager / Direktur)
        $assignableEmployees = [];
        if ($authUser->isDirektur()) {
            $assignableEmployees = Employee::orderBy('name')->get(['id', 'name', 'department'])->toArray();
        } elseif ($authUser->isManager()) {
            $assignableEmployees = Employee::where('department', $authUser->department)
                ->orderBy('name')
                ->get(['id', 'name', 'department'])
                ->toArray();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'can_create_department_task' => $authUser->isManager() || $authUser->isDirektur(),
                'assignable_employees' => $assignableEmployees,
                'tasks' => $tasks,
            ],
        ]);
    }

    /**
     * Store New Task Matching TaskController@store Business Rules
     */
    public function store(Request $request)
    {
        $authUser = $request->user();
        $currentEmp = $authUser->employee;

        if (!$currentEmp) {
            return response()->json([
                'success' => false,
                'message' => 'Profil karyawan tidak ditemukan.',
            ], 422);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'scope' => 'required|in:department,individual',
            'assigned_to' => 'nullable|exists:employees,id',
            'priority' => 'required|in:low,medium,high,urgent',
            'due_date' => 'nullable|date',
            'department' => 'nullable|string',
            'is_daily' => 'nullable|boolean',
            'task_date' => 'nullable|date',
        ]);

        if ($request->scope === 'department' && !$authUser->isManager() && !$authUser->isDirektur()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Manager Departemen atau Direktur yang berwenang membuat tugas skala Tim Departemen.',
            ], 403);
        }

        $assignedToId = null;
        if ($request->scope === 'individual') {
            $assignedToId = $authUser->isKaryawan()
                ? $currentEmp->id
                : ($request->assigned_to ?? $currentEmp->id);
        }

        $dept = $authUser->isDirektur() ? ($request->department ?? 'HR') : $authUser->department;
        $isDaily = $request->boolean('is_daily');
        $taskDate = $isDaily ? ($request->task_date ?? now()->toDateString()) : null;
        $dueDate = $isDaily ? $taskDate : $request->due_date;

        $newTask = Task::create([
            'title' => trim($request->title),
            'description' => $request->description,
            'department' => $dept,
            'scope' => $request->scope,
            'is_daily' => $isDaily,
            'task_date' => $taskDate,
            'created_by' => $currentEmp->id,
            'assigned_to' => $assignedToId,
            'priority' => $request->priority,
            'status' => 'todo',
            'progress_percentage' => 0,
            'due_date' => $dueDate,
        ]);

        try {
            if ($assignedToId) {
                $assignedUser = User::where('employee_id', $assignedToId)->first();
                if ($assignedUser && $assignedUser->id !== $authUser->id) {
                    $assignedUser->notify(new GeneralNotification(
                        'Tugas Baru Ditugaskan',
                        "Anda ditugaskan pada tugas: '{$newTask->title}' (Prioritas: " . ucfirst($newTask->priority) . ") oleh {$authUser->name}.",
                        route('tasks.index'),
                        'task',
                        'blue'
                    ));
                }
            } elseif ($request->scope === 'department') {
                $deptMembers = User::where('department', $dept)->where('id', '!=', $authUser->id)->get();
                foreach ($deptMembers as $member) {
                    $member->notify(new GeneralNotification(
                        'Tugas Tim Departemen Baru',
                        "Tugas baru tim {$dept}: '{$newTask->title}' telah ditambahkan oleh {$authUser->name}.",
                        route('tasks.index'),
                        'groups',
                        'blue'
                    ));
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Mobile TaskApiController store notify error: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Tugas baru berhasil dibuat.',
            'data' => $newTask,
        ], 201);
    }

    /**
     * Update Task Progress & Status
     */
    public function updateProgress(Request $request, $id)
    {
        $task = Task::findOrFail($id);
        $authUser = $request->user();

        if (!$authUser->isDirektur() && $authUser->department !== $task->department) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak berwenang mengupdate tugas departemen lain.',
            ], 403);
        }

        $request->validate([
            'status' => 'required|in:todo,in_progress,review,completed',
            'progress_percentage' => 'required|integer|min:0|max:100',
        ]);

        $task->update([
            'status' => $request->status,
            'progress_percentage' => $request->progress_percentage,
            'completed_at' => $request->status === 'completed' ? Carbon::now()->toDateString() : null,
        ]);

        try {
            $creatorUser = User::where('employee_id', $task->created_by)->first();
            if ($creatorUser && $creatorUser->id !== $authUser->id) {
                $statusMap = [
                    'todo' => 'To Do',
                    'in_progress' => 'Sedang Dikerjakan',
                    'review' => 'Menunggu Review',
                    'completed' => 'Selesai',
                ];
                $creatorUser->notify(new GeneralNotification(
                    'Progres Tugas Diperbarui',
                    "Tugas '{$task->title}' diperbarui oleh {$authUser->name}: Status {$statusMap[$task->status]}, progres {$task->progress_percentage}%.",
                    route('tasks.index'),
                    'check_circle',
                    $task->status === 'completed' ? 'emerald' : 'blue'
                ));
            }
        } catch (\Throwable $e) {
            Log::warning('Mobile TaskApiController updateProgress notify error: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => "Progres tugas '{$task->title}' berhasil diperbarui ke {$task->progress_percentage}%.",
        ]);
    }

    /**
     * Delete Task (Creator Only)
     */
    public function destroy(Request $request, $id)
    {
        $task = Task::findOrFail($id);
        $authUser = $request->user();
        $currentEmp = $authUser->employee;

        if (!$currentEmp || (int) $task->created_by !== (int) $currentEmp->id) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Hanya pembuat tugas ini yang dapat menghapusnya.',
            ], 403);
        }

        $title = $task->title;
        $task->delete();

        ActivityLog::record(
            'DELETE_TASK_MOBILE',
            'Manajemen Tugas',
            "Pembuat tugas menghapus task '{$title}' melalui aplikasi mobile.",
            ['task_id' => (int) $id]
        );

        return response()->json([
            'success' => true,
            'message' => "Tugas '{$title}' berhasil dihapus.",
        ]);
    }
}


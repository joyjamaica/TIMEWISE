<?php

namespace App\Http\Controllers\Collaborate;

use App\Http\Controllers\Controller;
use App\Services\BrevoService;
use Illuminate\Support\Facades\Gate;
use App\Models\TeamTask;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    private function rules(Team $team): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(array_keys(TeamTask::STATUSES))],
            'due_date' => ['required', 'date'],
            // The assignee must belong to this team.
            'assignee_id' => ['nullable', Rule::exists('team_members', 'user_id')->where('team_id', $team->id)],
        ];
    }

    public function store(Request $request, Team $team)
    {
        Gate::authorize('view', $team);
        $data = $request->validate($this->rules($team));

        $task = $team->tasks()->create($data + ['created_by' => $request->user()->id]);
        $message = 'Task added.';

        if ($task->assignee_id && ! app(BrevoService::class)->sendTaskAssignedEmail($task, $task->assignee)) {
            $message .= ' Assignment email could not be sent; check the application logs.';
        }

        return back()->with('status', $message);
    }

    public function update(Request $request, Team $team, TeamTask $task)
    {
        Gate::authorize('view', $team);
        $previousAssigneeId = $task->assignee_id;
        $task->update($request->validate($this->rules($team)));

        $message = 'Task updated.';

        if (
            $task->assignee_id &&
            (string) $task->assignee_id !== (string) $previousAssigneeId &&
            ! app(BrevoService::class)->sendTaskAssignedEmail($task, $task->assignee)
        ) {
            $message .= ' Assignment email could not be sent; check the application logs.';
        }

        return back()->with('status', $message);
    }

    public function updateStatus(Request $request, Team $team, TeamTask $task)
    {
        Gate::authorize('view', $team);
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(TeamTask::STATUSES))]]);
        $task->update($data);

        $message = 'Moved to '.TeamTask::STATUSES[$data['status']].'.';

        if ($request->expectsJson()) {
            [$label, $tone] = $task->badge();

            return response()->json([
                'status' => $task->status,
                'badge' => ['label' => $label, 'tone' => $tone],
                'message' => $message,
            ]);
        }

        return back()->with('status', $message);
    }

    public function destroy(Request $request, Team $team, TeamTask $task)
    {
        Gate::authorize('view', $team);
        abort_unless(
            $request->user()->id === $team->owner_id || $request->user()->id === $task->created_by,
            403,
            'Only the team owner or the task’s creator can delete it.'
        );
        $task->delete();

        return back()->with('status', 'Task deleted.');
    }
}

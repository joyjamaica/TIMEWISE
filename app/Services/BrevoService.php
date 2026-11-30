<?php

namespace App\Services;

use App\Mail\TaskAssignedMail;
use App\Models\TeamTask;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class BrevoService
{
    public function sendTaskAssignedEmail(TeamTask $task, User $assignee): bool
    {
        try {
            Mail::send(new TaskAssignedMail($task, $assignee));
        } catch (TransportExceptionInterface $exception) {
            Log::error('Brevo task assignment email failed through the configured mailer.', [
                'task_id' => $task->id,
                'assignee_id' => $assignee->id,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }

        return true;
    }
}

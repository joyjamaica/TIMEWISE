<?php

namespace App\Services;

use App\Models\TeamTask;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BrevoService
{
    public function sendTaskAssignedEmail(TeamTask $task, User $assignee): bool
    {
        $apiKey = config('services.brevo.api_key');
        $senderEmail = config('services.brevo.sender_email');

        if (! $apiKey || ! $senderEmail) {
            Log::error('Brevo task assignment email is not configured.', [
                'task_id' => $task->id,
                'assignee_id' => $assignee->id,
            ]);

            return false;
        }

        $task->loadMissing('team');

        $content = '<p>Hi '.e($assignee->name).',</p>'
            .'<p>You have been assigned a task in '.e($task->team->name).':</p>'
            .'<p><strong>'.e($task->title).'</strong></p>';

        if ($task->due_date) {
            $content .= '<p>Due date: '.e($task->due_date->format('F j, Y')).'</p>';
        }

        if ($task->description) {
            $content .= '<p>'.nl2br(e($task->description)).'</p>';
        }

        $content .= '<p>Sign in to TIMEWISE to view the task.</p>';

        try {
            $response = Http::timeout(10)
                ->withHeaders(['api-key' => $apiKey])
                ->post('https://api.brevo.com/v3/smtp/email', [
                    'sender' => [
                        'email' => $senderEmail,
                        'name' => config('services.brevo.sender_name'),
                    ],
                    'to' => [[
                        'email' => $assignee->email,
                        'name' => $assignee->name,
                    ]],
                    'subject' => 'You have been assigned a task: '.$task->title,
                    'htmlContent' => $content,
                ]);
        } catch (ConnectionException $exception) {
            Log::error('Brevo task assignment email request failed to connect.', [
                'task_id' => $task->id,
                'assignee_id' => $assignee->id,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }

        if (! $response->successful()) {
            Log::error('Brevo rejected the task assignment email.', [
                'task_id' => $task->id,
                'assignee_id' => $assignee->id,
                'http_status' => $response->status(),
            ]);

            return false;
        }

        return true;
    }
}

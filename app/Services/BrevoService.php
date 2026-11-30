<?php

namespace App\Services;

use App\Mail\TaskAssignedMail;
use App\Models\TeamTask;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BrevoService
{
    public function sendTaskAssignedEmail(TeamTask $task, User $assignee): bool
    {
        $apiKey = config('services.brevo.api_key');
        $senderEmail = config('services.brevo.sender_email');

        if (!$apiKey || !$senderEmail) {
            Log::error('Brevo task assignment email is missing API credentials or a sender address.', [
                'task_id' => $task->id,
                'assignee_id' => $assignee->id,
            ]);

            return false;
        }

        $mail = new TaskAssignedMail($task, $assignee);

        try {
            Http::timeout(15)
                ->withHeaders(['api-key' => $apiKey])
                ->post('https://api.brevo.com/v3/smtp/email', [
                    'sender' => [
                        'name' => config('services.brevo.sender_name'),
                        'email' => $senderEmail,
                    ],
                    'to' => [[
                        'email' => $assignee->email,
                        'name' => $assignee->name,
                    ]],
                    'subject' => $mail->subject,
                    'htmlContent' => $mail->render(),
                ])
                ->throw();
        } catch (ConnectionException | RequestException $exception) {
            $context = [
                'task_id' => $task->id,
                'assignee_id' => $assignee->id,
                'error' => $exception->getMessage(),
            ];

            if ($exception instanceof RequestException) {
                $context['http_status'] = $exception->response->status();
                $context['brevo_response'] = $exception->response->json();
            }

            Log::error('Brevo task assignment email failed through the API.', $context);

            return false;
        }

        return true;
    }
}

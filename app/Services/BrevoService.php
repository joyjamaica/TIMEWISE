<?php

namespace App\Services;

use App\Mail\AccountDeletionCodeMail;
use App\Mail\TaskAssignedMail;
use App\Models\TeamTask;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BrevoService
{
    public function sendTaskAssignedEmail(TeamTask $task, User $assignee): bool
    {
        $mail = new TaskAssignedMail($task, $assignee);

        return $this->send($mail, $assignee, 'task assignment', [
            'task_id' => $task->id,
            'assignee_id' => $assignee->id,
        ]);
    }

    public function sendAccountDeletionCode(User $user, string $code): bool
    {
        return $this->send(
            new AccountDeletionCodeMail($user, $code),
            $user,
            'account deletion verification',
            ['user_id' => $user->getKey()]
        );
    }

    private function send(Mailable $mail, User $recipient, string $purpose, array $context): bool
    {
        $apiKey = config('services.brevo.api_key');
        $senderEmail = config('services.brevo.sender_email');

        if (! $apiKey || ! $senderEmail) {
            Log::error("Brevo {$purpose} email is missing API credentials or a sender address.", $context);

            return false;
        }

        try {
            Http::timeout(15)
                ->withHeaders(['api-key' => $apiKey])
                ->post('https://api.brevo.com/v3/smtp/email', [
                    'sender' => [
                        'name' => config('services.brevo.sender_name'),
                        'email' => $senderEmail,
                    ],
                    'to' => [[
                        'email' => $recipient->email,
                        'name' => $recipient->name,
                    ]],
                    'subject' => $mail->subject,
                    'htmlContent' => $mail->render(),
                ])
                ->throw();
        } catch (ConnectionException | RequestException $exception) {
            $context['error'] = $exception->getMessage();

            if ($exception instanceof RequestException) {
                $context['http_status'] = $exception->response->status();
                $context['brevo_response'] = $exception->response->json();
            }

            Log::error("Brevo {$purpose} email failed through the API.", $context);

            return false;
        }

        return true;
    }
}

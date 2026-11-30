<?php

namespace App\Mail;

use App\Models\TeamTask;
use App\Models\User;
use Illuminate\Mail\Mailable;

class TaskAssignedMail extends Mailable
{
    public TeamTask $task;

    public User $assignee;

    public function __construct(TeamTask $task, User $assignee)
    {
        $this->task = $task->loadMissing('team');
        $this->assignee = $assignee;

        $this->to($assignee->email)
            ->subject('You have been assigned a task: '.$task->title)
            ->view('emails.tasks.assigned');
    }
}

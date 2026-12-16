<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;

class AccountDeletionCodeMail extends Mailable
{
    public User $user;

    public string $code;

    public function __construct(User $user, string $code)
    {
        $this->user = $user;
        $this->code = $code;

        $this->to($user->email)
            ->subject('Your TIMEWISE account deletion verification code')
            ->view('emails.account-deletion-code');
    }
}

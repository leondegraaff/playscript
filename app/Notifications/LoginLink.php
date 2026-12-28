<?php

namespace App\Notifications;

use App\Http\Controllers\Auth\LoginLinkController;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoginLink extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public string $token) {}

    /**
     * @return list<string>
     */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.login_link.subject', ['app' => config('app.name')]))
            ->line(__('mail.login_link.line'))
            ->action(__('mail.login_link.action'), route('login-link.show', $this->token))
            ->line(__('mail.login_link.expires', ['count' => LoginLinkController::EXPIRES_IN_MINUTES]));
    }
}

<?php

namespace App\Notifications;

use App\Models\ProductionMember;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductionInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public ProductionMember $member) {}

    /**
     * No mail when the invitation was accepted before the queue got to it.
     *
     * @return list<string>
     */
    public function via(): array
    {
        return $this->member->invite_token === null ? [] : ['mail'];
    }

    public function toMail(): MailMessage
    {
        $production = $this->member->production->name;

        return (new MailMessage)
            ->subject(__('mail.invitation.subject', ['production' => $production]))
            ->greeting(__('mail.invitation.greeting', ['name' => $this->member->display_name]))
            ->line(__('mail.invitation.line', ['production' => $production]))
            ->action(__('mail.invitation.action'), (string) $this->member->inviteUrl());
    }
}

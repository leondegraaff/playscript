<?php

namespace App\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use App\Models\ProductionMember;
use App\Models\User;
use App\Notifications\Channels\PushChannel;
use App\Support\NoticeText;
use App\Support\PushKeys;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * A message about a production, the way its reader chose.
 */
abstract class Notice extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public ProductionMember $member)
    {
        $this->afterCommit();
    }

    abstract public function type(): NotificationType;

    /**
     * Null when there is nothing to say any more.
     */
    abstract public function text(): ?NoticeText;

    /**
     * Someone who has not accepted the invitation has no address yet.
     */
    public function send(): void
    {
        $this->member->user?->notify($this);
    }

    /**
     * @return list<string>
     */
    public function via(User $user): array
    {
        return array_keys(array_filter([
            'mail' => $user->wants($this->type(), NotificationChannel::Email),
            PushChannel::class => PushKeys::find() !== null
                && $user->wants($this->type(), NotificationChannel::Push)
                && $user->pushSubscriptions()->exists(),
        ]));
    }

    /**
     * The queue may come to it much later.
     */
    public function shouldSend(): bool
    {
        return $this->text() !== null;
    }

    /**
     * Short, and for a screen that others may see.
     */
    public function pushBody(NoticeText $text): string
    {
        $items = array_map(
            fn (array $item) => implode(' · ', [$item['title'], ...array_slice($item['lines'], 0, 1)]),
            array_slice($text->items, 0, 4),
        );

        return Str::limit(implode("\n", $items), 400);
    }

    public function toMail(): MailMessage
    {
        /** @var NoticeText $text */
        $text = $this->text();

        return (new MailMessage)
            ->subject("{$text->subject} · {$this->member->production->name}")
            ->markdown('mail.notice', ['text' => $text]);
    }
}

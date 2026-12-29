<?php

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Mail;

test('a mail comes from the app and has its logo inside', function () {
    User::factory()->create()->notify(new ResetPassword('token'));

    $mail = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
    $source = $mail->toString();
    preg_match('/Content-ID: <([^>]+)>/', $source, $id);

    expect($mail->getFrom()[0]->getName())->toBe(config('app.name'))
        ->and(substr_count($source, 'Content-ID:'))->toBe(1)
        ->and(quoted_printable_decode($source))->toContain('src="cid:'.$id[1].'"')->not->toContain('Laravel');
});

test('an installation can have a sender of its own', function () {

    config(['mail.from.name' => 'De Zolder']);
    (new AppServiceProvider(app()))->boot();
    expect(config('mail.from.name'))->toBe('De Zolder');

    config(['mail.from.name' => '']);
    (new AppServiceProvider(app()))->boot();
    expect(config('mail.from.name'))->toBe(config('app.name'));
});

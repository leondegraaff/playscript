<?php

namespace App\Providers;

use App\Models\Character;
use App\Models\Cue;
use App\Models\LookItem;
use App\Models\MusicItem;
use App\Models\Prop;
use App\Models\Scene;
use App\Models\SetElement;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at($proxies);
        }

        // One file with settings cannot read another.
        config(['mail.from.name' => config('mail.from.name') ?: config('app.name')]);

        $this->configureDefaults();

        Relation::enforceMorphMap([
            'user' => User::class,
            'scene' => Scene::class,
            'music_item' => MusicItem::class,
            'character' => Character::class,
            'prop' => Prop::class,
            'set_element' => SetElement::class,
            'task' => Task::class,
            'cue' => Cue::class,
            'look_item' => LookItem::class,
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}

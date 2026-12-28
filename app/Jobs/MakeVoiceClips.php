<?php

namespace App\Jobs;

use App\Models\Scene;
use App\Support\TtsGenerator;
use App\Support\UnusableAudio;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Lets the server say what is still missing in a scene. On a queue of its
 * own, because recordings and messages should not wait for it.
 */
class MakeVoiceClips implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public const QUEUE = 'voices';

    /** After this another job goes on, so that others get their turn. */
    private const SECONDS = 30;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public int $timeout = 85;

    public int $uniqueFor = 3600;

    public function __construct(public int $sceneId)
    {
        $this->onQueue(self::QUEUE)->afterCommit();
    }

    public static function forScenes(int ...$ids): void
    {
        if (TtsGenerator::isOn()) {
            array_walk($ids, fn (int $id) => self::dispatch($id));
        }
    }

    public function uniqueId(): string
    {
        return (string) $this->sceneId;
    }

    public function handle(TtsGenerator $generator): void
    {
        $scene = Scene::query()->find($this->sceneId);
        $end = microtime(true) + self::SECONDS;
        $made = 0;

        foreach ($scene === null ? [] : $generator->missing($scene) as $speech) {
            if ($made > 0 && microtime(true) > $end) {
                self::dispatch($this->sceneId);

                return;
            }

            try {
                $generator->make($speech);
                $made++;
            } catch (UnusableAudio $error) {
                // The browser says this one.
                report($error);
            }
        }
    }
}

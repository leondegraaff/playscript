<?php

namespace App\Http\Controllers\Planning;

use App\Enums\EventKind;
use App\Enums\Language;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Production;
use App\Support\CallSheet;
use App\Support\EventText;
use App\Support\LocalClock;
use App\Support\Paper;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * The list by the dressing room, for whoever may see the event.
 */
class CallSheetController extends Controller
{
    public function show(Production $production, Event $event): Response
    {
        return response($this->render($production, $event, isPdf: false));
    }

    public function pdf(Production $production, Event $event): Response
    {
        return Paper::download($this->render($production, $event, isPdf: true), "{$production->name} ".__('print.call.title')." {$event->date}");
    }

    private function render(Production $production, Event $event, bool $isPdf): string
    {
        Gate::authorize('view', $event);
        abort_unless(CallSheet::exists($event), 404);

        $place = [$production, $event];

        return view($event->kind === EventKind::Rehearsal ? 'print.call-rehearsal' : 'print.call-performance', [
            ...(new CallSheet($production, $event))->toArray(),
            'production' => $production,
            'event' => $event,
            'day' => Str::ucfirst(EventText::day($event->date)),
            'version' => Paper::version($production),
            'printed' => EventText::dayOnly(LocalClock::today()),
            'link' => route('productions.planning.events.show', $place),
            'title' => __('print.call.title').' '.Language::inText(__("planning.kind.{$event->kind->value}")),
            'styles' => Paper::styles(),
            'backUrl' => route('productions.planning.events.show', $place),
            'pdfUrl' => $isPdf ? null : route('productions.planning.events.call-sheet.pdf', $place),
        ])->render();
    }
}

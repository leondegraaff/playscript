<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AudioController;
use App\Http\Controllers\Auth\LoginLinkController;
use App\Http\Controllers\CastingController;
use App\Http\Controllers\CastingDraftController;
use App\Http\Controllers\CharacterController;
use App\Http\Controllers\CharacterImageController;
use App\Http\Controllers\CharacterNoteController;
use App\Http\Controllers\CharacterPartController;
use App\Http\Controllers\CharacterRelationController;
use App\Http\Controllers\CleanupController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\CostumeChangeController;
use App\Http\Controllers\CueController;
use App\Http\Controllers\CustomRoleController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DisplayController;
use App\Http\Controllers\DisplayPairingController;
use App\Http\Controllers\DisplayScreenController;
use App\Http\Controllers\GenerationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IdeaController;
use App\Http\Controllers\IdeaReplyController;
use App\Http\Controllers\IdeaStackController;
use App\Http\Controllers\IdeaUseController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InventoryAdoptionController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryItemController;
use App\Http\Controllers\InventoryLoanController;
use App\Http\Controllers\InventoryUseController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\JoinController;
use App\Http\Controllers\JoinLinkController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\LabelFormatController;
use App\Http\Controllers\LabelScanController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LookController;
use App\Http\Controllers\MakeupController;
use App\Http\Controllers\ManifestController;
use App\Http\Controllers\MusicItemController;
use App\Http\Controllers\MusicRecordingController;
use App\Http\Controllers\OwnApplicationController;
use App\Http\Controllers\Planning\AvailabilityController;
use App\Http\Controllers\Planning\AvailabilityRoundController;
use App\Http\Controllers\Planning\CalendarController;
use App\Http\Controllers\Planning\CallSheetController;
use App\Http\Controllers\Planning\CancellationController;
use App\Http\Controllers\Planning\EventController;
use App\Http\Controllers\Planning\MyScheduleController;
use App\Http\Controllers\Planning\SceneTimingController;
use App\Http\Controllers\Planning\SignupController;
use App\Http\Controllers\Planning\TimelineController;
use App\Http\Controllers\PracticeController;
use App\Http\Controllers\PremiereController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\ProductionClosureController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ProductionInventoryController;
use App\Http\Controllers\ProductionLanguageController;
use App\Http\Controllers\ProductionMemberController;
use App\Http\Controllers\PropCheckController;
use App\Http\Controllers\PropController;
use App\Http\Controllers\RecordingController;
use App\Http\Controllers\RevisionController;
use App\Http\Controllers\RunningOrderController;
use App\Http\Controllers\SceneController;
use App\Http\Controllers\ScenePartController;
use App\Http\Controllers\ScenePlanController;
use App\Http\Controllers\SceneTextController;
use App\Http\Controllers\SetController;
use App\Http\Controllers\SharedCleanupController;
use App\Http\Controllers\SpeakerController;
use App\Http\Controllers\StoragePlaceController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskLayoutController;
use App\Http\Controllers\TaskPasteController;
use App\Http\Controllers\TaskTakeoverController;
use App\Http\Controllers\VoiceController;
use App\Http\Controllers\WorkStatusController;
use App\Http\Middleware\RememberProduction;
use App\Models\Production;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login-link', [LoginLinkController::class, 'create'])->name('login-link.create');
    Route::post('login-link', [LoginLinkController::class, 'store'])->middleware('throttle:login-link')->name('login-link.store');
    Route::get('login-link/{token}', [LoginLinkController::class, 'show'])->name('login-link.show');
    Route::post('login-link/{token}', [LoginLinkController::class, 'login'])->middleware('throttle:10,1')->name('login-link.login');
});

Route::middleware('throttle:30,1')->group(function () {
    Route::get('invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::post('invitations/{token}', [InvitationController::class, 'accept'])->name('invitations.accept');
});

Route::get('meedoen/{token}', [JoinController::class, 'show'])->middleware('throttle:120,1')->name('join.show');
Route::post('meedoen/{token}', [JoinController::class, 'store'])->middleware('throttle:join')->name('join.store');

// On the label of an item. Everybody may open it; see the controller for what they get.
Route::prefix('l/{code}')->name('labels.')->where(['code' => '[A-Za-z0-9]{8}'])->middleware('cache.headers:no_store')->group(function () {
    Route::get('/', [LabelScanController::class, 'show'])->middleware('throttle:120,1')->name('show');
    Route::middleware('auth')->group(function () {
        Route::post('take', [LabelScanController::class, 'take'])->name('take');
        Route::put('back', [LabelScanController::class, 'back'])->name('back');
        Route::post('undo', [LabelScanController::class, 'undo'])->name('undo');
    });
});

// The address of a large screen. It has a key of its own instead of a user.
Route::prefix('scherm')->name('display.')->middleware('cache.headers:no_store')->group(function () {
    Route::get('/', [DisplayScreenController::class, 'show'])->name('show');
    Route::patch('/', [DisplayScreenController::class, 'update'])->name('update');
    Route::put('/', [DisplayScreenController::class, 'choose'])->name('choose');
    Route::get('ideas/{idea}/photo', [DisplayScreenController::class, 'photo'])->whereNumber('idea')->name('photo');
});

Route::patch('language', [LanguageController::class, 'update'])->middleware('throttle:30,1')->name('language.update');
Route::get('manifest.webmanifest', ManifestController::class)->name('manifest');
Route::get('calendar/{token}.ics', [CalendarController::class, 'show'])->middleware('throttle:60,1')->name('calendar');

Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->name('home');

    Route::get('scherm/{code}', [DisplayPairingController::class, 'show'])->where('code', '[A-Za-z0-9]{4}')->name('pairing.show');

    Route::get('productions', [ProductionController::class, 'index'])->name('productions.index');

    Route::get('applications/{application}', [OwnApplicationController::class, 'show'])->name('applications.show');
    Route::patch('applications/{application}', [OwnApplicationController::class, 'update'])->name('applications.update');
    Route::delete('applications/{application}', [OwnApplicationController::class, 'destroy'])->name('applications.destroy');

    Route::middleware('can:create,'.Production::class)->group(function () {
        Route::get('productions/create', [ProductionController::class, 'create'])->name('productions.create');
        Route::post('productions', [ProductionController::class, 'store'])->name('productions.store');
    });

    // Above the productions. The one that is open comes from the session.
    Route::prefix('inventories/{inventory}')
        ->name('inventories.')
        ->middleware('can:view,inventory')
        ->scopeBindings()
        ->group(function () {
            Route::get('/', [InventoryController::class, 'show'])->name('show');
            Route::get('spots/{spot}', [InventoryController::class, 'spot'])->name('spots.show');
            Route::put('items/place', [InventoryController::class, 'move'])->name('items.move');
            Route::get('items/create', [InventoryItemController::class, 'create'])->name('items.create');
            Route::post('items', [InventoryItemController::class, 'store'])->name('items.store');
            Route::get('items/{item}/edit', [InventoryItemController::class, 'edit'])->name('items.edit');
            Route::patch('items/{item}', [InventoryItemController::class, 'update'])->name('items.update');
            Route::post('items/{item}/photos', [InventoryItemController::class, 'storePhoto'])->name('photos.store');
            Route::get('photos/{photo}', [InventoryItemController::class, 'photo'])->name('photos.show');
            Route::get('photos/{photo}/small', [InventoryItemController::class, 'smallPhoto'])->name('photos.small');
            Route::put('photos/{photo}/first', [InventoryItemController::class, 'firstPhoto'])->name('photos.first');
            Route::delete('photos/{photo}', [InventoryItemController::class, 'destroyPhoto'])->name('photos.destroy');
            Route::post('items/{item}/loans', [InventoryLoanController::class, 'store'])->name('loans.store');
            Route::patch('loans/{loan}', [InventoryLoanController::class, 'update'])->name('loans.update');
            Route::put('loans/{loan}/returned', [InventoryLoanController::class, 'returned'])->name('loans.returned');
            Route::get('places', [StoragePlaceController::class, 'index'])->name('places.index');
            Route::get('labels', [LabelController::class, 'index'])->name('labels.index');
            Route::get('labels/print', [LabelController::class, 'print'])->name('labels.print');
            Route::get('labels/pdf', [LabelController::class, 'print'])->name('labels.pdf');

            Route::middleware('can:manage,inventory')->group(function () {
                Route::get('edit', [InventoryController::class, 'edit'])->name('edit');
                Route::patch('/', [InventoryController::class, 'update'])->name('update');
                Route::post('managers', [InventoryController::class, 'addManager'])->name('managers.store');
                Route::delete('managers/{user}', [InventoryController::class, 'removeManager'])->whereNumber('user')->name('managers.destroy');
                Route::put('items/{item}/removed', [InventoryItemController::class, 'remove'])->name('items.remove');
                Route::delete('items/{item}', [InventoryItemController::class, 'destroy'])->name('items.destroy');
                Route::post('places', [StoragePlaceController::class, 'store'])->name('places.store');
                Route::patch('places/{place}', [StoragePlaceController::class, 'update'])->name('places.update');
                Route::delete('places/{place}', [StoragePlaceController::class, 'destroy'])->name('places.destroy');
                Route::post('label-formats', [LabelFormatController::class, 'store'])->name('label-formats.store');
                Route::patch('label-formats/{labelFormat}', [LabelFormatController::class, 'update'])->name('label-formats.update');
                Route::delete('label-formats/{labelFormat}', [LabelFormatController::class, 'destroy'])->name('label-formats.destroy');
                Route::put('uses/{use}/returned', [InventoryUseController::class, 'returnedTo'])->name('uses.returned');
            });
        });

    Route::prefix('productions/{production}')
        ->name('productions.')
        ->middleware(['can:view,production', RememberProduction::class])
        ->scopeBindings()
        ->group(function () {
            Route::get('/', [ProductionController::class, 'show'])->name('show');
            Route::middleware('can:close,production')->group(function () {
                Route::post('closure', [ProductionClosureController::class, 'store'])->name('closure.store');
                Route::delete('closure', [ProductionClosureController::class, 'destroy'])->name('closure.destroy');
                Route::patch('language', [ProductionLanguageController::class, 'update'])->name('language.update');
            });

            Route::get('script', [ProductionController::class, 'script'])->name('script');
            Route::get('script/open', [ProductionController::class, 'openScript'])->name('script.open');
            Route::middleware('can:seePlan,production')->group(function () {
                Route::get('script/ideas', [IdeaController::class, 'index'])->name('ideas.index');
                Route::get('script/plan', [ScenePlanController::class, 'index'])->name('plan.index');
                Route::get('ideas/{idea}/photo', [IdeaController::class, 'photo'])->name('ideas.photo');

                Route::get('script/display', [DisplayController::class, 'index'])->name('displays.index');
                Route::post('displays', [DisplayController::class, 'store'])->middleware('throttle:20,1')->name('displays.store');
                Route::post('displays/here', [DisplayController::class, 'storeHere'])->name('displays.here');
                Route::patch('displays/{display}', [DisplayController::class, 'update'])->name('displays.update');
                Route::delete('displays/{display}', [DisplayController::class, 'destroy'])->name('displays.destroy');
            });

            Route::middleware('can:changePlan,production')->group(function () {
                Route::post('plan', [ScenePlanController::class, 'store'])->name('plan.store');
                Route::put('plan/order', [ScenePlanController::class, 'order'])->name('plan.order');
                Route::patch('plan/{planScene}', [ScenePlanController::class, 'update'])->name('plan.update');
                Route::delete('plan/{planScene}', [ScenePlanController::class, 'destroy'])->name('plan.destroy');
                Route::post('plan/{planScene}/start', [ScenePlanController::class, 'start'])->name('plan.start');
                Route::delete('plan/{planScene}/start', [ScenePlanController::class, 'stop'])->name('plan.stop');

                Route::post('plan/{planScene}/idea', [ScenePlanController::class, 'park'])->name('plan.park');

                Route::post('ideas', [IdeaController::class, 'store'])->name('ideas.store');
                Route::patch('ideas/{idea}', [IdeaController::class, 'update'])->name('ideas.update');
                Route::delete('ideas/{idea}', [IdeaController::class, 'destroy'])->name('ideas.destroy');
                Route::put('ideas/{idea}/place', [IdeaController::class, 'move'])->name('ideas.move');
                Route::post('ideas/{idea}/photo', [IdeaController::class, 'storePhoto'])->name('ideas.photo.store');
                Route::delete('ideas/{idea}/photo', [IdeaController::class, 'destroyPhoto'])->name('ideas.photo.destroy');
                Route::post('ideas/{idea}/replies', [IdeaReplyController::class, 'store'])->name('idea-replies.store');
                Route::patch('ideas/{idea}/replies/{reply}', [IdeaReplyController::class, 'update'])->name('idea-replies.update');
                Route::delete('ideas/{idea}/replies/{reply}', [IdeaReplyController::class, 'destroy'])->name('idea-replies.destroy');
                Route::post('ideas/{idea}/uses', [IdeaUseController::class, 'store'])->name('idea-uses.store');
                Route::delete('ideas/{idea}/uses/{use}', [IdeaUseController::class, 'destroy'])->name('idea-uses.destroy');
                Route::delete('ideas/{idea}/uses/{use}/made', [IdeaUseController::class, 'undo'])->name('idea-uses.undo');
                Route::post('idea-stacks', [IdeaStackController::class, 'store'])->name('idea-stacks.store');
                Route::patch('idea-stacks/{ideaStack}', [IdeaStackController::class, 'update'])->name('idea-stacks.update');
                Route::put('idea-stacks/{ideaStack}/place', [IdeaStackController::class, 'move'])->name('idea-stacks.move');
                Route::delete('idea-stacks/{ideaStack}', [IdeaStackController::class, 'destroy'])->name('idea-stacks.destroy');
            });

            Route::get('scenes/{scene}', [SceneTextController::class, 'show'])->name('scenes.show');
            Route::post('scenes/{scene}/sync', [SceneTextController::class, 'sync'])->name('scenes.sync');

            Route::post('scenes/{scene}/comments', [CommentController::class, 'store'])->middleware('can:comment,production')->name('comments.store');
            Route::patch('scenes/{scene}/comments/{comment}', [CommentController::class, 'update'])->middleware('can:comment,production')->name('comments.update');

            Route::prefix('departments')->group(function () {
                // The overview comes in step 9 of phase 4.
                Route::get('/', [DepartmentController::class, 'index'])->name('departments.index');
                Route::get('props', [PropController::class, 'index'])->name('props.index');
                Route::get('props/checks', [PropCheckController::class, 'index'])->name('prop-checks.index');
                Route::put('props/checks', [PropCheckController::class, 'update'])->middleware('can:manageDepartment,production,"props"')->name('prop-checks.update');
                Route::get('set', [SetController::class, 'index'])->name('set.index');
                Route::get('looks', [LookController::class, 'index'])->name('looks.index');
                Route::get('costume-changes', [CostumeChangeController::class, 'index'])->name('costume-changes.index');
                Route::get('makeup', [MakeupController::class, 'index'])->name('makeup.index');
                Route::get('tasks', [TaskController::class, 'index'])->name('tasks.index');
                Route::get('cleanup', [CleanupController::class, 'index'])->middleware('can:makeCleanup,production')->name('cleanup.index');
                Route::get('tech', [CueController::class, 'index'])->name('cues.index');
                Route::get('tech/follow', [CueController::class, 'follow'])->name('cues.follow');
            });

            Route::get('props/{prop}/photo', [PropController::class, 'photo'])->name('props.photo');

            Route::middleware('can:manageDepartment,production,"props"')->group(function () {
                Route::post('props', [PropController::class, 'store'])->name('props.store');
                Route::patch('props/{prop}', [PropController::class, 'update'])->middleware('can:update,prop')->name('props.update');
                Route::delete('props/{prop}', [PropController::class, 'destroy'])->middleware('can:delete,prop')->name('props.destroy');
                Route::put('props/{prop}/mark', [PropController::class, 'relink'])->name('props.relink');
                Route::post('props/{prop}/photo', [PropController::class, 'storePhoto'])->name('props.photo.store');
                Route::delete('props/{prop}/photo', [PropController::class, 'destroyPhoto'])->name('props.photo.destroy');
            });

            Route::get('set-elements/{setElement}/photo', [SetController::class, 'elementPhoto'])->name('set-elements.photo');
            Route::get('scenes/{scene}/set-photo', [SetController::class, 'photo'])->name('set.photo');

            Route::middleware('can:manageDepartment,production,"set"')->group(function () {
                Route::post('set-elements', [SetController::class, 'storeElement'])->name('set-elements.store');
                Route::patch('set-elements/{setElement}', [SetController::class, 'updateElement'])->middleware('can:update,setElement')->name('set-elements.update');
                Route::put('set-elements/{setElement}/move', [SetController::class, 'moveElement'])->name('set-elements.move');
                Route::delete('set-elements/{setElement}', [SetController::class, 'destroyElement'])->middleware('can:delete,setElement')->name('set-elements.destroy');
                Route::post('set-elements/{setElement}/photo', [SetController::class, 'storeElementPhoto'])->name('set-elements.photo.store');
                Route::delete('set-elements/{setElement}/photo', [SetController::class, 'destroyElementPhoto'])->name('set-elements.photo.destroy');
                Route::put('scenes/{scene}/set-state', [SetController::class, 'updateState'])->name('set.state');
                Route::post('scenes/{scene}/set-photo', [SetController::class, 'storePhoto'])->name('set.photo.store');
                Route::delete('scenes/{scene}/set-photo', [SetController::class, 'destroyPhoto'])->name('set.photo.destroy');
            });

            Route::middleware('can:plan,production')->group(function () {
                Route::get('inventory', [ProductionInventoryController::class, 'show'])->name('inventory.show');
                Route::middleware('can:arrangeWork,production')->group(function () {
                    Route::post('inventory', [ProductionInventoryController::class, 'store'])->name('inventory.store');
                    Route::put('inventory', [ProductionInventoryController::class, 'update'])->name('inventory.update');
                });
                Route::delete('inventory', [ProductionInventoryController::class, 'destroy'])->name('inventory.destroy');
            });
            Route::get('inventory/uses/{inventoryUse}/photo', [InventoryUseController::class, 'photo'])->name('inventory.photo');
            Route::middleware('can:useInventory,production')->group(function () {
                Route::get('inventory/search', [InventoryUseController::class, 'search'])->name('inventory.search');
                Route::get('inventory/subjects', [InventoryUseController::class, 'subjects'])->name('inventory.subjects');
                Route::get('inventory/transport', [InventoryUseController::class, 'transport'])->name('inventory.transport');
                Route::get('inventory/adopt', [InventoryAdoptionController::class, 'create'])->name('inventory.adopt');
                Route::post('inventory/adopt', [InventoryAdoptionController::class, 'store'])->name('inventory.adopt.store');
                Route::post('inventory/uses', [InventoryUseController::class, 'store'])->name('inventory.uses.store');
                Route::delete('inventory/uses/{inventoryUse}', [InventoryUseController::class, 'destroy'])->name('inventory.uses.destroy');
                Route::put('inventory/uses/{inventoryUse}/collected', [InventoryUseController::class, 'collected'])->name('inventory.uses.collected');
                Route::put('inventory/uses/{inventoryUse}/returned', [InventoryUseController::class, 'returned'])->name('inventory.uses.returned');
            });

            Route::get('looks', [LookController::class, 'mine'])->name('looks.mine');
            Route::get('looks/{look}', [LookController::class, 'show'])->name('looks.show');
            Route::post('looks/{look}/photos', [LookController::class, 'storePhoto'])->name('looks.photos.store');
            Route::delete('looks/{look}/photos/{photo}', [LookController::class, 'destroyPhoto'])->name('looks.photos.destroy');
            Route::get('looks/{look}/photos/{photo}', [LookController::class, 'photo'])->name('looks.photos.show');
            Route::middleware('can:manageDepartment,production,"wardrobe"')->group(function () {
                Route::put('costume-changes', [CostumeChangeController::class, 'update'])->name('costume-changes.update');
                Route::patch('costume-changes/settings', [CostumeChangeController::class, 'settings'])->name('costume-changes.settings');
                Route::patch('makeup/{event}', [MakeupController::class, 'update'])->name('makeup.update');
                Route::patch('makeup/{event}/slots/{member}', [MakeupController::class, 'updateSlot'])->whereNumber('member')->name('makeup.slots.update');
                Route::post('makeup/{event}/proposal', [MakeupController::class, 'propose'])->name('makeup.propose');
                Route::post('makeup/{event}/release', [MakeupController::class, 'release'])->name('makeup.release');
                Route::patch('looks/{look}', [LookController::class, 'update'])->name('looks.update');
                Route::post('looks/{look}/items', [LookController::class, 'storeItem'])->name('look-items.store');
                Route::patch('look-items/{lookItem}', [LookController::class, 'updateItem'])->name('look-items.update');
                Route::delete('look-items/{lookItem}', [LookController::class, 'destroyItem'])->name('look-items.destroy');
            });
            Route::middleware('can:arrangeWork,production')->group(function () {
                Route::get('departments/tasks/take-over', [TaskTakeoverController::class, 'create'])->name('tasks.take-over.create');
                Route::post('departments/tasks/take-over', [TaskTakeoverController::class, 'store'])->name('tasks.take-over.store');
                Route::get('departments/tasks/paste', [TaskPasteController::class, 'create'])->name('tasks.paste.create');
                Route::post('departments/tasks/paste', [TaskPasteController::class, 'store'])->name('tasks.paste.store');
                Route::put('tasks/groups', [TaskLayoutController::class, 'groups'])->name('tasks.groups');
                Route::put('tasks/periods', [TaskLayoutController::class, 'periods'])->name('tasks.periods');
                Route::put('tasks/premiere', [PremiereController::class, 'update'])->name('tasks.premiere');
                Route::put('tasks/period', [TaskLayoutController::class, 'assign'])->name('tasks.assign');
            });
            Route::middleware(['can:makeCleanup,production', 'can:arrangeWork,production'])->group(function () {
                Route::post('cleanup', [CleanupController::class, 'store'])->name('cleanup.store');
                Route::post('cleanup/share', [CleanupController::class, 'share'])->name('cleanup.share');
                Route::put('cleanup/order', [CleanupController::class, 'order'])->name('cleanup.order');
                Route::post('cleanup/take-over', [CleanupController::class, 'takeOver'])->name('cleanup.take-over');
                Route::patch('cleanup/{cleanupJob}', [CleanupController::class, 'update'])->name('cleanup.update');
                Route::delete('cleanup/{cleanupJob}', [CleanupController::class, 'destroy'])->name('cleanup.destroy');
                Route::put('cleanup/{cleanupJob}/members/{member}', [CleanupController::class, 'assign'])->whereNumber('member')->name('cleanup.assign');
            });
            Route::get('cleanup/{event}', [SharedCleanupController::class, 'show'])->name('cleanup.show');
            Route::put('cleanup/{cleanupJob}/done', [SharedCleanupController::class, 'done'])->name('cleanup.done');
            Route::put('cleanup/{cleanupJob}/help', [SharedCleanupController::class, 'help'])->name('cleanup.help');
            Route::get('tasks', [TaskController::class, 'mine'])->name('tasks.mine');
            Route::post('tasks', [TaskController::class, 'store'])->name('tasks.store');
            Route::patch('tasks/{task}', [TaskController::class, 'update'])->middleware('can:update,task')->name('tasks.update');
            Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->middleware('can:delete,task')->name('tasks.destroy');
            Route::post('scenes/{scene}/comments/{comment}/task', [TaskController::class, 'fromComment'])->name('comments.task');
            Route::put('work/{type}/{id}', [WorkStatusController::class, 'update'])->whereNumber('id')->name('work.update');

            Route::middleware('can:manageDepartment,production,"tech"')->group(function () {
                Route::post('cues', [CueController::class, 'store'])->name('cues.store');
                Route::put('cues/numbers', [CueController::class, 'renumber'])->name('cues.renumber');
                Route::patch('cues/{cue}', [CueController::class, 'update'])->middleware('can:update,cue')->name('cues.update');
                Route::delete('cues/{cue}', [CueController::class, 'destroy'])->middleware('can:delete,cue')->name('cues.destroy');
            });
            Route::put('scenes/{scene}/tech-state', [SetController::class, 'updateTech'])
                ->middleware('can:manageDepartment,production,"tech"')
                ->name('set.tech');

            Route::get('revisions', [RevisionController::class, 'index'])->name('revisions.index');
            Route::post('revisions', [RevisionController::class, 'store'])->middleware('can:createRevision,production')->name('revisions.store');
            Route::get('revisions/compare', [RevisionController::class, 'compare'])->name('revisions.compare');

            Route::middleware('can:practice,production')->group(function () {
                Route::get('practice', [PracticeController::class, 'index'])->name('practice.index');
                Route::get('practice/offline', [PracticeController::class, 'offline'])->name('practice.offline');
                Route::get('practice/scenes/{scene}/offline', [PracticeController::class, 'bundle'])->name('practice.bundle');
                Route::put('practice/settings', [PracticeController::class, 'settings'])->name('practice.settings');
                Route::get('practice/scenes/{scene}', [PracticeController::class, 'show'])->name('practice.scene');
                Route::post('practice/scenes/{scene}', [PracticeController::class, 'finish'])->middleware('throttle:60,1')->name('practice.finish');
                Route::get('practice/clips/{clip}', [PracticeController::class, 'clip'])->withoutScopedBindings()->name('practice.clip');
            });

            Route::middleware('can:record,production')->group(function () {
                Route::get('recording', [RecordingController::class, 'index'])->name('recording.index');
                Route::put('recording/consent', [RecordingController::class, 'consent'])->name('recording.consent');
                Route::get('recording/scenes/{scene}', [RecordingController::class, 'show'])->name('recording.scene');
                Route::post('recording/scenes/{scene}/lines/{block}', [RecordingController::class, 'store'])->middleware('throttle:120,1')->name('recording.store');
                Route::delete('recordings', [RecordingController::class, 'destroyAll'])->name('recording.destroy-all');
            });
            Route::get('recordings/{recording}/audio', [RecordingController::class, 'audio'])->name('recording.audio');
            Route::delete('recordings/{recording}', [RecordingController::class, 'destroy'])->name('recording.destroy');

            Route::middleware('can:reviewRecordings,production')->group(function () {
                Route::get('audio', [AudioController::class, 'index'])->name('audio.index');
                Route::get('audio/practice', [AudioController::class, 'practice'])->name('audio.practice');
                Route::post('audio/reminder', [AudioController::class, 'remind'])->middleware('throttle:6,1')->name('audio.remind');
                Route::put('recordings/{recording}/review', [AudioController::class, 'review'])->name('audio.review');
            });

            Route::middleware('can:manageMusic,production')->group(function () {
                Route::get('audio/music', [MusicRecordingController::class, 'index'])->name('audio.music');
                Route::post('music/{musicItem}/recording', [MusicRecordingController::class, 'store'])->middleware('throttle:60,1')->name('music.recording.store');
                Route::put('music/{musicItem}/recording', [MusicRecordingController::class, 'update'])->name('music.recording.update');
                Route::delete('music/{musicItem}/recording', [MusicRecordingController::class, 'destroy'])->name('music.recording.destroy');
            });
            Route::get('music/{musicItem}/recording', [MusicRecordingController::class, 'show'])
                ->middleware('can:hearMusic,production')
                ->name('music.recording.show');

            Route::get('print', [PrintController::class, 'index'])->name('print.index');
            Route::get('print/{document}', [PrintController::class, 'show'])->name('print.show');
            Route::get('print/{document}/pdf', [PrintController::class, 'pdf'])->middleware('throttle:20,1')->name('print.pdf');

            Route::prefix('planning')->name('planning.')->group(function () {
                Route::get('/', [EventController::class, 'index'])->name('schedule');

                Route::post('calendar', [CalendarController::class, 'store'])->name('calendar.store');
                Route::delete('calendar', [CalendarController::class, 'destroy'])->name('calendar.destroy');
                Route::get('mine', [MyScheduleController::class, 'index'])->name('mine');
                Route::get('my-availability', [AvailabilityController::class, 'mine'])->name('my-availability');
                Route::put('dates/{candidateDate}/answer', [AvailabilityController::class, 'answer'])->withoutScopedBindings()->name('answer');
                Route::post('rounds/{availabilityRound}/confirm', [AvailabilityController::class, 'confirm'])->name('confirm');
                Route::post('absences', [AvailabilityController::class, 'storeAbsence'])->name('absences.store');
                Route::delete('absences/{absence}', [AvailabilityController::class, 'destroyAbsence'])->name('absences.destroy');

                Route::middleware('can:plan,production')->group(function () {
                    Route::post('periods', [TimelineController::class, 'storePeriod'])->name('periods.store');
                    Route::put('periods/{timelinePeriod}', [TimelineController::class, 'updatePeriod'])->name('periods.update');
                    Route::put('periods/{timelinePeriod}/move', [TimelineController::class, 'movePeriod'])->name('periods.move');
                    Route::delete('periods/{timelinePeriod}', [TimelineController::class, 'destroyPeriod'])->name('periods.destroy');
                    Route::post('milestones', [TimelineController::class, 'storeMilestone'])->name('milestones.store');
                    Route::put('milestones/{milestone}', [TimelineController::class, 'updateMilestone'])->name('milestones.update');
                    Route::delete('milestones/{milestone}', [TimelineController::class, 'destroyMilestone'])->name('milestones.destroy');

                    Route::post('rounds', [AvailabilityRoundController::class, 'store'])->name('rounds.store');
                    Route::put('rounds/{availabilityRound}', [AvailabilityRoundController::class, 'update'])->name('rounds.update');
                    Route::put('rounds/{availabilityRound}/closed', [AvailabilityRoundController::class, 'close'])->name('rounds.close');
                    Route::delete('rounds/{availabilityRound}', [AvailabilityRoundController::class, 'destroy'])->name('rounds.destroy');
                    Route::post('rounds/{availabilityRound}/dates', [AvailabilityRoundController::class, 'storeDates'])->name('rounds.dates.store');
                    Route::delete('rounds/{availabilityRound}/dates/{date}', [AvailabilityRoundController::class, 'destroyDate'])->name('rounds.dates.destroy');
                });

                Route::put('events/{event}/response', [MyScheduleController::class, 'respond'])->name('events.respond');
                Route::put('events/{event}/signup', [SignupController::class, 'store'])->name('events.signup');
                Route::delete('events/{event}/signup', [SignupController::class, 'destroy'])->name('events.withdraw');
                Route::put('events/{event}/slots/{slot}', [SignupController::class, 'takeSlot'])->name('events.slots.take');
                Route::delete('events/{event}/slots/{slot}', [SignupController::class, 'releaseSlot'])->name('events.slots.release');
                Route::get('events/{event}/call-sheet', [CallSheetController::class, 'show'])->name('events.call-sheet');
                Route::get('events/{event}/call-sheet/pdf', [CallSheetController::class, 'pdf'])->middleware('throttle:20,1')->name('events.call-sheet.pdf');
                Route::get('events/{event}/clock', [SceneTimingController::class, 'index'])->name('timings.index');
                Route::put('events/{event}/clock', [SceneTimingController::class, 'update'])->name('timings.update');
                Route::get('events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
                Route::put('events/{event}', [EventController::class, 'update'])->name('events.update');
                Route::delete('events/{event}', [EventController::class, 'destroy'])->name('events.destroy');

                Route::middleware('can:overseePlanning,production')->group(function () {
                    Route::get('events/create', [EventController::class, 'create'])->name('events.create');
                    Route::post('events', [EventController::class, 'store'])->name('events.store');
                    Route::post('events/publish', [EventController::class, 'publish'])->name('events.publish');
                    Route::get('timeline', [TimelineController::class, 'index'])->name('timeline');
                    Route::get('availability', [AvailabilityController::class, 'index'])->name('availability');
                    Route::get('cancellations', [CancellationController::class, 'index'])->name('cancellations');
                    Route::put('cancellations/{eventAttendee}', [CancellationController::class, 'update'])->withoutScopedBindings()->name('cancellations.update');
                });

                Route::get('events/{event}', [MyScheduleController::class, 'show'])->name('events.show');
            });

            Route::get('characters', [CharacterController::class, 'index'])->name('characters.index');
            Route::get('characters/cast', [CharacterController::class, 'cast'])->name('characters.cast');
            Route::get('characters/relations', [CharacterRelationController::class, 'index'])->name('relations.index');
            Route::get('characters/{character}', [CharacterController::class, 'show'])->whereNumber('character')->name('characters.show');
            Route::get('characters/{character}/images/{image}', [CharacterImageController::class, 'show'])->name('character-images.show');
            Route::put('characters/{character}/note', [CharacterNoteController::class, 'update'])->name('character-notes.update');
            Route::delete('characters/{character}/note', [CharacterNoteController::class, 'destroy'])->name('character-notes.destroy');

            Route::middleware('can:changeDossiers,production')->group(function () {
                Route::put('characters/{character}/parts', [CharacterPartController::class, 'update'])->name('character-parts.update');
                Route::put('characters/{character}/parts/shared', [CharacterPartController::class, 'share'])->name('character-parts.share');
                Route::delete('characters/{character}/parts/{part}', [CharacterPartController::class, 'destroy'])->name('character-parts.destroy');
                Route::post('characters/{character}/images', [CharacterImageController::class, 'store'])->name('character-images.store');
                Route::patch('characters/{character}/images/{image}', [CharacterImageController::class, 'update'])->name('character-images.update');
                Route::delete('characters/{character}/images/{image}', [CharacterImageController::class, 'destroy'])->name('character-images.destroy');
                Route::post('characters/relations', [CharacterRelationController::class, 'store'])->name('relations.store');
                Route::patch('characters/relations/{characterRelation}', [CharacterRelationController::class, 'update'])->name('relations.update');
                Route::delete('characters/relations/{characterRelation}', [CharacterRelationController::class, 'destroy'])->name('relations.destroy');
            });

            Route::middleware('can:chooseVoices,production')->group(function () {
                Route::put('characters/{character}/voice', [VoiceController::class, 'update'])->name('voices.update');
                Route::get('voices/{voice}/sample', [VoiceController::class, 'sample'])->middleware('throttle:60,1')->name('voices.sample');
            });

            Route::middleware('can:editScript,production')->group(function () {
                Route::post('characters', [CharacterController::class, 'store'])->name('characters.store');
                Route::patch('characters/{character}', [CharacterController::class, 'update'])->name('characters.update');
                Route::delete('characters/{character}', [CharacterController::class, 'destroy'])->name('characters.destroy');

                Route::post('generations', [GenerationController::class, 'store'])->name('generations.store');
                Route::patch('generations/{generation}', [GenerationController::class, 'update'])->name('generations.update');
                Route::delete('generations/{generation}', [GenerationController::class, 'destroy'])->name('generations.destroy');

                Route::post('scenes', [SceneController::class, 'store'])->name('scenes.store');
                Route::patch('scenes/{scene}', [SceneController::class, 'update'])->name('scenes.update');
                Route::delete('scenes/{scene}', [SceneController::class, 'destroy'])->name('scenes.destroy');
                Route::post('scenes/{scene}/import', ImportController::class)->name('scenes.import');

                Route::post('scenes/{scene}/parts', [ScenePartController::class, 'store'])->name('parts.store');
                Route::patch('scenes/{scene}/parts/{part}', [ScenePartController::class, 'update'])->name('parts.update');
                Route::delete('scenes/{scene}/parts/{part}', [ScenePartController::class, 'destroy'])->name('parts.destroy');

                Route::post('music', [MusicItemController::class, 'store'])->name('music.store');
                Route::patch('music/{musicItem}', [MusicItemController::class, 'update'])->name('music.update');
                Route::delete('music/{musicItem}', [MusicItemController::class, 'destroy'])->name('music.destroy');

                Route::get('speakers', [SpeakerController::class, 'index'])->name('speakers.index');
                Route::post('speakers', [SpeakerController::class, 'store'])->name('speakers.store');
                Route::put('speakers', [SpeakerController::class, 'update'])->name('speakers.update');
                Route::put('running-order', [RunningOrderController::class, 'update'])->name('running-order.update');
            });

            Route::middleware('can:manageMembers,production')->group(function () {
                Route::put('castings', [CastingController::class, 'update'])->name('castings.update');
                Route::get('characters/casting', [CastingDraftController::class, 'index'])->name('casting.index');
                Route::put('characters/casting/draft', [CastingDraftController::class, 'update'])->name('casting.update');
                Route::delete('characters/casting/draft', [CastingDraftController::class, 'destroy'])->name('casting.destroy');
                Route::post('characters/casting/confirm', [CastingDraftController::class, 'confirm'])->name('casting.confirm');

                Route::get('members', [ProductionMemberController::class, 'index'])->name('members.index');
                Route::post('members', [ProductionMemberController::class, 'store'])->name('members.store');
                Route::patch('members/{member}', [ProductionMemberController::class, 'update'])->name('members.update');
                Route::delete('members/{member}', [ProductionMemberController::class, 'destroy'])->name('members.destroy');
                Route::post('members/{member}/invite', [ProductionMemberController::class, 'renewInvite'])->name('members.renew-invite');

                Route::get('members/applications', [ApplicationController::class, 'index'])->name('applications.index');
                Route::post('members/applications/admit', [ApplicationController::class, 'admit'])->name('applications.admit');
                Route::post('members/applications/{application}/decline', [ApplicationController::class, 'decline'])->name('applications.decline');
                Route::put('join-link', [JoinLinkController::class, 'update'])->name('join-link.update');
                Route::post('join-link/renew', [JoinLinkController::class, 'renew'])->name('join-link.renew');
                Route::delete('join-link', [JoinLinkController::class, 'destroy'])->name('join-link.destroy');
                Route::post('custom-roles', [CustomRoleController::class, 'store'])->name('custom-roles.store');
                Route::patch('custom-roles/{customRole}', [CustomRoleController::class, 'update'])->name('custom-roles.update');
                Route::delete('custom-roles/{customRole}', [CustomRoleController::class, 'destroy'])->name('custom-roles.destroy');
            });
        });
});

require __DIR__.'/settings.php';

// Inside the web middleware, so that the page is in the language of the reader.
Route::any('{address}', fn () => abort(404))->where('address', '.*')->fallback();

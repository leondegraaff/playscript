<?php

namespace App\Http\Controllers;

use App\Actions\ImportScenes;
use App\Http\Requests\Script\ImportRequest;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use Illuminate\Http\JsonResponse;

class ImportController extends Controller
{
    public function __invoke(ImportRequest $request, Production $production, Scene $scene, ImportScenes $import): JsonResponse
    {
        /** @var ProductionMember $member */
        $member = $production->memberFor($request->user());
        $import->handle($production, $scene, $member, $request->validated('client'), $request->validated('scenes'));

        return response()->json(['ok' => true]);
    }
}

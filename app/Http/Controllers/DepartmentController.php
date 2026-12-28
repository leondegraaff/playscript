<?php

namespace App\Http\Controllers;

use App\Models\Production;
use App\Support\DepartmentOverview;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DepartmentController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        $overview = new DepartmentOverview($production, $production->memberFor($request->user()) ?? abort(404));

        return Inertia::render('productions/departments/index', [
            'cards' => $overview->cards(),
            'attention' => $overview->attention(),
        ]);
    }
}

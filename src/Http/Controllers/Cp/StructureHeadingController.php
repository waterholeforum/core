<?php

namespace Waterhole\Http\Controllers\Cp;

use Illuminate\Http\Request;
use Waterhole\Http\Controllers\Controller;
use Waterhole\Models\StructureHeading;

use function Waterhole\return_url;

/**
 * Controller for CP structure heading management (create and update).
 *
 * Deletion is handled by the DeleteStructure action.
 */
class StructureHeadingController extends Controller
{
    public function create()
    {
        return view('waterhole::cp.structure.heading');
    }

    public function store(Request $request)
    {
        StructureHeading::create($request->validate(StructureHeading::rules()));

        return redirect(return_url(route('waterhole.cp.structure')));
    }

    public function edit(StructureHeading $heading)
    {
        return view('waterhole::cp.structure.heading', compact('heading'));
    }

    public function update(StructureHeading $heading, Request $request)
    {
        $heading->update($request->validate(StructureHeading::rules($heading)));

        return redirect(return_url(route('waterhole.cp.structure')));
    }
}

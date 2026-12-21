<?php

declare(strict_types=1);

namespace Waterhole\Http\Controllers\Cp;

use Illuminate\Http\Request;
use Waterhole\Forms\StructureLinkForm;
use Waterhole\Http\Controllers\Controller;
use Waterhole\Http\Controllers\Cp\Concerns\CreatesStructureChildren;
use Waterhole\Models\StructureLink;

use function Waterhole\return_url;

/**
 * Controller for CP structure link management (create and update).
 *
 * Deletion is handled by the DeleteStructure action.
 */
class StructureLinkController extends Controller
{
    use CreatesStructureChildren;

    public function create()
    {
        $form = $this->form(new StructureLink());

        return view('waterhole::cp.structure.link', compact('form'));
    }

    public function store(Request $request)
    {
        $parent = $this->structureParent($request);
        $this->form($link = new StructureLink())->submit($request);
        $this->appendToStructureParent($link->structure, $parent);

        return redirect(return_url(route('waterhole.cp.structure')));
    }

    public function edit(StructureLink $link)
    {
        $form = $this->form($link);

        return view('waterhole::cp.structure.link', compact('form', 'link'));
    }

    public function update(StructureLink $link, Request $request)
    {
        $this->form($link)->submit($request);

        return redirect(return_url(route('waterhole.cp.structure')));
    }

    private function form(StructureLink $link)
    {
        return new StructureLinkForm($link);
    }
}

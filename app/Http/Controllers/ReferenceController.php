<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReferenceController extends Controller
{
    public function index(): View
    {
        return view('references.index', ['destinations' => Destination::orderBy('city')->get(), 'tags' => Tag::orderBy('name')->get()]);
    }

    public function storeDestination(Request $request): RedirectResponse
    {
        $data = $request->validate(['city' => ['required', 'string', 'max:100', Rule::unique('destinations')->where(fn ($q) => $q->where('country', $request->input('country')))], 'country' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string', 'max:2000']]);
        Destination::create($data);

        return back()->with('success', 'Destination added.');
    }

    public function updateDestination(Request $request, Destination $destination): RedirectResponse
    {
        $data = $request->validate(['city' => ['required', 'string', 'max:100', Rule::unique('destinations')->where(fn ($q) => $q->where('country', $request->input('country')))->ignore($destination)], 'country' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string', 'max:2000']]);
        $destination->update($data);

        return back()->with('success', 'Destination updated.');
    }

    public function destroyDestination(Destination $destination): RedirectResponse
    {
        if ($destination->trips()->exists()) {
            return back()->withErrors(['destination' => 'This destination is used by a trip and cannot be deleted.']);
        }$destination->delete();

        return back()->with('success', 'Destination deleted.');
    }

    public function storeTag(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:50', 'unique:tags,name']]);
        Tag::create($data);

        return back()->with('success', 'Tag added.');
    }

    public function updateTag(Request $request, Tag $tag): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:50', Rule::unique('tags')->ignore($tag)]]);
        $tag->update($data);

        return back()->with('success', 'Tag updated.');
    }

    public function destroyTag(Tag $tag): RedirectResponse
    {
        if ($tag->trips()->exists()) {
            return back()->withErrors(['tag' => 'This tag is used by a trip and cannot be deleted.']);
        }$tag->delete();

        return back()->with('success', 'Tag deleted.');
    }
}

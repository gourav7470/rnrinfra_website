<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function index()
    {
        $pages = Page::orderBy('title')->get();
        return view('admin.pages.index', compact('pages'));
    }

    public function edit(Page $page)
    {
        return view('admin.pages.form', compact('page'));
    }

    public function update(Request $request, Page $page)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'hero_pill' => ['nullable', 'string', 'max:120'],
            'hero_subtitle' => ['nullable', 'string', 'max:600'],
            'content' => ['required', 'string'],
        ]);

        $page->update([
            'title' => $data['title'],
            'hero_pill' => $data['hero_pill'],
            'hero_subtitle' => $data['hero_subtitle'],
            'content' => $data['content'],
            'is_published' => $request->boolean('is_published', true),
        ]);

        return redirect()->route('admin.pages.edit', $page)->with('success', "Page \"{$page->title}\" updated!");
    }
}

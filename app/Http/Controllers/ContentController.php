<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Post;
use App\Models\Property;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function pageShow(string $slug)
    {
        $page = Page::where('slug', $slug)->where('is_published', true)->firstOrFail();
        $featuredProperties = Property::with('city')
            ->withCount(['images', 'videos'])
            ->where('is_active', true)
            ->orderByDesc('is_featured')
            ->limit(3)
            ->get();

        return view('pages.show', compact('page', 'featuredProperties'));
    }

    public function blogIndex(Request $request)
    {
        $category = $request->input('category');
        $query = Post::where('is_published', true)->orderByDesc('published_at');

        if ($category) {
            $query->where('category', $category);
        }

        $posts = $query->paginate(9)->withQueryString();
        $categories = Post::where('is_published', true)->distinct()->pluck('category');

        return view('blog.index', compact('posts', 'categories', 'category'));
    }

    public function blogShow(string $slug)
    {
        $post = Post::where('slug', $slug)->where('is_published', true)->firstOrFail();
        $recentPosts = Post::where('is_published', true)
            ->where('id', '!=', $post->id)
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();

        return view('blog.show', compact('post', 'recentPosts'));
    }

    public function contact(Request $request)
    {
        $prefillSubject = $request->input('subject', '');
        return view('pages.contact', compact('prefillSubject'));
    }
}

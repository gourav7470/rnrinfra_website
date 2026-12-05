<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Support\ImageOptimizer;
use App\Support\PortalCache;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PostController extends Controller
{
    public function index()
    {
        $posts = Post::orderByDesc('published_at')->latest()->paginate(15);
        return view('admin.posts.index', compact('posts'));
    }

    public function create()
    {
        return view('admin.posts.form', [
            'post' => new Post(['is_published' => true, 'published_at' => now(), 'category' => 'Real Estate Insights']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'excerpt' => ['nullable', 'string'],
            'content' => ['required', 'string'],
            'published_at' => ['nullable', 'date'],
            'featured_image_file' => ['nullable', 'image', 'max:10240'],
        ]);

        $slug = Str::slug($data['title']) ?: 'article';
        $base = $slug;
        $i = 2;
        while (Post::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        $imgPath = 'uploads/blog/blog-01.jpg';
        if ($request->hasFile('featured_image_file') && $request->file('featured_image_file')->isValid()) {
            $dest = public_path('uploads/blog');
            if (!is_dir($dest)) {
                mkdir($dest, 0755, true);
            }
            $file = $request->file('featured_image_file');
            $name = time().'_'.Str::random(4).'_'.Str::slug($data['title']).'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $file->move($dest, $name);
            ImageOptimizer::optimizeUploadedImage($dest . DIRECTORY_SEPARATOR . $name, 960, 78);
            $imgPath = "uploads/blog/{$name}";
        }

        $post = Post::create([
            'title' => $data['title'],
            'slug' => $slug,
            'category' => $data['category'],
            'excerpt' => $data['excerpt'] ?: Str::limit(strip_tags($data['content']), 160),
            'content' => $data['content'],
            'featured_image' => $imgPath,
            'published_at' => $data['published_at'] ?: now(),
            'is_published' => $request->boolean('is_published', true),
        ]);

        PortalCache::flushPublic();

        return redirect()->route('admin.posts.edit', $post)->with('success', "Article \"{$post->title}\" published successfully!");
    }

    public function edit(Post $post)
    {
        return view('admin.posts.form', compact('post'));
    }

    public function update(Request $request, Post $post)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'excerpt' => ['nullable', 'string'],
            'content' => ['required', 'string'],
            'published_at' => ['nullable', 'date'],
            'featured_image_file' => ['nullable', 'image', 'max:10240'],
        ]);

        if ($request->hasFile('featured_image_file') && $request->file('featured_image_file')->isValid()) {
            $dest = public_path('uploads/blog');
            if (!is_dir($dest)) {
                mkdir($dest, 0755, true);
            }
            $file = $request->file('featured_image_file');
            $name = time().'_'.Str::random(4).'_'.Str::slug($data['title']).'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $file->move($dest, $name);
            ImageOptimizer::optimizeUploadedImage($dest . DIRECTORY_SEPARATOR . $name, 960, 78);
            $post->featured_image = "uploads/blog/{$name}";
        }

        $post->update([
            'title' => $data['title'],
            'category' => $data['category'],
            'excerpt' => $data['excerpt'] ?: $post->excerpt,
            'content' => $data['content'],
            'published_at' => $data['published_at'] ?: $post->published_at,
            'is_published' => $request->boolean('is_published'),
        ]);

        PortalCache::flushPublic();

        return redirect()->route('admin.posts.edit', $post)->with('success', "Article \"{$post->title}\" updated successfully!");
    }

    public function destroy(Post $post)
    {
        $post->delete();
        PortalCache::flushPublic();
        return back()->with('success', 'Article deleted.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;

class BlogController extends Controller
{
    /**
     * Blog index — published posts only, newest first.
     */
    public function index()
    {
        $posts = BlogPost::published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(10);

        return view('blog.index', compact('posts'));
    }

    /**
     * One published post, by slug. Drafts and unknown slugs are a 404.
     */
    public function show(string $slug)
    {
        $post = BlogPost::published()->where('slug', $slug)->firstOrFail();

        $more = BlogPost::published()
            ->where('id', '!=', $post->id)
            ->orderByDesc('published_at')
            ->take(3)
            ->get();

        return view('blog.show', [
            'post' => $post,
            'more' => $more,
        ]);
    }
}

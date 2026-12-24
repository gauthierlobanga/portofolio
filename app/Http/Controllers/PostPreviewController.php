<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Response;

class PostPreviewController extends Controller
{
    public function __invoke(Post $post): Response
    {
        $post->load(['categories', 'media', 'user', 'tags']);

        return response()
            ->view('posts.preview', compact('post'))
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }
}

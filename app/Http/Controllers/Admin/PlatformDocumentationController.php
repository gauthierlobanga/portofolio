<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

class PlatformDocumentationController extends Controller
{
    public function __invoke(): Response
    {
        return response(File::get(resource_path('docs/platform-documentation.html')), headers: [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}

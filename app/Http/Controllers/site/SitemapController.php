<?php

namespace App\Http\Controllers\site;

use App\Actions\Seo\BuildPublicSitemap;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(BuildPublicSitemap $buildPublicSitemap): Response
    {
        return $buildPublicSitemap->handle()->toResponse(request());
    }
}

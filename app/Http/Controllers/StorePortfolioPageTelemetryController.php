<?php

namespace App\Http\Controllers;

use App\Actions\Analytics\TrackPortfolioEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StorePortfolioPageTelemetryController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, TrackPortfolioEvent $trackPortfolioEvent): Response
    {
        $data = $request->validate([
            'route_name' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9._-]+$/i'],
            'load_ms' => ['nullable', 'integer', 'between:0,120000'],
            'fcp_ms' => ['nullable', 'integer', 'between:0,120000'],
            'lcp_ms' => ['nullable', 'integer', 'between:0,120000'],
            'interaction_ms' => ['nullable', 'integer', 'between:0,120000'],
            'cls_milli' => ['nullable', 'integer', 'between:0,120000'],
            'seo_scope' => ['nullable', 'in:public,private'],
            'seo_score' => ['required', 'integer', 'between:0,6'],
            'seo_title' => ['required', 'boolean'],
            'seo_description' => ['required', 'boolean'],
            'seo_canonical' => ['required', 'boolean'],
            'seo_h1' => ['required', 'boolean'],
            'seo_open_graph' => ['required', 'boolean'],
            'seo_indexable' => ['required', 'boolean'],
        ]);

        foreach (['seo_title', 'seo_description', 'seo_canonical', 'seo_h1', 'seo_open_graph', 'seo_indexable'] as $signal) {
            $data[$signal] = (int) $data[$signal];
        }

        $trackPortfolioEvent('page_performance', metadata: $data);

        return response()->noContent();
    }
}

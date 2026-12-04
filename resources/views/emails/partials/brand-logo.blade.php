@php
    $logoSettings = app(\App\Settings\SettingApp::class);
    $logoSource = \App\Settings\SettingApp::normalizeLogoPath($logoSettings->navbarLogoLightUrl());
    $logoUrl = null;

    if (filled($logoSource)) {
        if (\Illuminate\Support\Str::startsWith($logoSource, ['http://', 'https://'])) {
            $logoUrl = $logoSource;
        } else {
            $logoDisk = \Illuminate\Support\Facades\Storage::disk('public');

            if ($logoDisk->exists($logoSource)) {
                $logoUrl = $logoDisk->url($logoSource);
            }
        }
    }
@endphp

@if ($logoUrl)
    <img src="{{ $logoUrl }}" alt="{{ $brandName }}" width="170" style="display:block;width:auto;max-width:170px;max-height:58px;margin:0 auto;object-fit:contain;">
@else
    <span style="display:inline-block;color:#10251d;font-size:22px;font-weight:750;letter-spacing:-.03em;line-height:1.25;">{{ $brandName }}<span style="color:#07855d;">.</span></span>
@endif

<?php

namespace App\Listeners;

use App\Settings\SettingApp;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Part\DataPart;

class EmbedApplicationLogoInEmail
{
    public function handle(MessageSending $event): void
    {
        $logoSource = SettingApp::normalizeLogoPath(app(SettingApp::class)->navbarLogoLightUrl());

        if (blank($logoSource) || Str::startsWith($logoSource, ['http://', 'https://'])) {
            return;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($logoSource)) {
            return;
        }

        $mimeType = $disk->mimeType($logoSource);

        if (! is_string($mimeType) || ! Str::startsWith($mimeType, 'image/')) {
            return;
        }

        $html = $event->message->getHtmlBody();
        $logoUrl = $disk->url($logoSource);
        $contentId = 'gaudev-brand-logo@gaudev';

        if (! is_string($html)
            || ! str_contains($html, $logoUrl)
            || str_contains($html, 'cid:'.$contentId)) {
            return;
        }

        $escapedLogoUrl = htmlspecialchars($logoUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $event->message->html(str_replace(
            [$escapedLogoUrl, $logoUrl],
            'cid:'.$contentId,
            $html,
        ));
        $event->message->addPart(
            (new DataPart($disk->get($logoSource), basename($logoSource), $mimeType))
                ->asInline()
                ->setContentId($contentId),
        );
    }
}

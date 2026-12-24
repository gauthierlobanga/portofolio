<?php

use App\Settings\SettingApp;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mime\Email;

it('embeds the configured application logo in outgoing html email', function () {
    $logoPath = 'branding/gaudev.png';
    $logoDisk = Storage::fake('public');
    $logoDisk->put($logoPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p7sAAAAASUVORK5CYII=', true));

    $settings = new SettingApp;
    $settings->navbar_logo_light_url = $logoPath;
    app()->instance(SettingApp::class, $settings);

    $logoUrl = $logoDisk->url($logoPath);
    $message = (new Email)
        ->from('noreply@gaudev.test')
        ->to('learner@example.test')
        ->html('<html><body><img src="'.htmlspecialchars($logoUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'" alt="Gaudev"></body></html>');

    Event::dispatch(new MessageSending($message));

    expect($message->getHtmlBody())
        ->toContain('cid:gaudev-brand-logo@gaudev')
        ->not->toContain($logoUrl);

    expect($message->toString())
        ->toContain('Content-ID: <gaudev-brand-logo@gaudev>')
        ->toContain('Content-Disposition: inline');
});

it('keeps a configured external logo url unchanged', function () {
    $settings = new SettingApp;
    $settings->navbar_logo_light_url = 'https://cdn.example.test/gaudev.png';
    app()->instance(SettingApp::class, $settings);

    $message = (new Email)
        ->from('noreply@gaudev.test')
        ->to('learner@example.test')
        ->html('<img src="https://cdn.example.test/gaudev.png" alt="Gaudev">');

    Event::dispatch(new MessageSending($message));

    expect($message->getHtmlBody())->toContain('https://cdn.example.test/gaudev.png')
        ->and($message->getAttachments())->toBeEmpty();
});

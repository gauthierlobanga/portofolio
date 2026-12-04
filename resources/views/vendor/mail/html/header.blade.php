@props(['url'])

@php
    $brandSettings = app(\App\Settings\SettingApp::class);
    $brandName = filled($brandSettings->name) ? $brandSettings->name : config('app.name', 'GauDev');
@endphp

<tr>
    <td align="center" style="padding:24px 20px;background:#f7faf8;border-bottom:1px solid #e1ebe4;">
        <a href="{{ $url }}" style="display:inline-block;color:#10251d;text-decoration:none;">
            @include('emails.partials.brand-logo', ['brandName' => $brandName])
        </a>
    </td>
</tr>

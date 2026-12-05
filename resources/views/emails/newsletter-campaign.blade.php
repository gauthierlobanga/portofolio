@extends('emails.layout.modern', ['title' => $campaign->sujet])

@section('content')
    <p style="margin:0 0 8px;color:#087653;font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;">
        {{ __('Newsletter GauDev') }}
    </p>

    <h1 class="email-title" style="margin:0 0 16px;color:#10251d;font-size:26px;line-height:1.25;font-weight:750;letter-spacing:-.02em;">
        {{ $campaign->titre }}
    </h1>

    @if (filled($subscriber->prenom))
        <p style="margin:0 0 16px;color:#2e4a3d;font-size:15px;line-height:1.6;">
            {{ __('Bonjour :name,', ['name' => $subscriber->prenom]) }}
        </p>
    @endif

    <div style="color:#2b3f36;font-size:15px;line-height:1.75;">
        {!! $bodyHtml !!}
    </div>

    <div style="margin:28px 0 0;padding-top:20px;border-top:1px solid #d9ebe2;font-size:12px;line-height:1.7;color:#627b6f;">
        <p style="margin:0;">
            {{ __('Vous recevez ce message suite à votre inscription sur GauDev.') }}
            <a href="{{ $preferencesUrl }}" style="color:#087653;text-decoration:underline;">{{ __('Gérer mes thématiques') }}</a>
            ·
            <a href="{{ $unsubscribeUrl }}" style="color:#627b6f;text-decoration:underline;">{{ __('Se désabonner') }}</a>
        </p>
    </div>

    @if (filled($openTrackingUrl))
        <img src="{{ $openTrackingUrl }}" alt="" width="1" height="1" style="display:block;border:0;outline:none;width:1px;height:1px;" />
    @endif
@endsection

@extends('emails.layout.modern', ['title' => 'Nouvelle visite du site GauDev'])

@section('content')
    <p style="margin:0 0 8px;color:#087653;font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;">{{ __('Votre activité') }}</p>
    <h1 class="email-title" style="margin:0 0 14px;color:#10251d;font-size:28px;line-height:1.25;font-weight:750;letter-spacing:-.025em;">{{ __('Une nouvelle visite du site GauDev') }}</h1>
    <p style="margin:0 0 22px;color:#526d60;font-size:16px;line-height:1.7;">{{ __('Un visiteur vient d’ouvrir une page publique de votre site.') }}</p>
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width:100%;background:#f1f7f4;border:1px solid #dce8e1;border-radius:14px;"><tr><td style="padding:18px 20px;">
        <p style="margin:0 0 5px;color:#71867b;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ __('Heure de la visite') }}</p><p style="margin:0 0 14px;color:#193129;font-size:16px;font-weight:700;">{{ $visitedAt }}</p>
        <a href="{{ $pageUrl }}" style="color:#087653;font-size:15px;font-weight:700;text-decoration:none;">Ouvrir la page visitée&nbsp; →</a>
    </td></tr></table>
    <p style="margin:20px 0 0;color:#71867b;font-size:13px;line-height:1.65;">{{ __('Cette alerte est limitée à une fois par session de navigation et ne contient aucune adresse IP ni donnée d’identité.') }}</p>
@endsection

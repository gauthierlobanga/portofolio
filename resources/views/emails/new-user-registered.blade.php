@extends('emails.layout.modern', ['title' => 'Nouvel utilisateur inscrit'])

@section('content')
    <p style="margin:0 0 8px;color:#087653;font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;">{{ __('Notification administrateur') }}</p>
    <h1 class="email-title" style="margin:0 0 12px;color:#10251d;font-size:28px;line-height:1.25;font-weight:750;letter-spacing:-.025em;">{{ __('Nouvel apprenant inscrit') }}</h1>
    <p style="margin:0 0 22px;color:#526d60;font-size:16px;line-height:1.7;">Un compte vient d’être créé sur {{ config('app.name', 'GauDev') }}. Voici les informations pour assurer le suivi.</p>
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width:100%;background:#f6faf7;border:1px solid #dfe9e3;border-radius:14px;"><tr><td style="padding:20px 22px;">
        <p style="margin:0 0 5px;color:#71867b;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ __('Nom complet') }}</p><p style="margin:0 0 16px;color:#193129;font-size:16px;font-weight:700;">{{ $user->name }}</p>
        <p style="margin:0 0 5px;color:#71867b;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ __('Adresse e-mail') }}</p><p style="margin:0 0 16px;font-size:15px;"><a href="mailto:{{ $user->email }}" style="color:#087653;text-decoration:none;">{{ $user->email }}</a></p>
        <p style="margin:0 0 5px;color:#71867b;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ __('Date d’inscription') }}</p><p style="margin:0;color:#193129;font-size:15px;">{{ $user->created_at?->translatedFormat('j F Y à H:i') }}</p>
    </td></tr></table>
    <p style="margin:24px 0 0;text-align:center;"><a href="{{ url('/admin') }}" style="display:inline-block;padding:13px 20px;border-radius:10px;background:#087653;color:#ffffff;font-size:15px;font-weight:700;text-decoration:none;">Voir dans l’administration&nbsp; →</a></p>
@endsection

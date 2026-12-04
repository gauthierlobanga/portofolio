@extends('emails.layout.modern', ['title' => 'Bienvenue sur GauDev'])

@section('content')
    <p style="margin:0 0 8px;color:#087653;font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;">{{ __('Votre espace est prêt') }}</p>
    <h1 class="email-title" style="margin:0 0 14px;color:#10251d;font-size:30px;line-height:1.2;font-weight:750;letter-spacing:-.03em;">Bienvenue {{ explode(' ', trim($user->name))[0] }} 👋</h1>
    <p style="margin:0 0 16px;color:#526d60;font-size:16px;line-height:1.7;">{{ __('Ravi de vous compter parmi nous. Votre compte GauDev a bien été créé : vous pouvez maintenant retrouver vos formations et suivre votre progression depuis votre espace personnel.') }}</p>
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width:100%;margin:24px 0;background:#f1f7f4;border:1px solid #dce8e1;border-radius:14px;"><tr><td style="padding:18px 20px;">
        <p style="margin:0 0 5px;color:#71867b;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ __('Votre compte') }}</p>
        <p style="margin:0;color:#193129;font-size:15px;line-height:1.6;"><strong>{{ $user->name }}</strong><br><a href="mailto:{{ $user->email }}" style="color:#087653;text-decoration:none;">{{ $user->email }}</a></p>
    </td></tr></table>
    <p style="margin:26px 0;text-align:center;"><a href="{{ url('/login') }}" style="display:inline-block;padding:14px 22px;border-radius:10px;background:#087653;color:#ffffff;font-size:15px;font-weight:700;line-height:1.3;text-decoration:none;">Accéder à mon espace&nbsp; →</a></p>
    <p style="margin:0;color:#60766b;font-size:15px;line-height:1.7;">{{ __('Une question ou un projet en tête ? Répondez simplement à cet e-mail, je vous répondrai avec plaisir.') }}</p>
@endsection

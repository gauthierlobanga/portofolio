@extends('emails.layout.modern', ['title' => 'Nouveau compte créé'])

@section('content')
    <p style="margin:0 0 10px;color:#087653;font-size:12px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;">{{ __('Nouvelle inscription') }}</p>
    <h1 class="email-title" style="margin:0 0 14px;color:#10251d;font-size:30px;line-height:1.2;font-weight:750;letter-spacing:-.03em;">{{ __('Un nouvel apprenant nous rejoint') }}</h1>
    <p style="margin:0 0 24px;color:#60766b;font-size:16px;line-height:1.7;">Un compte vient d’être créé sur {{ config('app.name', 'GauDev') }}. Voici les informations utiles pour le suivi de l’inscription.</p>

    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width:100%;background:#f6faf7;border:1px solid #dfe9e3;border-radius:14px;">
        <tr>
            <td style="padding:20px 22px;">
                <p style="margin:0 0 5px;color:#708479;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ __('Nom') }}</p>
                <p style="margin:0 0 17px;color:#142c22;font-size:17px;font-weight:700;line-height:1.45;">{{ $newUser->name }}</p>
                <p style="margin:0 0 5px;color:#708479;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ __('Adresse e-mail') }}</p>
                <p style="margin:0 0 17px;font-size:15px;line-height:1.5;"><a href="mailto:{{ $newUser->email }}" style="color:#087653;text-decoration:none;">{{ $newUser->email }}</a></p>
                <p style="margin:0 0 5px;color:#708479;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ __('Compte créé le') }}</p>
                <p style="margin:0;color:#142c22;font-size:15px;line-height:1.5;">{{ $newUser->created_at?->translatedFormat('j F Y à H:i') }}</p>
            </td>
        </tr>
    </table>

    <p style="margin:24px 0 0;">
        <a href="{{ route('dashboard') }}" style="display:inline-block;padding:13px 20px;border-radius:10px;background:#087653;color:#ffffff;font-size:15px;font-weight:700;line-height:1.3;text-decoration:none;">Ouvrir le tableau de bord&nbsp;→</a>
    </p>
@endsection

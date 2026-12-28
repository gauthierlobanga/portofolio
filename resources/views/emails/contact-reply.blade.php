@extends('emails.layout.modern', ['title' => $subjectLine])

@section('content')
    <p style="margin:0 0 8px;color:#087653;font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;">{{ __('Réponse de l’équipe GauDev') }}</p>
    <h1 class="email-title" style="margin:0 0 14px;color:#10251d;font-size:28px;line-height:1.25;font-weight:750;letter-spacing:-.025em;">{{ __('Bonjour :name,', ['name' => $contact->prenom ?: $contact->nom]) }}</h1>
    <p style="margin:0 0 20px;color:#526d60;font-size:16px;line-height:1.7;">{{ __('Merci de nous avoir écrit au sujet de') }} <strong style="color:#193129;">{{ $contact->sujet }}</strong>{{ __('. Voici notre réponse.') }}</p>

    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width:100%;background:#f1f7f4;border:1px solid #dce8e1;border-radius:14px;">
        <tr>
            <td style="padding:20px 22px;border-left:4px solid #0a805b;border-radius:14px;">
                <p style="margin:0 0 8px;color:#71867b;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ __('Notre réponse') }}</p>
                <p style="margin:0;color:#193129;font-size:15px;line-height:1.8;white-space:normal;">{!! nl2br(e($response)) !!}</p>
            </td>
        </tr>
    </table>

    <p style="margin:20px 0 0;color:#526d60;font-size:15px;line-height:1.7;">{{ __('Si vous avez une précision à ajouter, répondez directement à cet e-mail.') }}</p>
    <p style="margin:22px 0 0;color:#193129;font-size:15px;line-height:1.7;">{{ __('Bien cordialement,') }}<br><strong>{{ $senderName }}</strong><br>{{ config('app.name', 'GauDev') }}</p>

    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width:100%;margin-top:28px;border-top:1px solid #e2ece6;">
        <tr>
            <td style="padding-top:18px;">
                <p style="margin:0 0 5px;color:#71867b;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ __('Votre demande initiale') }}</p>
                <p style="margin:0 0 8px;color:#193129;font-size:13px;font-weight:700;">{{ $contact->sujet }} · {{ $contact->created_at?->translatedFormat('d/m/Y à H:i') }}</p>
                <p style="margin:0;color:#526d60;font-size:13px;line-height:1.65;white-space:normal;">{!! nl2br(e($contact->message)) !!}</p>
            </td>
        </tr>
    </table>
@endsection

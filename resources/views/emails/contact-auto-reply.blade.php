@extends('emails.layout.modern', ['title' => 'Nous avons bien reçu votre message'])

@section('content')
    <p style="margin:0 0 8px;color:#087653;font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;">{{ __('Confirmation de réception') }}</p>
    <h1 class="email-title" style="margin:0 0 14px;color:#10251d;font-size:28px;line-height:1.25;font-weight:750;letter-spacing:-.025em;">Bonjour {{ $contact->prenom }},</h1>
    <p style="margin:0 0 18px;color:#526d60;font-size:16px;line-height:1.7;">{{ __('Merci de m’avoir contacté au sujet de') }} <strong style="color:#193129;">{{ $contact->sujet }}</strong>{{ __('. Votre message est bien arrivé et je vous répondrai dès que possible.') }}</p>
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width:100%;background:#f1f7f4;border:1px solid #dce8e1;border-radius:14px;"><tr><td style="padding:18px 20px;border-left:4px solid #0a805b;border-radius:14px;">
        <p style="margin:0 0 6px;color:#71867b;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ __('Votre message') }}</p><p style="margin:0;color:#435c51;font-size:15px;line-height:1.7;font-style:italic;">“{{ Str::limit($contact->message, 240) }}”</p>
    </td></tr></table>
    @if (filled($availabilityMessage))
        <p style="margin:20px 0 0;color:#526d60;font-size:15px;line-height:1.7;">{{ $availabilityMessage }}</p>
    @else
        <p style="margin:20px 0 0;color:#526d60;font-size:15px;line-height:1.7;">{{ __('En attendant ma réponse, vous pouvez découvrir mes services et mes compétences présentés ci-dessous.') }}</p>
    @endif
    <p style="margin:20px 0 0;color:#193129;font-size:15px;line-height:1.7;">{{ __('À très vite,') }}<br><strong>{{ config('app.name', 'GauDev') }}</strong></p>
@endsection

@extends('emails.layout.modern', ['title' => 'Nouveau message de contact'])

@section('content')
    <p style="margin:0 0 8px;color:#087653;font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;">{{ __('Message envoyé depuis GauDev') }}</p>
    <h1 class="email-title" style="margin:0 0 12px;color:#10251d;font-size:28px;line-height:1.25;font-weight:750;letter-spacing:-.025em;">{{ __('Vous avez reçu un message') }}</h1>
    <p style="margin:0 0 22px;color:#526d60;font-size:16px;line-height:1.7;">{{ __('Une personne vous a écrit depuis le formulaire de contact.') }}</p>
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width:100%;background:#f6faf7;border:1px solid #dfe9e3;border-radius:14px;"><tr><td style="padding:20px 22px;">
        <p style="margin:0 0 5px;color:#71867b;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ __('Expéditeur') }}</p><p style="margin:0 0 14px;color:#193129;font-size:16px;font-weight:700;">{{ $contact->prenom }} {{ $contact->nom }}</p>
        <p style="margin:0 0 5px;color:#71867b;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ __('E-mail') }}</p><p style="margin:0 0 14px;font-size:15px;"><a href="mailto:{{ $contact->email }}" style="color:#087653;text-decoration:none;">{{ $contact->email }}</a></p>
        <p style="margin:0 0 5px;color:#71867b;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ __('Téléphone') }}</p><p style="margin:0 0 14px;color:#193129;font-size:15px;">{{ $contact->telephone ?: 'Non renseigné' }}</p>
        <p style="margin:0 0 5px;color:#71867b;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ __('Catégorie et sujet') }}</p><p style="margin:0 0 18px;color:#193129;font-size:15px;line-height:1.6;">{{ ucfirst($contact->categorie) }} · {{ $contact->sujet }}</p>
        <p style="margin:0 0 7px;color:#71867b;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ __('Message') }}</p><p style="margin:0;color:#435c51;font-size:15px;line-height:1.7;white-space:pre-line;">{{ $contact->message }}</p>
    </td></tr></table>
    <p style="margin:24px 0 0;text-align:center;"><a href="mailto:{{ $contact->email }}?subject=RE%3A%20{{ rawurlencode($contact->sujet) }}" style="display:inline-block;padding:13px 20px;border-radius:10px;background:#087653;color:#ffffff;font-size:15px;font-weight:700;text-decoration:none;">Répondre à {{ $contact->prenom }}&nbsp; →</a></p>
@endsection

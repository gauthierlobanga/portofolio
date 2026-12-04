@extends('emails.layout.modern', ['title' => 'Confirmez votre inscription à la newsletter'])

@section('content')
    <p style="margin:0 0 8px;color:#087653;font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;">{{ __('Newsletter GauDev') }}</p>
    <h1 class="email-title" style="margin:0 0 14px;color:#10251d;font-size:28px;line-height:1.25;font-weight:750;letter-spacing:-.025em;">{{ __('Confirmez votre adresse e-mail') }}</h1>
    <p style="margin:0 0 20px;color:#526d60;font-size:16px;line-height:1.7;">{{ __('Vous avez demandé à recevoir les actualités et les nouvelles formations de GauDev. Confirmez votre adresse pour activer votre inscription.') }}</p>
    <p style="margin:26px 0;text-align:center;"><a href="{{ route('newsletter.confirm', $subscriber->token_confirmation) }}" style="display:inline-block;padding:14px 22px;border-radius:10px;background:#087653;color:#ffffff;font-size:15px;font-weight:700;line-height:1.3;text-decoration:none;">Confirmer mon inscription&nbsp; →</a></p>
    <p style="margin:0;color:#71867b;font-size:13px;line-height:1.7;">{{ __('Si vous n’êtes pas à l’origine de cette demande, vous pouvez ignorer ce message. Pour annuler la demande,') }} <a href="{{ route('newsletter.unsubscribe', $subscriber->token_confirmation) }}" style="color:#087653;text-decoration:underline;">{{ __('gérez votre inscription ici') }}</a>.</p>
@endsection

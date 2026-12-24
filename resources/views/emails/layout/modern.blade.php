@php
    $brandSettings = app(\App\Settings\SettingApp::class);
    $brandName = filled($brandSettings->name) ? $brandSettings->name : config('app.name', 'GauDev');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $title ?? 'Message de '.$brandName }}</title>
    <style>
        body { width: 100% !important; margin: 0; padding: 0; background-color: #f1f7f4; color: #193129; font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif; -webkit-text-size-adjust: 100%; }
        table { border-collapse: collapse; }
        img { border: 0; outline: none; text-decoration: none; }
        .email-card-column { width: 50%; }
        @media only screen and (max-width: 620px) {
            .email-gutter { padding: 16px 8px !important; }
            .email-shell { width: 100% !important; max-width: 100% !important; border-radius: 16px !important; }
            .email-header { padding: 23px 18px !important; }
            .email-content { padding: 28px 20px !important; }
            .email-footer { padding: 24px 20px !important; }
            .email-card-column { display: block !important; width: 100% !important; max-width: 100% !important; padding: 0 0 12px !important; }
            .email-title { font-size: 25px !important; line-height: 1.25 !important; }
        }
    </style>
</head>
<body>
    <table class="email-gutter" width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width:100%;background:#f1f7f4;padding:34px 16px;">
        <tr>
            <td align="center">
                <table class="email-shell" width="640" cellpadding="0" cellspacing="0" role="presentation" style="width:100%;max-width:640px;background:#ffffff;border:1px solid #dce8e1;border-radius:20px;overflow:hidden;">
                    <tr>
                        <td class="email-header" align="center" style="padding:27px 30px;background:#f8fbf9;border-bottom:1px solid #e4ece7;">
                            <a href="{{ url('/') }}" style="display:inline-block;color:#10251d;text-decoration:none;">
                                @include('emails.partials.brand-logo', ['brandName' => $brandName])
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-content" style="padding:38px 40px 34px;line-height:1.7;color:#435c51;font-size:16px;">
                            @yield('content')
                        </td>
                    </tr>
                    @if ($featuredServices->isNotEmpty() || $featuredPosts->isNotEmpty() || $featuredSkills->isNotEmpty())
                        <tr>
                            <td class="email-footer" style="padding:30px 40px;background:#f7faf8;border-top:1px solid #e4ece7;">
                                <p style="margin:0 0 6px;color:#087653;font-size:12px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;">{{ __('À découvrir') }}</p>
                                <h2 style="margin:0 0 20px;color:#10251d;font-size:20px;line-height:1.35;font-weight:700;">{{ __('Un aperçu de mon travail') }}</h2>

                                @if ($featuredServices->isNotEmpty())
                                    <p style="margin:0 0 10px;color:#526d60;font-size:13px;font-weight:700;">{{ __('Services') }}</p>
                                    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width:100%;margin-bottom:20px;">
                                        <tr>
                                            @foreach ($featuredServices as $service)
                                                <td class="email-card-column" width="50%" valign="top" style="width:50%;padding:0 6px 10px 0;">
                                                    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width:100%;height:100%;background:#ffffff;border:1px solid #dfe9e3;border-radius:12px;">
                                                        <tr>
                                                            <td style="padding:15px 16px;">
                                                                <p style="margin:0 0 6px;color:#142c22;font-size:15px;line-height:1.4;font-weight:700;">{{ $service->localized('title') }}</p>
                                                                <p style="margin:0 0 10px;color:#60766b;font-size:13px;line-height:1.55;">{{ \Illuminate\Support\Str::limit($service->short_excerpt, 105) }}</p>
                                                                <a href="{{ route('services.show', $service->slug) }}" style="color:#087653;font-size:13px;font-weight:700;text-decoration:none;">Découvrir le service&nbsp;→</a>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </td>
                                            @endforeach
                                            @if ($featuredServices->count() === 1)
                                                <td class="email-card-column" width="50%" style="width:50%;padding:0 0 10px 6px;"></td>
                                            @endif
                                        </tr>
                                    </table>
                                @endif

                                @if ($featuredPosts->isNotEmpty())
                                    <p style="margin:0 0 10px;color:#526d60;font-size:13px;font-weight:700;">{{ __('Derniers articles') }}</p>
                                    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width:100%;margin-bottom:20px;">
                                        <tr>
                                            @foreach ($featuredPosts as $post)
                                                <td class="email-card-column" width="50%" valign="top" style="width:50%;padding:0 6px 10px 0;">
                                                    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width:100%;height:100%;background:#ffffff;border:1px solid #dfe9e3;border-radius:12px;">
                                                        <tr>
                                                            <td style="padding:15px 16px;">
                                                                @if ($post->categories->isNotEmpty())
                                                                    <p style="margin:0 0 7px;color:#087653;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ $post->categories->first()->nom }}</p>
                                                                @endif
                                                                <p style="margin:0 0 7px;color:#142c22;font-size:15px;line-height:1.4;font-weight:700;">{{ $post->localized('title') }}</p>
                                                                <p style="margin:0 0 10px;color:#60766b;font-size:13px;line-height:1.55;">{{ \Illuminate\Support\Str::limit($post->localizedPlainText('content', 115), 105) }}</p>
                                                                <a href="{{ route('posts.show', $post->slug) }}" style="color:#087653;font-size:13px;font-weight:700;text-decoration:none;">Lire l’article&nbsp;→</a>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </td>
                                            @endforeach
                                            @if ($featuredPosts->count() === 1)
                                                <td class="email-card-column" width="50%" style="width:50%;padding:0 0 10px 6px;"></td>
                                            @endif
                                        </tr>
                                    </table>
                                @endif

                                @if ($featuredSkills->isNotEmpty())
                                    <p style="margin:0 0 10px;color:#526d60;font-size:13px;font-weight:700;">{{ __('Compétences') }}</p>
                                    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width:100%;">
                                        <tr>
                                            <td style="padding:2px 0 0;">
                                                @foreach ($featuredSkills as $skill)
                                                    <span style="display:inline-block;margin:0 5px 7px 0;padding:6px 10px;background:#eaf3ee;border:1px solid #d7e5dc;border-radius:999px;color:#456256;font-size:12px;line-height:1.3;">
                                                        {{ $skill->localized('name') }}@if ($skill->categorySkill?->name)<span style="color:#81958b;"> · {{ $skill->categorySkill->localized('name') }}</span>@endif
                                                    </span>
                                                @endforeach
                                            </td>
                                        </tr>
                                    </table>
                                @endif
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <td align="center" style="padding:19px 28px;background:#edf5f0;border-top:1px solid #e0e9e3;color:#708479;font-size:12px;line-height:1.7;">
                            &copy; {{ date('Y') }} {{ $brandName }}. Tous droits réservés.
                            @if (filled($brandSettings->email))
                                <br><a href="mailto:{{ $brandSettings->email }}" style="color:#087653;text-decoration:underline;">{{ $brandSettings->email }}</a>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

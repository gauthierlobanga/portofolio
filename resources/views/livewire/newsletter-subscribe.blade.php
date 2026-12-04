@if ($variant === 'blog')
    <div>
        @if ($subscribed)
            <div role="status"
                class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm leading-6 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">
                {{ __('Merci ! Si cette adresse peut être inscrite, un courriel de confirmation vous sera envoyé.') }}
            </div>
        @else
            <form wire:submit="submit" class="space-y-4">
                <flux:input type="email" id="newsletter-email-blog" wire:model="email" autocomplete="email"
                    placeholder="vous@exemple.com" label="{{ __('Adresse e-mail') }}" />
                <flux:error name="email" />

                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="submit"
                    class="group w-full justify-between gap-4 rounded-xl! py-3.5! shadow-sm shadow-emerald-950/10 transition hover:-translate-y-px">
                    <span wire:loading.remove wire:target="submit">{{ __('S’abonner') }}</span>
                    <span wire:loading wire:target="submit">{{ __('Inscription en cours…') }}</span>
                    <flux:icon.arrow-right class="size-4 transition-transform group-hover:translate-x-0.5" wire:loading.remove wire:target="submit" />
                    <flux:icon.arrow-path class="size-4 animate-spin" wire:loading wire:target="submit" />
                </flux:button>
            </form>
        @endif
    </div>
@else
    <div class="rounded-2xl border border-zinc-200 bg-gradient-to-br from-white to-emerald-50/60 p-5 shadow-sm dark:border-zinc-800 dark:from-zinc-900 dark:to-emerald-950/20 sm:p-6">
        <h3 class="text-base font-semibold text-zinc-900 dark:text-white">{{ __('Restez informé') }}</h3>
        <p class="mt-2 mb-4 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
            {{ __('Recevez nos actualités directement dans votre boîte mail.') }}
        </p>

        @if ($subscribed)
            <div
                class="rounded-3xl border border-emerald-200/70 bg-emerald-50/80 px-4 py-3 text-sm text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">
                {{ __('Merci ! Si cette adresse peut être inscrite, un courriel de confirmation vous sera envoyé.') }}
            </div>
        @else
            <form wire:submit="submit" class="space-y-3">
                <flux:input type="email" id="newsletter-email" wire:model="email" autocomplete="email"
                    placeholder="vous@exemple.com" label="{{ __('Adresse e-mail') }}" />
                <flux:error name="email" />

                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="submit"
                    class="w-full justify-center gap-2 rounded-xl! shadow-sm shadow-emerald-950/10 transition hover:-translate-y-px">
                    <flux:icon.paper-airplane class="size-4" wire:loading.remove wire:target="submit" />
                    <flux:icon.arrow-path class="size-4 animate-spin" wire:loading wire:target="submit" />
                    <span wire:loading.remove wire:target="submit">{{ __('S’abonner') }}</span>
                    <span wire:loading wire:target="submit">{{ __('Inscription en cours…') }}</span>
                </flux:button>
            </form>
        @endif
    </div>
@endif

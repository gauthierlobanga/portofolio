<div>
    @if ($variant === 'blog')
        <div>
            @if ($subscribed)
                <div role="status"
                    class="rounded-sm border border-emerald-700/[0.12] bg-emerald-500/[0.035] px-4 py-3.5 text-sm leading-6 text-emerald-800 dark:border-emerald-300/[0.12] dark:bg-emerald-300/[0.04] dark:text-emerald-200">
                    {{ __('Merci ! Si cette adresse peut être inscrite, un courriel de confirmation vous sera envoyé.') }}
                </div>
            @else
                <form wire:submit="submit" novalidate class="space-y-4">
                    <flux:input type="email" id="newsletter-email-blog" wire:model="email" autocomplete="email"
                        placeholder="vous@exemple.com" label="{{ __('Adresse e-mail') }}" />
                    <flux:error name="email" />

                    <flux:button type="submit" variant="primary" :loading="false" wire:loading.attr="disabled" wire:target="submit"
                        class="group w-full justify-center rounded-sm! py-3! transition-colors">
                        <span wire:loading.remove wire:target="submit"
                            class="inline-flex items-center justify-center gap-2">
                            <span>{{ __('S’abonner') }}</span>
                            <flux:icon.arrow-right class="size-4 shrink-0 transition-transform group-hover:translate-x-0.5" />
                        </span>
                        <span wire:loading.inline-flex wire:target="submit"
                            class="items-center justify-center gap-2">
                            <flux:icon.arrow-path class="size-4 shrink-0 animate-spin" />
                            <span>{{ __('Inscription en cours…') }}</span>
                        </span>
                    </flux:button>
                </form>
            @endif
        </div>
    @else
        <div class="rounded-md border border-emerald-950/[0.045] bg-white p-4 dark:border-white/[0.055] dark:bg-[#0c1815] sm:p-5">
            <h3 class="font-sans text-base font-semibold text-[#10231c] dark:text-white">{{ __('Restez informé') }}</h3>
            <p class="mt-2 mb-4 font-sans text-sm leading-relaxed text-[#5c746a] dark:text-[#a4b9b1]">
                {{ __('Recevez nos actualités directement dans votre boîte mail.') }}
            </p>

            @if ($subscribed)
                <div
                    class="rounded-sm border border-emerald-700/[0.12] bg-emerald-500/[0.035] px-4 py-3 text-sm text-emerald-800 dark:border-emerald-300/[0.12] dark:bg-emerald-300/[0.04] dark:text-emerald-200">
                    {{ __('Merci ! Si cette adresse peut être inscrite, un courriel de confirmation vous sera envoyé.') }}
                </div>
            @else
                <form wire:submit="submit" novalidate class="space-y-3">
                    <flux:input type="email" id="newsletter-email" wire:model="email" autocomplete="email"
                        placeholder="vous@exemple.com" label="{{ __('Adresse e-mail') }}" />
                    <flux:error name="email" />

                    <flux:button type="submit" variant="primary" :loading="false" wire:loading.attr="disabled" wire:target="submit"
                        class="w-full justify-center rounded-sm! transition-colors">
                        <span wire:loading.remove wire:target="submit"
                            class="inline-flex items-center justify-center gap-2">
                            <flux:icon.paper-airplane class="size-4 shrink-0" />
                            <span>{{ __('S’abonner') }}</span>
                        </span>
                        <span wire:loading.inline-flex wire:target="submit"
                            class="items-center justify-center gap-2">
                            <flux:icon.arrow-path class="size-4 shrink-0 animate-spin" />
                            <span>{{ __('Inscription en cours…') }}</span>
                        </span>
                    </flux:button>
                </form>
            @endif
        </div>
    @endif
</div>

<div
    x-data="{
        kicker: @js(__('Confirmation')),
        title: @js(__('Confirmer cette action ?')),
        message: '',
        note: '',
        confirmLabel: @js(__('Confirmer')),
        cancelLabel: @js(__('Annuler')),
        variant: 'primary',
        icon: 'check-circle',
        componentId: null,
        method: null,
        params: [],
        submitting: false,
        errorMessage: '',
        openConfirm(detail = {}) {
            this.kicker = detail.kicker || (detail.variant === 'danger' ? @js(__('Action irréversible')) : @js(__('Confirmation')));
            this.title = detail.title || @js(__('Confirmer cette action ?'));
            this.message = detail.message || '';
            this.note = detail.note || '';
            this.confirmLabel = detail.confirmLabel || @js(__('Confirmer'));
            this.cancelLabel = detail.cancelLabel || @js(__('Annuler'));
            this.variant = detail.variant || 'primary';
            this.icon = detail.icon || (this.variant === 'danger' ? 'trash' : (this.variant === 'warning' ? 'exclamation-triangle' : 'check-circle'));
            this.componentId = detail.componentId || null;
            this.method = detail.method || null;
            this.params = Array.isArray(detail.params) ? detail.params : [];
            this.submitting = false;
            this.errorMessage = '';

            document.dispatchEvent(new CustomEvent('modal-show', { detail: { name: 'gaudev-confirm' } }));
        },
        closeConfirm() {
            document.dispatchEvent(new CustomEvent('modal-close', { detail: { name: 'gaudev-confirm' } }));
        },
        async executeConfirmedAction() {
            if (this.submitting) {
                return;
            }
            this.submitting = true;
            this.errorMessage = '';

            try {
                if (! this.componentId || ! this.method || ! window.Livewire) {
                    throw new Error('Livewire action target is unavailable.');
                }

                const wire = window.Livewire.find(this.componentId);

                if (! wire || typeof wire.$call !== 'function') {
                    throw new Error('Livewire action could not be resolved.');
                }

                window.dispatchEvent(new CustomEvent('gaudev-confirm-action-started', { detail: { componentId: this.componentId, method: this.method } }));
                await wire.$call(this.method, ...this.params);
                this.closeConfirm();
            } catch (e) {
                console.error('GauDev confirmation action failed.', e);
                this.errorMessage = @js(__('Une erreur est survenue lors de l’exécution de cette action.'));
            } finally {
                window.dispatchEvent(new CustomEvent('gaudev-confirm-action-finished', { detail: { componentId: this.componentId, method: this.method } }));
                this.submitting = false;
            }
        }
    }"
    @gaudev-confirm.window="openConfirm($event.detail)"
>
    <flux:modal
        name="gaudev-confirm"
        class="max-w-md !overflow-hidden !rounded-sm !border !border-emerald-950/10 !bg-white !p-0 !shadow-none !ring-1 !ring-emerald-950/[0.04] dark:!border-white/10 dark:!bg-[#0c1814] dark:!ring-white/[0.06]"
    >
        <div class="p-6">
            <div class="flex items-start gap-4">
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-sm border"
                    :class="variant === 'danger'
                        ? 'border-rose-500/20 bg-rose-50 text-rose-700 dark:border-rose-400/20 dark:bg-rose-950/40 dark:text-rose-300'
                        : (variant === 'warning'
                            ? 'border-amber-500/20 bg-amber-50 text-amber-700 dark:border-amber-400/20 dark:bg-amber-950/40 dark:text-amber-300'
                            : 'border-emerald-500/20 bg-emerald-50 text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-950/40 dark:text-emerald-300')"
                    aria-hidden="true"
                >
                    <span x-show="icon === 'trash'" x-cloak>
                        <flux:icon.trash class="size-5" />
                    </span>
                    <span x-show="icon === 'megaphone'" x-cloak>
                        <flux:icon.megaphone class="size-5" />
                    </span>
                    <span x-show="icon === 'shield-check'" x-cloak>
                        <flux:icon.shield-check class="size-5" />
                    </span>
                    <span x-show="icon === 'exclamation-triangle'" x-cloak>
                        <flux:icon.exclamation-triangle class="size-5" />
                    </span>
                    <span x-show="icon === 'check-circle' || ! ['trash', 'megaphone', 'shield-check', 'exclamation-triangle'].includes(icon)" x-cloak>
                        <flux:icon.check-circle class="size-5" />
                    </span>
                </div>

                <div class="min-w-0 flex-1 pe-6">
                    <p
                        class="text-[11px] font-semibold uppercase tracking-[0.14em]"
                        :class="variant === 'danger'
                            ? 'text-rose-700 dark:text-rose-300'
                            : (variant === 'warning'
                                ? 'text-amber-700 dark:text-amber-300'
                                : 'text-emerald-700 dark:text-emerald-300')"
                        x-text="kicker"
                    ></p>

                    <flux:heading size="lg" class="mt-1 text-emerald-950 dark:text-white" x-text="title" />

                    <flux:text x-show="message" class="mt-2 text-sm leading-relaxed text-emerald-950/75 dark:text-white/75" x-text="message" />
                </div>
            </div>

            <p
                x-show="note"
                x-cloak
                class="mt-4 rounded-sm border border-emerald-950/[0.07] bg-emerald-950/[0.025] px-3.5 py-2.5 text-xs leading-relaxed text-emerald-950/70 dark:border-white/[0.08] dark:bg-white/[0.03] dark:text-white/70"
                x-text="note"
            ></p>

            <p
                x-show="errorMessage"
                x-cloak
                role="alert"
                class="mt-3 rounded-sm border border-rose-500/25 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-400/25 dark:bg-rose-950/30 dark:text-rose-300"
                x-text="errorMessage"
            ></p>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-emerald-950/[0.07] bg-emerald-950/[0.02] px-6 py-4 dark:border-white/[0.07] dark:bg-white/[0.02] sm:flex-row sm:items-center sm:justify-end">
            <flux:modal.close>
                <flux:button type="button" variant="ghost" class="w-full !rounded-sm sm:w-auto">
                    <span x-text="cancelLabel"></span>
                </flux:button>
            </flux:modal.close>

            <flux:button
                x-show="variant === 'danger'"
                x-cloak
                type="button"
                variant="danger"
                @click="executeConfirmedAction()"
                x-bind:disabled="submitting"
                class="w-full !rounded-sm sm:w-auto"
            >
                <span x-show="! submitting" x-text="confirmLabel"></span>
                <span x-show="submitting" x-cloak>{{ __('Traitement…') }}</span>
            </flux:button>

            <flux:button
                x-show="variant !== 'danger'"
                type="button"
                variant="primary"
                color="emerald"
                @click="executeConfirmedAction()"
                x-bind:disabled="submitting"
                class="w-full !rounded-sm sm:w-auto"
            >
                <span x-show="! submitting" x-text="confirmLabel"></span>
                <span x-show="submitting" x-cloak>{{ __('Traitement…') }}</span>
            </flux:button>
        </div>
    </flux:modal>
</div>

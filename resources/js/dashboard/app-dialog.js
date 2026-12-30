// Promise-based replacement for window.confirm/prompt/alert, rendered by <x-ui.app-dialog>.
export const dialogStore = {
    open: false,
    mode: 'confirm',
    message: '',
    confirmLabel: 'Lanjutkan',
    destructive: false,
    value: '',
    placeholder: '',
    returnFocus: null,
    resolve: null,

    show(mode, { message, confirmLabel, destructive = false, value = '', placeholder = '' }) {
        this.resolve?.(mode === 'prompt' ? null : false);
        this.returnFocus = document.activeElement;
        Object.assign(this, { mode, message, destructive, value, placeholder, confirmLabel: confirmLabel ?? (mode === 'alert' ? 'Mengerti' : 'Lanjutkan'), open: true });

        return new Promise((resolve) => (this.resolve = resolve));
    },

    confirm(options) {
        return this.show('confirm', options);
    },

    prompt(options) {
        return this.show('prompt', options);
    },

    alert(options) {
        return this.show('alert', options);
    },

    finish(accepted) {
        const result = this.mode === 'prompt' ? (accepted ? this.value : null) : accepted;
        const resolve = this.resolve;
        this.resolve = null;
        this.open = false;
        this.returnFocus?.focus?.();
        resolve?.(result);
    },
};

/** "Hapus tag X?" → "Hapus": every confirm message in the dashboard starts with its action verb. */
function labelFrom(message) {
    return message.match(/^\p{L}+/u)?.[0] ?? 'Lanjutkan';
}

export function registerConfirmDirective(Livewire, store) {
    // The Alpine store registers after livewire:init, so look it up when a confirm actually runs.
    // Livewire.directive() ignores names it already owns, so override the built-in confirm after it initialises.
    Livewire.hook('directive.init', ({ el, directive }) => {
        if (directive.value !== 'confirm') {
            return;
        }

        const message = directive.expression.replaceAll('\\n', '\n') || 'Apakah Anda yakin?';
        const destructive = () => /destructive/.test(el.className);

        el.__livewire_confirm = (action) => {
            if (directive.modifiers.includes('prompt')) {
                const [question, expected] = message.split('|');

                store().prompt({ message: question, destructive: destructive(), confirmLabel: 'Konfirmasi' }).then((input) => input === expected && action());

                return;
            }

            store().confirm({ message, confirmLabel: labelFrom(message), destructive: destructive() }).then((accepted) => accepted && action());
        };
    });
}

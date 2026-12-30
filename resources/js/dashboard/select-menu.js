// Styled listbox over a hidden native <select>, which stays the source of truth for wire:model, labels and forms.
export default function selectMenu() {
    return {
        open: false,
        options: [],
        selectedIndex: -1,
        activeIndex: -1,
        width: 0,
        typed: '',
        typedAt: 0,
        ariaLabel: '',
        observer: null,
        stopHook: null,

        get select() {
            return this.$refs.select;
        },

        init() {
            this.sync();
            // wire:model fills the native value after Alpine init, without a change event.
            this.$nextTick(() => this.sync());
            this.select.addEventListener('change', () => this.sync());
            this.select.addEventListener('focus', () => this.$refs.button.focus());
            this.observer = new MutationObserver(() => this.sync());
            this.observer.observe(this.$refs.select, { childList: true, subtree: true, attributes: true, characterData: true });
            this.stopHook = window.Livewire?.hook('request', ({ succeed }) => succeed(() => setTimeout(() => this.sync())));
        },

        destroy() {
            this.observer?.disconnect();
            this.stopHook?.();
        },

        sync() {
            this.options = Array.from(this.select.options, (option) => ({ value: option.value, label: option.textContent.trim(), disabled: option.disabled }));
            this.selectedIndex = this.select.selectedIndex;
            this.ariaLabel = this.select.labels?.[0]?.textContent.trim() || this.select.getAttribute('aria-label') || '';
        },

        get label() {
            return this.options[this.selectedIndex]?.label ?? '';
        },

        get isPlaceholder() {
            return (this.options[this.selectedIndex]?.value ?? '') === '';
        },

        get disabled() {
            return this.select?.disabled ?? false;
        },

        show() {
            if (this.disabled) {
                return;
            }

            this.sync();
            this.width = this.$refs.button.offsetWidth;
            this.activeIndex = this.selectedIndex >= 0 ? this.selectedIndex : this.step(-1, 1);
            this.open = true;
            this.$nextTick(() => this.scrollToActive());
        },

        close(refocus = true) {
            this.open = false;

            if (refocus) {
                this.$refs.button.focus();
            }
        },

        toggle() {
            this.open ? this.close() : this.show();
        },

        choose(index) {
            const option = this.options[index];

            if (!option || option.disabled) {
                return;
            }

            if (index !== this.select.selectedIndex) {
                this.select.value = option.value;
                this.select.dispatchEvent(new Event('input', { bubbles: true }));
                this.select.dispatchEvent(new Event('change', { bubbles: true }));
            }

            this.close();
        },

        step(from, direction) {
            for (let index = from + direction; index >= 0 && index < this.options.length; index += direction) {
                if (!this.options[index].disabled) {
                    return index;
                }
            }

            return from;
        },

        move(direction) {
            this.activeIndex = this.step(this.activeIndex, direction);
            this.scrollToActive();
        },

        edge(toEnd) {
            this.activeIndex = toEnd ? this.step(this.options.length, -1) : this.step(-1, 1);
            this.scrollToActive();
        },

        typeahead(key) {
            const now = Date.now();
            this.typed = now - this.typedAt > 700 ? key : this.typed + key;
            this.typedAt = now;
            const match = this.options.findIndex((option) => !option.disabled && option.label.toLowerCase().startsWith(this.typed.toLowerCase()));

            if (match < 0) {
                return;
            }

            if (this.open) {
                this.activeIndex = match;
                this.scrollToActive();
            } else {
                this.choose(match);
            }
        },

        onKeydown(event) {
            const { key } = event;

            if (!this.open) {
                if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(key)) {
                    event.preventDefault();
                    this.show();
                } else if (key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
                    this.typeahead(key);
                }

                return;
            }

            const actions = {
                ArrowDown: () => this.move(1),
                ArrowUp: () => this.move(-1),
                Home: () => this.edge(false),
                End: () => this.edge(true),
                Enter: () => this.choose(this.activeIndex),
                ' ': () => this.choose(this.activeIndex),
                Escape: () => this.close(),
            };

            if (key === 'Tab') {
                this.close(false);
            } else if (actions[key]) {
                event.preventDefault();
                actions[key]();
            } else if (key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
                this.typeahead(key);
            }
        },

        scrollToActive() {
            this.$nextTick(() => this.$refs.listbox?.querySelector(`[data-index="${this.activeIndex}"]`)?.scrollIntoView({ block: 'nearest' }));
        },
    };
}

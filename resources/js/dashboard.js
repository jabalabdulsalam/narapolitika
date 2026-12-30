import { dialogStore, registerConfirmDirective } from './dashboard/app-dialog';
import richEditor from './dashboard/rich-editor';
import selectMenu from './dashboard/select-menu';

document.addEventListener('alpine:init', () => {
    window.Alpine.store('dialog', dialogStore);
    window.Alpine.data('richEditor', richEditor);
    window.Alpine.data('selectMenu', selectMenu);
});

document.addEventListener('livewire:init', () => registerConfirmDirective(window.Livewire, () => window.Alpine.store('dialog')));

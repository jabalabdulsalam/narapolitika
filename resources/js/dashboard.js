import richEditor from './dashboard/rich-editor';
import selectMenu from './dashboard/select-menu';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('richEditor', richEditor);
    window.Alpine.data('selectMenu', selectMenu);
});

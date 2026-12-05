import richEditor from './dashboard/rich-editor';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('richEditor', richEditor);
});

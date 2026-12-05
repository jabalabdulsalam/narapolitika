export default function richEditor({ content, model }) {
    let editor = null;

    return {
        // Bumped on every editor transaction so Alpine re-evaluates toolbar active states.
        version: 0,

        async init() {
            const { createEditor } = await import('./tiptap');

            editor = createEditor({
                element: this.$refs.editor,
                content,
                onUpdate: () => this.$wire.set(model, editor.isEmpty ? '' : editor.getHTML(), false),
                onTransaction: () => this.version++,
            });
        },

        destroy() {
            editor?.destroy();
        },

        isActive(action) {
            this.version;

            if (! editor) {
                return false;
            }

            return {
                bold: () => editor.isActive('bold'),
                italic: () => editor.isActive('italic'),
                heading2: () => editor.isActive('heading', { level: 2 }),
                heading3: () => editor.isActive('heading', { level: 3 }),
                bulletList: () => editor.isActive('bulletList'),
                orderedList: () => editor.isActive('orderedList'),
                blockquote: () => editor.isActive('blockquote'),
                link: () => editor.isActive('link'),
            }[action]?.() ?? false;
        },

        run(action) {
            const chain = editor.chain().focus();

            switch (action) {
                case 'bold': return chain.toggleBold().run();
                case 'italic': return chain.toggleItalic().run();
                case 'heading2': return chain.toggleHeading({ level: 2 }).run();
                case 'heading3': return chain.toggleHeading({ level: 3 }).run();
                case 'bulletList': return chain.toggleBulletList().run();
                case 'orderedList': return chain.toggleOrderedList().run();
                case 'blockquote': return chain.toggleBlockquote().run();
                case 'undo': return chain.undo().run();
                case 'redo': return chain.redo().run();
                case 'link': return this.promptLink();
                case 'youtube': return this.promptYoutube();
                case 'image': return this.$dispatch('open-media-picker', { target: 'editor' });
            }
        },

        promptLink() {
            const previous = editor.getAttributes('link').href ?? '';
            const url = window.prompt('Alamat tautan (kosongkan untuk menghapus):', previous);

            if (url === null) {
                return;
            }

            const chain = editor.chain().focus().extendMarkRange('link');

            return url.trim() === '' ? chain.unsetLink().run() : chain.setLink({ href: url.trim() }).run();
        },

        promptYoutube() {
            const url = window.prompt('Tautan video YouTube:');

            if (url && ! editor.chain().focus().setYoutubeVideo({ src: url.trim() }).run()) {
                window.alert('Tautan YouTube tidak dikenali.');
            }
        },

        insertImage({ url, alt }) {
            const caption = window.prompt('Keterangan gambar (opsional):', '') ?? '';

            editor.chain().focus().insertContent({ type: 'figure', attrs: { src: url, alt: alt ?? '', caption: caption.trim() } }).run();
        },
    };
}

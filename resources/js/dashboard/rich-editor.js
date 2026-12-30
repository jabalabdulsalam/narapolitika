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
                case 'articleLink': return this.$dispatch('open-article-picker', { target: 'link' });
                case 'readAlso': return this.$dispatch('open-article-picker', { target: 'read-also' });
            }
        },

        async promptLink() {
            const previous = editor.getAttributes('link').href ?? '';
            const url = await this.$store.dialog.prompt({ message: 'Alamat tautan (kosongkan untuk menghapus):', value: previous, placeholder: 'https://', confirmLabel: 'Simpan' });

            if (url === null) {
                return;
            }

            const chain = editor.chain().focus().extendMarkRange('link');

            return url.trim() === '' ? chain.unsetLink().run() : chain.setLink({ href: url.trim() }).run();
        },

        async promptYoutube() {
            const url = await this.$store.dialog.prompt({ message: 'Tautan video YouTube:', placeholder: 'https://www.youtube.com/watch?v=…', confirmLabel: 'Sisipkan' });

            if (url && ! editor.chain().focus().setYoutubeVideo({ src: url.trim() }).run()) {
                this.$store.dialog.alert({ message: 'Tautan YouTube tidak dikenali.' });
            }
        },

        handleArticleSelected({ id, title, url, target }) {
            const chain = editor.chain().focus();

            if (target === 'read-also') {
                return chain.insertContent({ type: 'readAlso', attrs: { articleId: id, title } }).run();
            }

            if (editor.state.selection.empty) {
                return chain.insertContent({ type: 'text', text: title, marks: [{ type: 'link', attrs: { href: url } }] }).run();
            }

            return chain.extendMarkRange('link').setLink({ href: url }).run();
        },

        async insertImage({ url, alt }) {
            const caption = (await this.$store.dialog.prompt({ message: 'Keterangan gambar (opsional):', confirmLabel: 'Sisipkan' })) ?? '';

            editor.chain().focus().insertContent({ type: 'figure', attrs: { src: url, alt: alt ?? '', caption: caption.trim() } }).run();
        },
    };
}

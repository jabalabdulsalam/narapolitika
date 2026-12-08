import { Editor, Node, mergeAttributes } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Youtube from '@tiptap/extension-youtube';

const Figure = Node.create({
    name: 'figure',
    group: 'block',
    atom: true,
    draggable: true,

    addAttributes() {
        return {
            src: { default: null },
            alt: { default: '' },
            caption: { default: '' },
        };
    },

    parseHTML() {
        return [
            {
                tag: 'figure',
                getAttrs: (element) => {
                    const image = element.querySelector('img');

                    return image
                        ? {
                              src: image.getAttribute('src'),
                              alt: image.getAttribute('alt') ?? '',
                              caption: element.querySelector('figcaption')?.textContent ?? '',
                          }
                        : false;
                },
            },
            {
                tag: 'img[src]',
                getAttrs: (element) => ({ src: element.getAttribute('src'), alt: element.getAttribute('alt') ?? '' }),
            },
        ];
    },

    renderHTML({ node }) {
        const image = ['img', mergeAttributes({ src: node.attrs.src, alt: node.attrs.alt })];

        return node.attrs.caption ? ['figure', {}, image, ['figcaption', {}, node.attrs.caption]] : ['figure', {}, image];
    },
});

// "Baca Juga" block. Stored as <aside data-article-id>; the public page replaces it with a live link.
const ReadAlso = Node.create({
    name: 'readAlso',
    group: 'block',
    atom: true,
    draggable: true,

    addAttributes() {
        return {
            articleId: { default: null },
            title: { default: '' },
        };
    },

    parseHTML() {
        return [
            {
                tag: 'aside[data-article-id]',
                getAttrs: (element) => ({
                    articleId: Number.parseInt(element.getAttribute('data-article-id'), 10) || null,
                    title: element.textContent?.trim() ?? '',
                }),
            },
        ];
    },

    renderHTML({ node }) {
        return ['aside', { 'data-article-id': node.attrs.articleId }, node.attrs.title];
    },

    addNodeView() {
        return ({ node }) => {
            const dom = document.createElement('div');
            dom.className = 'my-3 border-l-4 border-primary bg-muted/40 px-4 py-2 font-sans text-sm font-semibold';
            dom.contentEditable = 'false';

            const label = document.createElement('span');
            label.className = 'mr-1 text-muted-foreground';
            label.textContent = 'Baca Juga:';

            dom.append(label, node.attrs.title || `Artikel #${node.attrs.articleId}`);

            return { dom };
        };
    },
});

export function createEditor({ element, content, onUpdate, onTransaction }) {
    return new Editor({
        element,
        content,
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3, 4] },
                link: { openOnClick: false, autolink: true, defaultProtocol: 'https' },
            }),
            Figure,
            ReadAlso,
            Youtube.configure({ nocookie: true, modestBranding: true }),
        ],
        onUpdate,
        onTransaction,
    });
}

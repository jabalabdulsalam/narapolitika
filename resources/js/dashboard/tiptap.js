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
            Youtube.configure({ nocookie: true, modestBranding: true }),
        ],
        onUpdate,
        onTransaction,
    });
}

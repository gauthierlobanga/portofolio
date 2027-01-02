window.briefRichEditor = (initial, labels) => ({
    source: initial || '',
    notice: '',
    richSyncVersion: 0,
    syncing: false,

    init() {
        this.$watch('$wire.description', (value) => {
            const markdown = value || '';

            if (markdown === this.source) {
                return;
            }

            this.source = markdown;

            this.syncRichEditor(markdown);
        });

        this.$watch('$wire.briefRichData.content', (value) => {
            if (this.syncing) {
                return;
            }

            this.syncDescriptionFromRichEditor(value || '');
        });
    },

    updateSource(value) {
        this.source = value || '';
        this.$wire.set('description', this.source, false);
    },

    syncDescriptionFromRichEditor(html) {
        const markdown = this.contentToMarkdown(html);

        if (markdown === this.source) {
            return;
        }

        this.source = markdown;
        this.$wire.set('description', markdown, false);
    },

    contentToMarkdown(content) {
        return content && typeof content === 'object'
            ? this.documentToMarkdown(content)
            : this.htmlToMarkdown(content);
    },

    documentToMarkdown(document) {
        const renderInline = (node) => {
            if (node.type === 'text') {
                let text = String(node.text || '');

                for (const mark of node.marks || []) {
                    if (mark.type === 'bold') {
                        text = `**${text}**`;
                    } else if (mark.type === 'italic') {
                        text = `*${text}*`;
                    } else if (mark.type === 'strike') {
                        text = `~~${text}~~`;
                    } else if (mark.type === 'code') {
                        text = `\`${text.replace(/`/g, '\\`')}\``;
                    } else if (mark.type === 'link') {
                        const href = String(mark.attrs?.href || '');
                        text = /^(https?:\/\/|\/)(?!\/)/i.test(href) ? `[${text}](${href})` : text;
                    }
                }

                return text;
            }

            if (node.type === 'hardBreak') {
                return '\n';
            }

            return (node.content || []).map(renderInline).join('');
        };

        const renderBlocks = (nodes = []) => nodes.map((node) => {
            const children = node.content || [];

            if (node.type === 'paragraph') {
                return `${children.map(renderInline).join('').trim()}\n\n`;
            }

            if (node.type === 'heading') {
                const level = Math.min(6, Math.max(1, Number(node.attrs?.level || 2)));
                return `${'#'.repeat(level)} ${children.map(renderInline).join('').trim()}\n\n`;
            }

            if (node.type === 'blockquote') {
                return renderBlocks(children)
                    .trim()
                    .split('\n')
                    .map((line) => (line ? `> ${line}` : '>'))
                    .join('\n') + '\n\n';
            }

            if (node.type === 'codeBlock') {
                const code = children.map((child) => child.text || '').join('').replace(/\n+$/, '');
                const language = String(node.attrs?.language || '');
                const fence = code.includes('```') ? '````' : '```';

                return `${fence}${language}\n${code}\n${fence}\n\n`;
            }

            if (node.type === 'bulletList' || node.type === 'orderedList') {
                let number = Number(node.attrs?.start || 1);

                return children.map((item) => {
                    const itemBlocks = item.content || [];
                    const text = itemBlocks
                        .filter((child) => child.type !== 'bulletList' && child.type !== 'orderedList')
                        .map((child) => renderBlocks([child]).trim())
                        .join(' ');
                    const nested = itemBlocks
                        .filter((child) => child.type === 'bulletList' || child.type === 'orderedList')
                        .map((child) => renderBlocks([child]).trimEnd())
                        .join('\n');
                    const marker = node.type === 'orderedList' ? `${number++}.` : '-';

                    return `${marker} ${text}${nested ? `\n${nested.split('\n').map((line) => `  ${line}`).join('\n')}` : ''}`;
                }).join('\n') + '\n\n';
            }

            if (node.type === 'table') {
                const rows = children.map((row) => (row.content || []).map((cell) =>
                    (cell.content || []).map((block) => renderBlocks([block]).trim()).join(' ').replace(/\|/g, '\\|'),
                ));

                if (!rows.length) {
                    return '';
                }

                const header = rows[0];

                return [
                    `| ${header.join(' | ')} |`,
                    `| ${header.map(() => '---').join(' | ')} |`,
                    ...rows.slice(1).map((row) => `| ${header.map((_, index) => row[index] || '').join(' | ')} |`),
                ].join('\n') + '\n\n';
            }

            if (node.type === 'horizontalRule') {
                return '---\n\n';
            }

            return renderBlocks(children);
        }).join('');

        return renderBlocks(document.content || [])
            .replace(/[ \t]+\n/g, '\n')
            .replace(/\n{3,}/g, '\n\n')
            .trim();
    },

    async syncRichEditor(markdown) {
        const version = ++this.richSyncVersion;
        this.syncing = true;

        try {
            const html = markdown.trim()
                ? await this.$wire.renderBriefEditor(markdown)
                : '';

            if (version === this.richSyncVersion) {
                this.$wire.set('briefRichData.content', html || '', false);
            }
        } catch {
            this.notice = labels.renderError;
        } finally {
            if (version === this.richSyncVersion) {
                this.$nextTick(() => {
                    this.syncing = false;
                });
            }
        }
    },

    insertPrompt(label) {
        const heading = `### ${label}\n`;
        const separator = this.source.trim() ? '\n\n' : '';
        this.updateSource((this.source.trimEnd() + separator + heading).slice(0, 4000));

        this.syncRichEditor(this.source);
    },

    clearBrief() {
        this.updateSource('');
        this.notice = '';
        this.syncRichEditor('');
    },

    htmlToMarkdown(html) {
        if (!html || typeof DOMParser === 'undefined') {
            return '';
        }

        const document = new DOMParser().parseFromString(String(html), 'text/html');

        const renderNode = (node) => {
            if (node.nodeType === Node.TEXT_NODE) {
                return (node.nodeValue || '').replace(/\u00a0/g, ' ');
            }

            if (node.nodeType !== Node.ELEMENT_NODE) {
                return '';
            }

            const element = node;
            const tag = element.tagName.toLowerCase();
            const children = Array.from(element.childNodes).map(renderNode).join('');
            const content = children.trim();

            if (tag === 'br') {
                return '\n';
            }

            if (/^h[1-6]$/.test(tag)) {
                return `${'#'.repeat(Number(tag.slice(1)))} ${content}\n\n`;
            }

            if (tag === 'p' || tag === 'div') {
                return content ? `${content}\n\n` : '';
            }

            if (tag === 'strong' || tag === 'b') {
                return content ? `**${content}**` : '';
            }

            if (tag === 'em' || tag === 'i') {
                return content ? `*${content}*` : '';
            }

            if (tag === 's' || tag === 'del') {
                return content ? `~~${content}~~` : '';
            }

            if (tag === 'code' && element.parentElement?.tagName.toLowerCase() !== 'pre') {
                return content ? `\`${content.replace(/`/g, '\\`')}\`` : '';
            }

            if (tag === 'pre') {
                const code = element.querySelector('code');
                const language = Array.from(code?.classList || [])
                    .find((className) => className.startsWith('language-'))
                    ?.slice('language-'.length) || '';
                const value = (code?.textContent || element.textContent || '').replace(/\n+$/, '');
                const fence = value.includes('```') ? '````' : '```';

                return `${fence}${language}\n${value}\n${fence}\n\n`;
            }

            if (tag === 'a') {
                const href = element.getAttribute('href') || '';
                const safeHref = /^(https?:\/\/|\/)(?!\/)/i.test(href) ? href : '';

                return safeHref && content ? `[${content}](${safeHref})` : content;
            }

            if (tag === 'blockquote') {
                return content
                    .trim()
                    .split('\n')
                    .map((line) => (line ? `> ${line}` : '>'))
                    .join('\n') + '\n\n';
            }

            if (tag === 'ul' || tag === 'ol') {
                const items = Array.from(element.children)
                    .filter((child) => child.tagName.toLowerCase() === 'li')
                    .map((item, index) => {
                        const itemContent = Array.from(item.childNodes)
                            .map((child) => child.nodeType === Node.ELEMENT_NODE && ['ul', 'ol'].includes(child.tagName.toLowerCase()) ? '' : renderNode(child))
                            .join('')
                            .trim();
                        const marker = tag === 'ol' ? `${index + 1}.` : '-';
                        const nested = Array.from(item.children)
                            .filter((child) => ['ul', 'ol'].includes(child.tagName.toLowerCase()))
                            .map((child) => renderNode(child).trimEnd())
                            .join('\n');

                        return `${marker} ${itemContent}${nested ? `\n${nested.split('\n').map((line) => `  ${line}`).join('\n')}` : ''}`;
                    });

                return items.length ? `${items.join('\n')}\n\n` : '';
            }

            if (tag === 'table') {
                const rows = Array.from(element.querySelectorAll('tr')).map((row) =>
                    Array.from(row.children)
                        .filter((cell) => ['td', 'th'].includes(cell.tagName.toLowerCase()))
                        .map((cell) => renderNode(cell).trim().replace(/\|/g, '\\|')),
                );

                if (!rows.length) {
                    return '';
                }

                const header = rows[0];
                const body = rows.slice(1);
                const markdownRows = [
                    `| ${header.join(' | ')} |`,
                    `| ${header.map(() => '---').join(' | ')} |`,
                    ...body.map((row) => `| ${header.map((_, index) => row[index] || '').join(' | ')} |`),
                ];

                return `${markdownRows.join('\n')}\n\n`;
            }

            if (tag === 'hr') {
                return '---\n\n';
            }

            return children;
        };

        return Array.from(document.body.childNodes)
            .map(renderNode)
            .join('')
            .replace(/[ \t]+\n/g, '\n')
            .replace(/\n{3,}/g, '\n\n')
            .trim();
    },

    get wordCount() {
        return this.source.trim() ? this.source.trim().split(/\s+/).length : 0;
    },
});

const ACE_BASE_URL = "https://cdnjs.cloudflare.com/ajax/libs/ace/1.32.7/";
let aceLoaderPromise = null;

function configureAceEditor(ace) {
    ace.config.set("basePath", ACE_BASE_URL);
}

function loadAceMode(ace, mode) {
    const moduleName = `ace/mode/${mode}`;

    return new Promise((resolve, reject) => {
        ace.config.setModuleUrl(moduleName, `${ACE_BASE_URL}mode-${mode}.js`);
        ace.config.loadModule(moduleName, (module) => {
            const Mode = module?.Mode ?? ace.require(moduleName)?.Mode;

            if (!Mode) {
                reject(new Error(`Le mode Ace « ${mode} » n’a pas pu être chargé.`));

                return;
            }

            resolve(Mode);
        });
    });
}

function loadAceEditor() {
    if (window.ace) {
        configureAceEditor(window.ace);

        return Promise.resolve(window.ace);
    }
    if (aceLoaderPromise) return aceLoaderPromise;

    aceLoaderPromise = new Promise((resolve, reject) => {
        const script = document.createElement("script");
        script.src = `${ACE_BASE_URL}ace.js`;
        script.async = true;
        script.dataset.gaudevAce = "true";
        script.onload = () => {
            if (!window.ace) {
                aceLoaderPromise = null;
                reject(new Error("Ace Editor n’a pas pu être initialisé."));

                return;
            }

            configureAceEditor(window.ace);
            resolve(window.ace);
        };
        script.onerror = () => {
            aceLoaderPromise = null;
            reject(new Error("Le chargement d’Ace Editor a échoué."));
        };

        document.head.append(script);
    });

    return aceLoaderPromise;
}

window.loadGaudevAceEditor = window.loadGaudevAceEditor || loadAceEditor;

document.addEventListener("alpine:init", () => {
    const Alpine = window.Alpine;
    if (!Alpine) return;

    Alpine.data("submissionCodeViewer", (encodedSource) => ({
        code: "",
        editor: null,
        mode: "text",
        ready: false,
        error: false,
        copied: false,
        wrap: false,
        fullscreen: false,
        cursorLine: 1,
        cursorColumn: 1,
        resizeObserver: null,
        copyTimeout: null,
        fullscreenListener: null,

        get lineCount() {
            return this.code.length ? this.code.split(/\r\n|\r|\n/).length : 1;
        },

        get editorHeight() {
            return Math.min(640, Math.max(176, this.lineCount * 22 + 24));
        },

        get languageLabel() {
            return ({
                php: "PHP",
                javascript: "JavaScript",
                html: "HTML",
                css: "CSS",
                json: "JSON",
                sql: "SQL",
                text: "Texte",
            })[this.mode] ?? this.mode;
        },

        get fileName() {
            const extensions = {
                php: "php",
                javascript: "js",
                html: "html",
                css: "css",
                json: "json",
                sql: "sql",
                text: "txt",
            };

            return `source.${extensions[this.mode] ?? "txt"}`;
        },

        async init() {
            this.code = this.decodeSource(encodedSource);
            this.mode = this.detectMode(this.code);
            this.fullscreenListener = () => {
                this.fullscreen = document.fullscreenElement === this.$el;
                this.editor?.resize(true);
            };
            document.addEventListener("fullscreenchange", this.fullscreenListener);

            try {
                const ace = await window.loadGaudevAceEditor();

                if (!this.$el.isConnected) return;

                configureAceEditor(ace);
                const Mode = await loadAceMode(ace, this.mode);

                if (!this.$el.isConnected) return;

                this.editor = ace.edit(this.$refs.editor);
                this.editor.setTheme("ace/theme/tomorrow_night");
                this.editor.session.setMode(new Mode());
                this.editor.setValue(this.code, -1);
                this.editor.setReadOnly(true);
                this.editor.setOptions({
                    fontSize: "13px",
                    showPrintMargin: false,
                    highlightActiveLine: false,
                    highlightGutterLine: false,
                    displayIndentGuides: true,
                    showLineNumbers: true,
                    tabSize: 4,
                    useSoftTabs: true,
                    scrollPastEnd: 0.15,
                    behavioursEnabled: false,
                    wrap: this.wrap,
                });
                this.editor.session.setUseWrapMode(this.wrap);
                this.editor.renderer.setPadding(16);
                this.editor.selection.on("changeCursor", () => {
                    const position = this.editor?.getCursorPosition();

                    if (!position) return;

                    this.cursorLine = position.row + 1;
                    this.cursorColumn = position.column + 1;
                });
                this.ready = true;

                this.resizeObserver = new ResizeObserver(() => this.editor?.resize(true));
                this.resizeObserver.observe(this.$refs.editor);
                this.$nextTick(() => window.requestAnimationFrame(() => this.editor?.resize(true)));
            } catch {
                this.error = true;
            }
        },

        decodeSource(encodedSource) {
            try {
                const binary = window.atob(encodedSource);
                const bytes = Uint8Array.from(binary, (character) => character.charCodeAt(0));

                return new TextDecoder().decode(bytes);
            } catch {
                return "";
            }
        },

        detectMode(source) {
            const trimmed = source.trimStart();

            if (/<\?php|\?>|\bnamespace\s+[\w\\]+\s*;|\buse\s+[A-Z][\w\\]+\s*;|\$[A-Za-z_][\w]*/m.test(source)) return "php";
            if (/^\s*(<!doctype\s+html|<html|<\w+[\s>])/i.test(trimmed)) return "html";
            if (/^\s*[\[{]/.test(trimmed)) {
                try {
                    JSON.parse(source);

                    return "json";
                } catch {
                    // Un tableau ou objet incomplet peut aussi être du code source.
                }
            }
            if (/\b(select|insert\s+into|update\s+\w+\s+set|create\s+table|delete\s+from)\b/i.test(source)) return "sql";
            if (/\b(const|let|function|import|export)\b|=>|console\./m.test(source)) return "javascript";
            if (/^[\w.#:\[\],>+~*-]+\s*\{[^}]*:[^}]*\}/m.test(source)) return "css";

            return "text";
        },

        search() {
            this.editor?.execCommand("find");
        },

        toggleWrap() {
            this.wrap = !this.wrap;
            this.editor?.session.setUseWrapMode(this.wrap);
            this.editor?.resize(true);
        },

        async copy() {
            try {
                await navigator.clipboard.writeText(this.code);
            } catch {
                const temporaryInput = document.createElement("textarea");
                temporaryInput.value = this.code;
                temporaryInput.style.position = "fixed";
                temporaryInput.style.opacity = "0";
                document.body.append(temporaryInput);
                temporaryInput.select();
                document.execCommand("copy");
                temporaryInput.remove();
            }

            this.copied = true;
            window.clearTimeout(this.copyTimeout);
            this.copyTimeout = window.setTimeout(() => {
                this.copied = false;
            }, 1600);
        },

        async toggleFullscreen() {
            try {
                if (document.fullscreenElement === this.$el) {
                    await document.exitFullscreen();
                } else if (!document.fullscreenElement) {
                    await this.$el.requestFullscreen();
                }
            } catch {
                this.fullscreen = false;
            }
        },

        destroy() {
            this.resizeObserver?.disconnect();
            document.removeEventListener("fullscreenchange", this.fullscreenListener);
            window.clearTimeout(this.copyTimeout);
            this.editor?.destroy();
            this.editor = null;
        },
    }));

    Alpine.data("moduleProjectCodeEditor", (boundSourceCode) => ({
        sourceCode: boundSourceCode,
        editor: null,
        mode: "php",
        languages: [
            { value: "php", label: "PHP" },
            { value: "sql", label: "SQL" },
            { value: "javascript", label: "JavaScript" },
            { value: "python", label: "Python" },
            { value: "html", label: "HTML" },
            { value: "css", label: "CSS" },
            { value: "json", label: "JSON" },
            { value: "text", label: "Texte brut" },
        ],
        ready: false,
        error: false,
        resizeObserver: null,

        get languageLabel() {
            return this.languages.find((language) => language.value === this.mode)?.label ?? "PHP";
        },

        get lineCount() {
            const source = String(this.sourceCode ?? "");

            return source.length ? source.split(/\r\n|\r|\n/).length : 1;
        },

        async init() {
            this.mode = this.detectMode(String(this.sourceCode ?? ""));
            this.$watch("sourceCode", (value) => {
                const nextValue = String(value ?? "");

                if (this.editor && this.editor.getValue() !== nextValue) {
                    this.editor.setValue(nextValue, -1);
                }
            });

            try {
                const ace = await window.loadGaudevAceEditor();

                if (!this.$el.isConnected) return;

                const Mode = await loadAceMode(ace, this.mode);

                if (!this.$el.isConnected) return;

                this.editor = ace.edit(this.$refs.editor);
                this.editor.setTheme("ace/theme/tomorrow_night");
                this.editor.session.setMode(new Mode());
                this.editor.setValue(String(this.sourceCode ?? ""), -1);
                this.editor.setOptions({
                    fontSize: "13px",
                    showPrintMargin: false,
                    highlightActiveLine: true,
                    highlightGutterLine: true,
                    displayIndentGuides: true,
                    showLineNumbers: true,
                    tabSize: 4,
                    useSoftTabs: true,
                    behavioursEnabled: true,
                    wrap: false,
                });
                this.editor.renderer.setPadding(16);
                this.editor.session.on("change", () => {
                    this.sourceCode = this.editor.getValue();
                });
                this.ready = true;

                this.resizeObserver = new ResizeObserver(() => this.editor?.resize(true));
                this.resizeObserver.observe(this.$refs.editor);
                this.$nextTick(() => window.requestAnimationFrame(() => this.editor?.resize(true)));
            } catch {
                this.error = true;
            }
        },

        detectMode(source) {
            const trimmed = source.trimStart();

            if (!trimmed) return "php";
            if (/<\?php|\bnamespace\s+[\w\\]+\s*;|\$[A-Za-z_][\w]*/m.test(source)) return "php";
            if (/^\s*(<!doctype\s+html|<html|<\w+[\s>])/i.test(trimmed)) return "html";
            if (/^\s*[\[{]/.test(trimmed)) {
                try {
                    JSON.parse(source);

                    return "json";
                } catch {
                    // Un objet saisi progressivement n'est pas encore du JSON valide.
                }
            }
            if (/\b(select|insert\s+into|update\s+\w+\s+set|create\s+table|delete\s+from)\b/i.test(source)) return "sql";
            if (/\b(const|let|function|import|export)\b|=>|console\./m.test(source)) return "javascript";
            if (/^\s*(def |class |from |import )/m.test(source)) return "python";
            if (/^[\w.#:\[\],>+~*-]+\s*\{[^}]*:[^}]*\}/m.test(source)) return "css";

            return "text";
        },

        async changeMode() {
            if (!this.editor) return;

            try {
                const ace = window.ace;
                const Mode = await loadAceMode(ace, this.mode);
                this.editor.session.setMode(new Mode());
                this.editor.resize(true);
            } catch {
                this.error = true;
            }
        },

        selectLanguage(language) {
            this.mode = language;
            this.changeMode();
        },

        destroy() {
            this.resizeObserver?.disconnect();
            this.editor?.destroy();
            this.editor = null;
        },
    }));
});

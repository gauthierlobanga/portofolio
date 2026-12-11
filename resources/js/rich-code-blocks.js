const highlightJsUrl =
    "https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js";

let highlightJsPromise;

const createCopyIcon = () => {
    const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
    svg.setAttribute("viewBox", "0 0 24 24");
    svg.setAttribute("fill", "none");
    svg.setAttribute("stroke", "currentColor");
    svg.setAttribute("stroke-width", "1.8");
    svg.setAttribute("stroke-linecap", "round");
    svg.setAttribute("stroke-linejoin", "round");
    svg.setAttribute("aria-hidden", "true");

    const back = document.createElementNS("http://www.w3.org/2000/svg", "rect");
    back.setAttribute("x", "8");
    back.setAttribute("y", "8");
    back.setAttribute("width", "12");
    back.setAttribute("height", "12");
    back.setAttribute("rx", "1");

    const front = document.createElementNS("http://www.w3.org/2000/svg", "path");
    front.setAttribute("d", "M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2");

    svg.append(back, front);

    return svg;
};

const copyText = async (text) => {
    if (navigator.clipboard?.writeText) {
        try {
            await navigator.clipboard.writeText(text);

            return;
        } catch {
            // Fall back for browsers that deny clipboard access.
        }
    }

    const temporaryField = document.createElement("textarea");
    temporaryField.value = text;
    temporaryField.setAttribute("readonly", "");
    temporaryField.style.position = "fixed";
    temporaryField.style.opacity = "0";
    document.body.append(temporaryField);
    temporaryField.select();

    const copied = document.execCommand("copy");
    temporaryField.remove();

    if (!copied) {
        throw new Error("Clipboard copy failed.");
    }
};

const loadHighlightJs = () => {
    if (window.hljs?.highlightElement) {
        return Promise.resolve(window.hljs);
    }

    if (!highlightJsPromise) {
        highlightJsPromise = new Promise((resolve) => {
            const script = document.createElement("script");
            script.src = highlightJsUrl;
            script.async = true;
            script.dataset.gaudevHighlightJs = "true";
            script.addEventListener(
                "load",
                () => resolve(window.hljs?.highlightElement ? window.hljs : null),
                { once: true },
            );
            script.addEventListener("error", () => resolve(null), { once: true });
            document.head.append(script);
        });
    }

    return highlightJsPromise;
};

const languageLabelFor = (code) => {
    if (!code) {
        return "CODE";
    }

    const languageClass = [...code.classList].find((className) =>
        /^(language-|lang-)/i.test(className),
    );
    const language = languageClass?.replace(/^(language-|lang-)/i, "");

    return language ? language.replace(/[._-]/g, " ").toUpperCase() : "CODE";
};

const addCopyToolbar = (wrapper, code) => {
    if (wrapper.querySelector(".gaudev-code-block__toolbar")) {
        return;
    }

    const toolbar = document.createElement("div");
    toolbar.className = "gaudev-code-block__toolbar";

    const language = document.createElement("span");
    language.className = "gaudev-code-block__language";
    language.textContent = languageLabelFor(code);

    const button = document.createElement("button");
    button.type = "button";
    button.className = "gaudev-code-block__copy";
    button.setAttribute("aria-label", "Copier le code");
    button.setAttribute("aria-live", "polite");
    button.append(createCopyIcon());

    const label = document.createElement("span");
    label.textContent = "Copier";
    button.append(label);

    let feedbackTimeout;

    button.addEventListener("click", async () => {
        button.removeAttribute("data-copy-error");

        try {
            await copyText(code?.textContent ?? "");
            button.dataset.copied = "true";
            button.setAttribute("aria-label", "Code copié");
            label.textContent = "Copié";
        } catch {
            button.removeAttribute("data-copied");
            button.dataset.copyError = "true";
            button.setAttribute("aria-label", "Impossible de copier le code");
            label.textContent = "Échec";
        }

        window.clearTimeout(feedbackTimeout);
        feedbackTimeout = window.setTimeout(() => {
            button.removeAttribute("data-copied");
            button.removeAttribute("data-copy-error");
            button.setAttribute("aria-label", "Copier le code");
            label.textContent = "Copier";
        }, 1800);
    });

    toolbar.append(language, button);
    wrapper.prepend(toolbar);
};

const prepareCodeBlock = (pre) => {
    if (!(pre instanceof HTMLPreElement) || pre.closest(".fi-fo-rich-editor-content, .submission-code-viewer")) {
        return null;
    }

    const code = pre.querySelector("code");
    const wrapper = pre.closest(".gaudev-code-block");

    if (!wrapper) {
        const newWrapper = document.createElement("div");
        newWrapper.className = "gaudev-code-block";
        newWrapper.dataset.gaudevCodeBlock = "true";
        pre.before(newWrapper);
        newWrapper.append(pre);
        addCopyToolbar(newWrapper, code);

        return code;
    }

    addCopyToolbar(wrapper, code);

    return code;
};

const enhanceCodeBlocks = async (root = document) => {
    const blocks = [];

    if (root instanceof HTMLPreElement) {
        blocks.push(root);
    }

    root.querySelectorAll?.("pre").forEach((pre) => blocks.push(pre));

    const codeElements = blocks.map(prepareCodeBlock).filter(Boolean);
    const pendingCode = codeElements.filter(
        (code) =>
            !code.classList.contains("hljs") &&
            !code.dataset.highlighted &&
            !code.querySelector('[class*="hljs-"]'),
    );

    if (pendingCode.length === 0) {
        return;
    }

    const highlighter = window.hljs?.highlightElement ? window.hljs : await loadHighlightJs();

    if (!highlighter) {
        return;
    }

    pendingCode.forEach((code) => {
        try {
            highlighter.highlightElement(code);
        } catch {
            // Keep the source readable if a language is unsupported.
        }
    });
};

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => enhanceCodeBlocks(), { once: true });
} else {
    enhanceCodeBlocks();
}

document.addEventListener("livewire:navigated", () => enhanceCodeBlocks());
document.addEventListener("livewire:init", () => {
    window.Livewire?.hook("morphed", ({ el }) => enhanceCodeBlocks(el));
});

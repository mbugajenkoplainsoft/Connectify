const INLINE_RULES = [
    { opener: '`', closer: '`', tag: 'code', allowInnerMarkers: true },
    { opener: '**', closer: '**', tag: 'strong', allowInnerMarkers: false },
    { opener: '~~', closer: '~~', tag: 'del', allowInnerMarkers: false },
    { opener: '*', closer: '*', tag: 'em', allowInnerMarkers: false },
];

const BLOCKQUOTE_PREFIX = '> ';
const MARKER_SNIPPETS = ['**', '~~', '*', '`'];

function createTextNode(text) {
    return document.createTextNode(text);
}

function hasInnerMarkers(text) {
    return MARKER_SNIPPETS.some((marker) => text.includes(marker));
}

function findNextToken(text, startIndex) {
    for (let index = startIndex; index < text.length; index += 1) {
        for (const rule of INLINE_RULES) {
            if (text.startsWith(rule.opener, index)) {
                return { index, rule };
            }
        }
    }

    return null;
}

function buildInlineNode(rule, innerText) {
    const node = document.createElement(rule.tag);
    node.textContent = innerText;

    return node;
}

function tryBuildFormattedNode(text, tokenIndex, rule) {
    const contentStart = tokenIndex + rule.opener.length;
    const closingIndex = text.indexOf(rule.closer, contentStart);

    if (closingIndex === -1) {
        return null;
    }

    const innerText = text.slice(contentStart, closingIndex);
    if (innerText.length === 0) {
        return null;
    }

    if (!rule.allowInnerMarkers && hasInnerMarkers(innerText)) {
        return null;
    }

    return {
        node: buildInlineNode(rule, innerText),
        nextIndex: closingIndex + rule.closer.length,
    };
}

function renderInline(text) {
    const fragment = document.createDocumentFragment();
    let cursor = 0;

    while (cursor < text.length) {
        const token = findNextToken(text, cursor);

        if (!token) {
            fragment.appendChild(createTextNode(text.slice(cursor)));
            break;
        }

        if (token.index > cursor) {
            fragment.appendChild(createTextNode(text.slice(cursor, token.index)));
        }

        const renderedToken = tryBuildFormattedNode(text, token.index, token.rule);
        if (!renderedToken) {
            fragment.appendChild(createTextNode(token.rule.opener));
            cursor = token.index + token.rule.opener.length;
            continue;
        }

        fragment.appendChild(renderedToken.node);
        cursor = renderedToken.nextIndex;
    }

    return fragment;
}

function renderMessage(raw) {
    const fragment = document.createDocumentFragment();
    const lines = raw.split(/\r?\n/);

    lines.forEach((line, index) => {
        const previousLine = index > 0 ? lines[index - 1] : null;
        const isQuoteLine = line.startsWith(BLOCKQUOTE_PREFIX);
        const wasQuoteLine = previousLine?.startsWith(BLOCKQUOTE_PREFIX) ?? false;

        if (index > 0 && !isQuoteLine && !wasQuoteLine) {
            fragment.appendChild(document.createElement('br'));
        }

        if (isQuoteLine) {
            const blockquote = document.createElement('blockquote');
            blockquote.appendChild(renderInline(line.slice(BLOCKQUOTE_PREFIX.length)));
            fragment.appendChild(blockquote);

            return;
        }

        fragment.appendChild(renderInline(line));
    });

    return fragment;
}

function renderMessageElement(element) {
    const raw = element.getAttribute('data-raw') || '';
    element.replaceChildren(renderMessage(raw));
}

function renderChatMessages() {
    document.querySelectorAll('.rendered-msg').forEach((element) => {
        renderMessageElement(element);
    });
}

window.ChatMarkdown = Object.freeze({
    renderElement: renderMessageElement,
    renderMessage,
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', renderChatMessages, { once: true });
} else {
    renderChatMessages();
}

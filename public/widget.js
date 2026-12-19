/**
 * Univoice website widget loader.
 *
 * Usage:
 *   <script src="https://your-app.test/widget.js" data-token="WEBSITE_TOKEN" defer></script>
 *
 * The bubble button is injected immediately; the iframe is only created when
 * the visitor opens it, so the chat app costs nothing until it is needed.
 * Optional attributes: data-color (brand hex) and data-theme (light | dark).
 */
(function () {
    'use strict';

    var script = document.currentScript;

    if (!script) {
        return;
    }

    var token = script.getAttribute('data-token');

    if (!token) {
        console.warn('[univoice] The widget script is missing data-token.');
        return;
    }

    if (window.__univoiceWidget) {
        return;
    }

    window.__univoiceWidget = true;

    var origin = new URL(script.src, window.location.href).origin;
    var requestedColor = script.getAttribute('data-color');
    var color = '#2867e4';

    if (
        requestedColor &&
        window.CSS &&
        typeof window.CSS.supports === 'function' &&
        window.CSS.supports('color', requestedColor)
    ) {
        color = requestedColor;
    }

    var explicitTheme = script.getAttribute('data-theme');
    var themeQuery =
        typeof window.matchMedia === 'function'
            ? window.matchMedia('(prefers-color-scheme: dark)')
            : null;

    function resolvedTheme() {
        if (explicitTheme === 'light' || explicitTheme === 'dark') {
            return explicitTheme;
        }

        return themeQuery && themeQuery.matches ? 'dark' : 'light';
    }

    function buildIframeUrl() {
        return (
            origin +
            '/widget/' +
            encodeURIComponent(token) +
            '/embed?theme=' +
            resolvedTheme()
        );
    }

    var style = document.createElement('style');
    style.textContent = [
        '.univoice-bubble{position:fixed;right:20px;bottom:20px;z-index:2147483000;display:flex;align-items:center;justify-content:center;width:56px;height:56px;border:0;border-radius:999px;background:' +
            color +
            ';color:#fff;cursor:pointer;box-shadow:0 12px 32px rgba(15,23,42,.24);transition:transform .18s ease}',
        '@supports (color: contrast-color(red)){.univoice-bubble{color:contrast-color(' +
            color +
            ')}}',
        '.univoice-bubble:hover{transform:scale(1.05)}',
        '.univoice-bubble:focus-visible{outline:3px solid ' +
            color +
            ';outline-offset:3px}',
        '.univoice-bubble svg{width:26px;height:26px;fill:currentColor}',
        '.univoice-panel{position:fixed;right:20px;bottom:88px;z-index:2147483000;width:min(380px,calc(100vw - 32px));height:min(600px,calc(100vh - 120px));overflow:hidden;border-radius:16px;background:transparent;box-shadow:0 24px 60px rgba(15,23,42,.25)}',
        '.univoice-panel[hidden]{display:none}',
        '.univoice-frame{display:block;width:100%;height:100%;border:0}',
        '@media (max-width:480px){.univoice-panel{right:0;bottom:0;width:100vw;height:100dvh;border-radius:0}.univoice-bubble{right:16px;bottom:16px}}',
        '@media (prefers-reduced-motion:reduce){.univoice-bubble{transition:none}.univoice-bubble:hover{transform:none}}',
    ].join('');
    document.head.appendChild(style);

    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'univoice-bubble';
    button.setAttribute('aria-label', 'Open support chat');
    button.setAttribute('aria-expanded', 'false');
    button.innerHTML =
        '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3C6.99 3 3 6.58 3 11c0 2.4 1.24 4.55 3.2 6.01V21l3.06-1.68c.88.24 1.82.37 2.79.37 5.01 0 9-3.58 9-8s-3.99-8-9.05-8Z"/></svg>';

    var panel = document.createElement('div');
    panel.className = 'univoice-panel';
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-label', 'Support chat');
    panel.hidden = true;

    var iframe = null;
    var isOpen = false;

    function open() {
        if (!iframe) {
            iframe = document.createElement('iframe');
            iframe.src = buildIframeUrl();
            iframe.title = 'Support chat';
            iframe.className = 'univoice-frame';
            iframe.setAttribute('loading', 'lazy');
            panel.appendChild(iframe);
        }

        panel.hidden = false;
        isOpen = true;
        button.setAttribute('aria-expanded', 'true');
        button.setAttribute('aria-label', 'Close support chat');
    }

    function close() {
        panel.hidden = true;
        isOpen = false;
        button.setAttribute('aria-expanded', 'false');
        button.setAttribute('aria-label', 'Open support chat');
        button.focus();
    }

    button.addEventListener('click', function () {
        if (isOpen) {
            close();
        } else {
            open();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && isOpen) {
            close();
        }
    });

    if (themeQuery && typeof themeQuery.addEventListener === 'function') {
        themeQuery.addEventListener('change', function () {
            if (!iframe || !iframe.contentWindow) {
                return;
            }

            iframe.contentWindow.postMessage(
                { type: 'univoice:theme', theme: resolvedTheme() },
                origin,
            );
        });
    }

    document.body.appendChild(panel);
    document.body.appendChild(button);
})();

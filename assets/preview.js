(function () {
    'use strict';

    const root = document.getElementById('themedemo');

    if (!root) {
        return;
    }

    const trigger = document.getElementById('themedemo-trigger');
    const panel = document.getElementById('themedemo-panel');
    const closeButton = document.getElementById('themedemo-close');
    const resetButton = document.getElementById('themedemo-reset');
    const message = document.getElementById('themedemo-message');

    if (!trigger || !panel) {
        return;
    }

    function openPanel() {
        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
    }

    function closePanel() {
        panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
    }

    function togglePanel() {
        if (panel.hidden) {
            openPanel();
        } else {
            closePanel();
        }
    }

    function showMessage(text) {
        if (message) {
            message.textContent = text;
        }
    }

    function setLoading(loading) {
        root.classList.toggle('is-loading', loading);

        root.querySelectorAll('button').forEach(function (button) {
            button.disabled = loading;
        });
    }

    async function sendAction(action, theme) {
        setLoading(true);
        showMessage('');

        const body = new URLSearchParams();

        body.set('themedemo_action', action);

        if (theme) {
            body.set('theme', theme);
        }

        try {
            const response = await fetch(window.location.href, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: body.toString()
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || '操作失败，请稍后重试。'
                );
            }

            // showMessage(result.message || '操作成功，正在刷新页面。');

            window.location.reload();
        } catch (error) {
            showMessage(
                error.message || '请求失败，请检查网络后重试。'
            );

            setLoading(false);
        }
    }

    trigger.addEventListener('click', function (event) {
        event.stopPropagation();
        togglePanel();
    });

    if (closeButton) {
        closeButton.addEventListener('click', closePanel);
    }

    document.addEventListener('click', function (event) {
        if (
            !panel.hidden
            && !root.contains(event.target)
        ) {
            closePanel();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closePanel();
        }
    });

    root.querySelectorAll('[data-theme]').forEach(function (button) {
        button.addEventListener('click', function () {
            const theme = button.getAttribute('data-theme');

            if (theme) {
                sendAction('switch', theme);
            }
        });
    });

    if (resetButton) {
        resetButton.addEventListener('click', function () {
            sendAction('reset');
        });
    }
})();

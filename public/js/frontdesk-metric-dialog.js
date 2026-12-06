(() => {
    const dialog = document.getElementById('frontdesk-metric-dialog');
    const title = dialog?.querySelector('[data-frontdesk-metric-title]');
    const content = dialog?.querySelector('[data-frontdesk-metric-content]');
    const close = dialog?.querySelector('[data-frontdesk-metric-close]');
    if (!dialog || !title || !content || !close || typeof dialog.showModal !== 'function') return;

    let activePanel;
    let placeholder;
    let previousHidden;
    let previousRole;
    let previousLabelledby;
    let trigger;

    document.querySelectorAll('[data-frontdesk-metric-panel]').forEach(button => {
        if (button.hasAttribute('data-today-tab-shortcut')) return;
        button.addEventListener('click', () => {
            const panel = document.getElementById(button.dataset.frontdeskMetricPanel);
            if (!panel || dialog.open) return;

            placeholder = document.createComment('metric panel position');
            panel.after(placeholder);
            previousHidden = panel.hidden;
            previousRole = panel.getAttribute('role');
            previousLabelledby = panel.getAttribute('aria-labelledby');
            panel.hidden = false;
            panel.removeAttribute('role');
            panel.removeAttribute('aria-labelledby');
            content.append(panel);
            title.textContent = button.querySelector('.frontdesk-metric-label')?.textContent.trim() || button.textContent.trim();
            activePanel = panel;
            trigger = button;
            dialog.showModal();
        });
    });

    close.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => {
        if (!activePanel || !placeholder) return;
        placeholder.replaceWith(activePanel);
        activePanel.hidden = previousHidden;
        if (previousRole === null) activePanel.removeAttribute('role');
        else activePanel.setAttribute('role', previousRole);
        if (previousLabelledby === null) activePanel.removeAttribute('aria-labelledby');
        else activePanel.setAttribute('aria-labelledby', previousLabelledby);
        activePanel = undefined;
        placeholder = undefined;
        previousRole = undefined;
        previousLabelledby = undefined;
        trigger?.focus({ preventScroll: true });
    });
})();

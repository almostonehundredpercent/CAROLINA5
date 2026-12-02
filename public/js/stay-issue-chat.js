(() => {
    const root = document.querySelector('[data-stay-issue-chat]');
    if (!root) return;

    const toggle = root.querySelector('[data-stay-chat-toggle]');
    const close = root.querySelector('[data-stay-chat-close]');
    const panel = root.querySelector('[data-stay-chat-panel]');
    const messages = root.querySelector('[data-stay-chat-messages]');
    const form = root.querySelector('[data-stay-chat-form]');
    const status = root.querySelector('[data-stay-chat-status]');
    const field = form?.querySelector('textarea[name="message"]');
    const send = form?.querySelector('button[type="submit"]');
    if (!toggle || !panel || !messages || !form || !status || !field || !send) return;

    let lastId = Number(root.dataset.lastId || 0);
    let polling = false;

    const appendMessage = (message) => {
        if (!message?.id || Number(message.id) <= lastId) return;
        root.querySelector('[data-stay-chat-empty]')?.remove();
        const item = document.createElement('article');
        item.className = `stay-help-chat-message ${message.sender_type === 'guest' ? 'is-guest' : 'is-staff'}`;
        const sender = document.createElement('small');
        sender.textContent = message.sender_type === 'guest' ? 'You' : 'Front desk';
        const body = document.createElement('p');
        body.textContent = message.message || '';
        const time = document.createElement('time');
        time.textContent = message.created_at || '';
        item.append(sender, body, time);
        messages.append(item);
        messages.scrollTop = messages.scrollHeight;
        lastId = Number(message.id);
    };

    const disableChat = (message) => {
        field.disabled = true;
        send.disabled = true;
        status.textContent = message || 'Guest help chat is available only during an active stay.';
    };

    toggle.addEventListener('click', () => {
        panel.hidden = !panel.hidden;
        toggle.setAttribute('aria-expanded', String(!panel.hidden));
        if (!panel.hidden) field.focus();
    });
    close?.addEventListener('click', () => {
        panel.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const message = field.value.trim();
        if (!message) return;
        send.disabled = true;
        status.textContent = 'Sending…';
        try {
            const token = form.querySelector('input[name="_token"]')?.value || '';
            const response = await fetch(root.dataset.sendUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: new URLSearchParams(new FormData(form)),
            });
            const data = await response.json().catch(() => ({}));
            if (response.status === 403) {
                disableChat(data.message);
                return;
            }
            if (!response.ok || !data.message) throw new Error(data.message || 'Message could not be sent.');
            appendMessage(data.message);
            field.value = '';
            status.textContent = 'Message sent to the front desk.';
        } catch (error) {
            status.textContent = error.message || 'Message could not be sent. Please try again.';
        } finally {
            send.disabled = field.disabled;
        }
    });

    const poll = async () => {
        if (polling || !root.dataset.pollUrl) return;
        polling = true;
        try {
            const url = new URL(root.dataset.pollUrl, window.location.href);
            url.searchParams.set('after_id', String(lastId));
            const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' } });
            if (response.status === 403) {
                status.textContent = 'Chat updates could not be refreshed. Your draft is safe; you can still send a message.';
                return;
            }
            if (!response.ok) {
                status.textContent = 'Messages could not be refreshed. Your draft is safe; you can still send a message.';
                return;
            }
            const data = await response.json();
            (data.messages || []).forEach(appendMessage);
        } catch (_) {
            // A later poll will retry if the guest's connection is interrupted.
        } finally {
            polling = false;
        }
    };

    window.setInterval(poll, 12000);
})();

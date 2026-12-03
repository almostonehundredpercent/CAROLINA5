(() => {
    const config = document.querySelector('[data-guest-issue-center]');
    const dialog = document.getElementById('frontdesk-guest-issues-dialog');
    if (!config || !dialog || typeof dialog.showModal !== 'function') return;

    const list = dialog.querySelector('[data-guest-issue-thread-list]');
    const title = dialog.querySelector('[data-guest-issue-thread-title]');
    const meta = dialog.querySelector('[data-guest-issue-thread-meta]');
    const suggestion = dialog.querySelector('[data-guest-issue-suggestion]');
    const messages = dialog.querySelector('[data-guest-issue-messages]');
    const replyForm = dialog.querySelector('[data-guest-issue-reply]');
    const replyField = replyForm.querySelector('textarea[name="message"]');
    const closeThread = dialog.querySelector('[data-guest-issue-close-thread]');
    const count = document.querySelector('[data-guest-issue-open-count]');
    const toast = document.querySelector('[data-guest-issue-toast]');
    const csrf = dialog.querySelector('input[name="_token"]')?.value || '';
    const canCreateWorkOrders = config.dataset.canCreateWorkOrders === 'true';
    let threads = [];
    let selectedId = null;
    let latestId = Number(config.dataset.initialLatestId || 0);
    let polling = false;
    let lastTrigger = null;

    const updateOpenCount = (value) => {
        if (count && Number.isFinite(Number(value))) count.textContent = String(value);
    };

    const request = async (url, options = {}) => {
        const response = await fetch(url, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, ...(options.headers || {}) },
            ...options,
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.message || 'The guest chat could not be loaded.');
        return data;
    };

    const selectedThread = () => threads.find(thread => Number(thread.id) === Number(selectedId));

    const threadListUrl = (threadId) => {
        const url = new URL(config.dataset.indexUrl, window.location.href);
        if (threadId) url.searchParams.set('thread', threadId);
        return url;
    };

    const renderList = () => {
        dialog.dataset.chatLayout = threads.length ? 'active' : 'compact';
        list.replaceChildren();
        if (!threads.length) {
            const empty = document.createElement('p');
            empty.className = 'frontdesk-empty';
            const heading = document.createElement('strong');
            heading.textContent = 'No open guest chats';
            const description = document.createElement('span');
            description.textContent = 'New messages from active stays will appear here.';
            empty.append(heading, description);
            list.append(empty);
            return;
        }
        threads.forEach(thread => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `frontdesk-guest-issue-thread-choice${Number(thread.id) === Number(selectedId) ? ' is-selected' : ''}`;
            const room = document.createElement('strong');
            room.textContent = `${thread.room} · ${thread.guest}`;
            const last = (thread.messages || []).at(-1);
            const excerpt = document.createElement('span');
            excerpt.textContent = last?.message || 'New guest chat';
            button.append(room, excerpt);
            if (thread.unread_count > 0) {
                const badge = document.createElement('b');
                badge.className = 'frontdesk-guest-issue-unread';
                badge.textContent = String(thread.unread_count);
                button.append(badge);
            }
            button.addEventListener('click', () => selectThread(thread.id));
            list.append(button);
        });
    };

    const renderMessages = (thread) => {
        messages.replaceChildren();
        (thread?.messages || []).forEach(message => {
            const item = document.createElement('article');
            item.className = `frontdesk-guest-issue-message ${message.sender_type === 'guest' ? 'is-guest' : 'is-staff'}`;
            const sender = document.createElement('small');
            sender.textContent = message.sender_type === 'guest' ? thread.guest : (message.sender || 'Front desk');
            const body = document.createElement('p');
            body.textContent = message.message || '';
            const time = document.createElement('time');
            time.textContent = message.created_at || '';
            item.append(sender, body, time);
            if (message.sender_type === 'guest' && message.work_order_id) {
                const orderLink = document.createElement('a');
                orderLink.className = 'frontdesk-guest-issue-work-order-link';
                orderLink.href = config.dataset.workOrdersUrl;
                orderLink.textContent = `Work order #${message.work_order_id} · Open Room Operations`;
                item.append(orderLink);
            } else if (message.sender_type === 'guest' && canCreateWorkOrders) {
                const orderForm = document.createElement('form');
                orderForm.className = 'frontdesk-guest-issue-work-order-form';
                orderForm.dataset.guestWorkOrder = '';
                const priority = document.createElement('select');
                priority.name = 'priority';
                priority.setAttribute('aria-label', 'Work order priority');
                [['normal', 'Normal'], ['high', 'High'], ['urgent', 'Urgent'], ['low', 'Low']].forEach(([value, label]) => {
                    const option = document.createElement('option');
                    option.value = value;
                    option.textContent = label;
                    priority.append(option);
                });
                const messageId = document.createElement('input');
                messageId.type = 'hidden';
                messageId.name = 'message_id';
                messageId.value = String(message.id);
                const create = document.createElement('button');
                create.type = 'submit';
                create.className = 'frontdesk-carol-button';
                create.textContent = 'Create work order';
                const status = document.createElement('span');
                status.className = 'frontdesk-guest-issue-work-order-status';
                status.dataset.workOrderStatus = '';
                status.setAttribute('role', 'status');
                orderForm.append(priority, messageId, create, status);
                item.append(orderForm);
            }
            messages.append(item);
        });
        messages.scrollTop = messages.scrollHeight;
    };

    const selectThread = async (id) => {
        if (selectedId !== Number(id) && replyField) replyField.value = '';
        selectedId = Number(id);
        const thread = selectedThread();
        if (!thread) return;
        title.textContent = `Guest issue · ${thread.room}`;
        meta.textContent = `${thread.guest}${thread.reference ? ` · ${thread.reference}` : ''}`;
        suggestion.textContent = `CAROL suggests: ${thread.suggestion}`;
        suggestion.hidden = false;
        replyForm.hidden = false;
        closeThread.hidden = false;
        renderMessages(thread);
        renderList();
        try {
            const data = await request(`${config.dataset.indexUrl}/${thread.id}/read`, { method: 'POST' });
            if (!dialog.open || selectedId !== Number(thread.id)) return;
            const current = selectedThread();
            if (current) current.unread_count = 0;
            updateOpenCount(data.unread_count ?? 0);
            renderList();
        } catch (_) {
            // Keep the conversation visible; the next poll will update unread counts.
        }
        if (dialog.open && selectedId === Number(thread.id)) replyField?.focus({ preventScroll: true });
    };

    const clearSelection = (hint = 'Choose a guest chat to review its messages.') => {
        selectedId = null;
        if (replyField) replyField.value = '';
        title.textContent = 'Select a guest chat';
        meta.textContent = '';
        suggestion.hidden = true;
        const message = document.createElement('p');
        message.className = 'frontdesk-empty';
        message.textContent = hint;
        messages.replaceChildren(message);
        replyForm.hidden = true;
        closeThread.hidden = true;
    };

    const loadThreads = async (targetId = null) => {
        const requestedThread = targetId ?? selectedId;
        if (targetId && Number(targetId) !== selectedId) clearSelection('Loading the selected guest chat…');
        replyForm.hidden = true;
        closeThread.hidden = true;
        if (!threads.length) dialog.dataset.chatLayout = 'compact';
        list.innerHTML = '<p class="frontdesk-empty">Loading guest chats…</p>';
        try {
            const data = await request(threadListUrl(requestedThread));
            if (!dialog.open) return;
            threads = data.threads || [];
            updateOpenCount(data.unread_count ?? 0);
            if (!threads.some(thread => Number(thread.id) === Number(selectedId))) selectedId = null;
            renderList();
            const chosen = targetId ?? selectedId ?? threads[0]?.id;
            if (chosen && threads.some(thread => Number(thread.id) === Number(chosen))) await selectThread(chosen);
            else clearSelection(targetId ? 'This guest chat is no longer open.' : undefined);
        } catch (error) {
            dialog.dataset.chatLayout = 'compact';
            list.innerHTML = '';
            const failure = document.createElement('p');
            failure.className = 'frontdesk-empty';
            failure.textContent = error.message;
            list.append(failure);
        }
    };

    const openDialog = async (threadId = null, trigger = null) => {
        lastTrigger = trigger || document.querySelector('.frontdesk-guest-issue-row');
        if (!dialog.open) dialog.showModal();
        await loadThreads(threadId);
    };

    document.addEventListener('click', event => {
        if (!(event.target instanceof Element)) return;
        const button = event.target.closest('[data-guest-issues-open]');
        if (button) openDialog(button.dataset.guestIssuesThread || null, button);
    });
    dialog.querySelector('[data-guest-issues-close]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
    dialog.addEventListener('close', () => lastTrigger?.focus({ preventScroll: true }));

    replyForm.addEventListener('submit', async event => {
        event.preventDefault();
        const thread = selectedThread();
        const submit = replyForm.querySelector('button[type="submit"]');
        if (!thread || !replyField?.value.trim() || !submit) return;
        const draft = replyField.value;
        submit.disabled = true;
        try {
            const data = await request(`${config.dataset.indexUrl}/${thread.id}/messages`, { method: 'POST', body: new FormData(replyForm) });
            updateOpenCount(data.unread_count ?? 0);
            const updated = threads.find(item => Number(item.id) === Number(thread.id));
            if (updated && !updated.messages.some(message => message.id === data.message.id)) updated.messages.push(data.message);
            if (updated) updated.unread_count = 0;
            if (selectedId === Number(thread.id)) {
                if (replyField.value === draft) replyField.value = '';
                if (updated) renderMessages(updated);
            }
            renderList();
        } catch (error) {
            window.alert(error.message);
        } finally {
            submit.disabled = false;
        }
    });

    messages.addEventListener('submit', async event => {
        const form = event.target.closest('form[data-guest-work-order]');
        if (!form) return;
        event.preventDefault();
        const thread = selectedThread();
        const submit = form.querySelector('button[type="submit"]');
        const status = form.querySelector('[data-work-order-status]');
        const messageId = Number(form.querySelector('[name="message_id"]')?.value);
        if (!thread || !messageId || !submit) return;
        submit.disabled = true;
        if (status) status.textContent = 'Creating…';
        try {
            const data = await request(`${config.dataset.indexUrl}/${thread.id}/work-orders`, {
                method: 'POST',
                body: new FormData(form),
            });
            const message = thread.messages.find(item => Number(item.id) === messageId);
            if (message) message.work_order_id = data.work_order_id;
            renderMessages(thread);
        } catch (error) {
            if (status) status.textContent = error.message;
            submit.disabled = false;
        }
    });

    closeThread.addEventListener('click', async () => {
        const thread = selectedThread();
        if (!thread) return;
        closeThread.disabled = true;
        try {
            const data = await request(`${config.dataset.indexUrl}/${thread.id}/close`, { method: 'POST', body: new FormData(replyForm) });
            threads = threads.filter(item => Number(item.id) !== Number(thread.id));
            selectedId = null;
            updateOpenCount(data.unread_count ?? 0);
            renderList();
            await loadThreads();
        } catch (error) {
            window.alert(error.message);
        } finally {
            closeThread.disabled = false;
        }
    });

    const addRecentActivity = (latest) => {
        const section = document.querySelector('[data-frontdesk-recent-activity]');
        if (!section) return;
        const old = section.querySelector('[data-live-guest-issue-activity]');
        old?.remove();
        const row = document.createElement('div');
        row.className = 'frontdesk-activity-row';
        row.dataset.liveGuestIssueActivity = '';
        const dot = document.createElement('span');
        dot.className = 'frontdesk-activity-dot';
        dot.setAttribute('aria-hidden', 'true');
        const content = document.createElement('div');
        const strong = document.createElement('strong');
        strong.textContent = `Guest report · ${latest.room}`;
        const small = document.createElement('small');
        small.textContent = latest.message;
        content.append(strong, small);
        row.append(dot, content);
        section.insertBefore(row, section.children[1] || null);
    };

    const showToast = latest => {
        if (!toast || !latest) return;
        toast.textContent = `New guest issue · ${latest.room} · ${latest.guest}. Open report`;
        toast.dataset.threadId = String(latest.thread_id);
        toast.hidden = false;
        addRecentActivity(latest);
    };

    toast?.addEventListener('click', () => {
        const threadId = Number(toast.dataset.threadId);
        toast.hidden = true;
        openDialog(threadId, document.querySelector('.frontdesk-guest-issue-row'));
    });

    const poll = async () => {
        if (polling) return;
        polling = true;
        try {
            const data = await request(config.dataset.summaryUrl);
            updateOpenCount(data.unread_count ?? 0);
            const currentLatestId = Number(data.latest?.id || 0);
            if (currentLatestId > latestId) showToast(data.latest);
            latestId = Math.max(latestId, currentLatestId);
            if (dialog.open && selectedId) {
                const threadId = selectedId;
                const refreshed = await request(threadListUrl(threadId));
                if (!dialog.open || selectedId !== threadId) return;
                threads = refreshed.threads || [];
                updateOpenCount(refreshed.unread_count ?? data.unread_count ?? 0);
                const current = selectedThread();
                if (!current) {
                    clearSelection('This guest chat is no longer open.');
                    renderList();
                } else {
                    renderList();
                    renderMessages(current);
                    if (current.unread_count > 0) {
                        const read = await request(`${config.dataset.indexUrl}/${threadId}/read`, { method: 'POST' });
                        if (!dialog.open || selectedId !== threadId) return;
                        current.unread_count = 0;
                        updateOpenCount(read.unread_count ?? 0);
                        renderList();
                    }
                }
            }
        } catch (_) {
            // Retry on the next interval while the Today page remains open.
        } finally {
            polling = false;
        }
    };

    window.setInterval(poll, 12000);
})();

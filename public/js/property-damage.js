(() => {
    const form = document.querySelector('.damage-entry');
    document.querySelectorAll('[data-decision]').forEach(panel => {
        panel.addEventListener('submit', event => {
            if (['dispose','replace'].includes(panel.elements.action?.value)
                && !confirm('Permanently dispose of ' + panel.elements.quantity.value + ' unit(s)? This cannot be undone.')) event.preventDefault();
        });
    });
    const report = new URLSearchParams(location.search).get('report');
    const modal = document.querySelector('[data-decision-error]')?.closest('dialog') || document.getElementById('report-' + report);
    modal?.showModal();
    document.querySelectorAll('[data-report-dialog]').forEach(button => {
        button.onclick = () => document.getElementById(button.dataset.reportDialog).showModal();
    });
    document.querySelectorAll('[data-close-report]').forEach(button => {
        button.onclick = () => button.closest('dialog').close();
    });
    const picker = document.getElementById('damage-source');
    picker.addEventListener('change', () => {
        if (form) form.hidden = picker.value !== (new URLSearchParams(location.search).get('pick') || '');
    });
    if (!form) return;
    const room = form.elements.room_id;
    const item = form.elements.item;
    const items = JSON.parse(document.getElementById('damage-room-items').textContent);
    const list = document.getElementById('damage-items');
    const photo = form.elements.photo;
    const preview = form.querySelector('.damage-photo-preview');
    const image = preview.querySelector('img');
    let previewUrl;

    function showRoomItems() {
        if (!list) return;
        list.replaceChildren(...(items[room.value] ?? []).map(name => new Option(name)));
    }

    function showPhoto() {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = photo.files.length ? URL.createObjectURL(photo.files[0]) : undefined;
        preview.hidden = !previewUrl;
        if (previewUrl) image.src = previewUrl;
        else image.removeAttribute('src');
    }

    room?.addEventListener('change', () => {
        item.value = '';
        showRoomItems();
    });
    photo.addEventListener('change', showPhoto);
    const dropzone = photo.closest('label');
    dropzone.addEventListener('dragover', event => event.preventDefault());
    dropzone.addEventListener('drop', event => {
        event.preventDefault();
        const file = event.dataTransfer.files[0];
        if (!file) return;
        const selection = new DataTransfer();
        selection.items.add(file);
        photo.files = selection.files;
        showPhoto();
    });
    document.querySelector('[data-damage-focus]')?.addEventListener('click', event => {
        event.preventDefault();
        const target = document.getElementById('damage-source');
        target.focus({ preventScroll: true });
        target.scrollIntoView({ block: 'center' });
    });
    preview.querySelector('button').addEventListener('click', () => {
        photo.value = '';
        showPhoto();
        photo.focus();
    });
    form.addEventListener('reset', () => requestAnimationFrame(() => {
        showRoomItems();
        showPhoto();
    }));

    document.querySelectorAll('select[name="inventory_action"]').forEach(select => {
        select.addEventListener('change', () => {
            const matchingStatus = { repair: 'repair', restore: 'repaired', replace: 'replaced' }[select.value];
            if (matchingStatus) select.form.elements.status.value = matchingStatus;
        });
    });
    showRoomItems();
})();

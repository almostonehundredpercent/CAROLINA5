(() => {
    const strip = document.querySelector('[data-work-kind-tabs]');
    if (!strip) return;
    const form = strip.closest('form');
    const tabs = [...strip.querySelectorAll('[role="tab"]')];
    const panel = form.querySelector('#work-kind-panel');
    const radios = [...form.querySelectorAll('[name="kind"]')];
    const rooms = [...form.querySelectorAll('.ops-card-picker [name="room_id"]')];
    const clear = form.querySelector('[data-clear-room]');
    const selection = form.querySelector('[data-room-selection]');

    function activate(tab) {
        const radio = radios.find(input => input.value === tab.dataset.workKind);
        if (!radio.checked) radio.click();
        for (const item of tabs) {
            item.setAttribute('aria-selected', String(item === tab));
            item.tabIndex = item === tab ? 0 : -1;
        }
        panel.setAttribute('aria-labelledby', tab.id);
    }
    strip.addEventListener('click', event => {
        const tab = event.target.closest('[role="tab"]');
        if (tab) activate(tab);
    });
    strip.addEventListener('keydown', event => {
        const index = tabs.indexOf(event.target);
        if (index < 0) return;
        const next = {
            ArrowLeft: (index - 1 + tabs.length) % tabs.length,
            ArrowRight: (index + 1) % tabs.length,
            Home: 0,
            End: tabs.length - 1,
        }[event.key];
        if (next === undefined) return;
        event.preventDefault();
        activate(tabs[next]);
        tabs[next].focus();
    });
    function syncRoom() {
        const selected = rooms.find(room => room.checked);
        selection.textContent = selected
            ? 'Selected: ' + selected.closest('label').querySelector('.ops-room-bottom').textContent.trim()
            : 'No room selected';
        clear.hidden = !selected;
    }
    for (const room of rooms) {
        room.addEventListener('change', syncRoom);
        room.addEventListener('keydown', event => {
            if (event.key === 'Enter') {
                event.preventDefault();
                room.click();
                return;
            }
            const rowLength = getComputedStyle(room.closest('.ops-room-grid')).gridTemplateColumns.split(' ').length;
            const direction = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -rowLength, ArrowDown: rowLength }[event.key];
            if (!direction) return;
            event.preventDefault();
            for (let index = rooms.indexOf(room) + direction; index >= 0 && index < rooms.length; index += direction) {
                if (rooms[index].disabled) continue;
                rooms[index].focus();
                break;
            }
        });
    }
    clear.addEventListener('click', () => {
        const room = rooms.find(input => input.checked);
        if (!room) return;
        room.checked = false;
        room.dispatchEvent(new Event('change', { bubbles: true }));
        room.focus();
    });
    form.addEventListener('reset', () => requestAnimationFrame(() => {
        const checked = radios.find(radio => radio.checked);
        const current = tabs.find(tab => tab.dataset.workKind === checked?.value);
        if (current) activate(current);
        syncRoom();
    }));
    syncRoom();
})();

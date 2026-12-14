document.querySelectorAll('.missing-log-filters select, [data-resolution-status]').forEach(select => {
    const wrapper = document.createElement('div');
    wrapper.className = 'missing-filter-picker';
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'select';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    const caption = select.labels[0].firstChild.textContent.trim();
    const list = document.createElement('div');
    list.className = 'missing-filter-menu';
    list.id = 'missing-filter-' + (select.id || select.name);
    list.hidden = true;
    list.setAttribute('role', 'listbox');
    list.setAttribute('aria-label', caption);
    trigger.setAttribute('aria-controls', list.id);
    const options = Array.from(select.options, option => {
        const button = document.createElement('button');
        button.type = 'button';
        button.tabIndex = -1;
        button.textContent = option.text;
        button.setAttribute('role', 'option');
        button.addEventListener('click', () => {
            select.value = option.value;
            update();
            close(true);
        });
        list.append(button);
        return button;
    });
    function update() {
        trigger.textContent = select.selectedOptions[0].text;
        trigger.setAttribute('aria-label', caption + ': ' + trigger.textContent);
        options.forEach((button, index) => button.setAttribute('aria-selected', String(index === select.selectedIndex)));
    }
    function close(returnFocus = false) {
        list.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        if (returnFocus) trigger.focus();
    }
    function open() {
        list.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        options[select.selectedIndex].focus();
    }
    trigger.addEventListener('click', () => list.hidden ? open() : close());
    wrapper.addEventListener('keydown', event => {
        const index = options.indexOf(document.activeElement);
        if (event.key === 'Escape' && !list.hidden) {
            event.preventDefault();
            event.stopPropagation();
            close(true);
        } else if (['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
            event.preventDefault();
            if (list.hidden) return open();
            const next = event.key === 'Home' ? 0 : event.key === 'End' ? options.length - 1 : index + (event.key === 'ArrowDown' ? 1 : -1);
            options[Math.max(0, Math.min(next, options.length - 1))].focus();
        }
    });
    wrapper.addEventListener('focusout', event => { if (!wrapper.contains(event.relatedTarget)) close(); });
    document.addEventListener('pointerdown', event => { if (!wrapper.contains(event.target)) close(); });
    update();
    select.after(wrapper);
    wrapper.append(trigger, list);
    select.hidden = true;
});

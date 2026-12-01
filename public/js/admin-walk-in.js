(() => {
    const form = document.getElementById('walkin-form');
    const pricingDataNode = document.getElementById('walkin-pricing-data');
    if (!form || !pricingDataNode) return;

    const pricingData = JSON.parse(pricingDataNode.textContent || '{}');
    const roomInput = document.getElementById('walkin-room');
    const roomTrigger = document.getElementById('walkin-room-trigger');
    const roomTriggerCopy = document.getElementById('walkin-room-trigger-copy');
    const roomPanel = document.getElementById('walkin-room-options');
    const roomButtons = Array.from(document.querySelectorAll('[data-room-option]'));
    const roomSummary = document.getElementById('walkin-room-summary');
    const packageSection = document.getElementById('walkin-package-section');
    const guestSection = document.getElementById('walkin-guest-section');
    const arrivalSection = document.getElementById('walkin-arrival-section');
    const finishSection = document.getElementById('walkin-finish-section');
    const packageCopy = document.getElementById('walkin-package-copy');
    const packageGrid = document.getElementById('walkin-package-grid');
    const hoursInput = document.getElementById('walkin-hours');
    const coolingInput = document.getElementById('walkin-cooling');
    const guestsInput = document.getElementById('walkin-guests');
    const guestOptions = document.getElementById('walkin-guest-options');
    const capacityCopy = document.getElementById('walkin-capacity-copy');
    const checkInDate = document.getElementById('walkin-check-in');
    const checkInTime = document.getElementById('walkin-check-in-time');
    const dateTrigger = document.getElementById('walkin-date-trigger');
    const dateCopy = document.getElementById('walkin-date-copy');
    const calendar = document.getElementById('walkin-calendar');
    const calendarMonth = document.getElementById('walkin-calendar-month');
    const calendarDays = document.getElementById('walkin-calendar-days');
    const calendarPrevious = document.getElementById('walkin-calendar-prev');
    const calendarNext = document.getElementById('walkin-calendar-next');
    const calendarToday = document.getElementById('walkin-calendar-today');
    const timeTrigger = document.getElementById('walkin-time-trigger');
    const timeCopy = document.getElementById('walkin-time-copy');
    const timeOptions = document.getElementById('walkin-time-options');
    const checkoutOutput = document.getElementById('walkin-checkout');
    const totalOutput = document.getElementById('walkin-total');
    const totalCopy = document.getElementById('walkin-total-copy');
    const promoInput = document.getElementById('walkin-promo-code');
    const promoButton = document.getElementById('walkin-apply-promo');
    const promoMessage = document.getElementById('walkin-promo-message');
    const selectionError = document.getElementById('walkin-selection-error');

    const initialRoomId = roomInput.value;
    const initialHours = hoursInput.value;
    const initialCooling = coolingInput.value;
    const initialGuests = guestsInput.value;
    const [nowDatePart, nowTimePart = '00:00'] = String(pricingData.now || '').split(' ');
    const propertyNow = parseDate(nowDatePart || pricingData.today);
    const [propertyNowHour, propertyNowMinute = '00'] = nowTimePart.split(':');
    propertyNow.setHours(Number(propertyNowHour) || 0, Number(propertyNowMinute) || 0, 0, 0);
    const today = parseDate(pricingData.today);
    let calendarCursor = new Date(today.getFullYear(), today.getMonth(), 1);
    let selectedRoom = null;
    let selectedPackage = null;
    let roomCapacity = 0;
    let promoRequest = null;

    const money = amount => `₱${new Intl.NumberFormat('en-PH', { maximumFractionDigits: 2 }).format(amount)}`;

    function parseDate(value) {
        const [year, month, day] = String(value || '').split('-').map(Number);
        return new Date(year || todayYearFallback(), (month || 1) - 1, day || 1);
    }

    function todayYearFallback() {
        return new Date().getFullYear();
    }

    function toIsoDate(date) {
        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    }

    function formatLongDate(value) {
        if (!value) return 'Choose a date';
        return parseDate(value).toLocaleDateString('en-PH', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
    }

    function closePanels(except = null) {
        [[roomPanel, roomTrigger], [calendar, dateTrigger], [timeOptions, timeTrigger]].forEach(([panel, trigger]) => {
            if (panel !== except) {
                panel.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    }

    function updateSummary(promo = null) {
        if (!promo) {
            promoRequest?.abort();
            promoRequest = null;
            promoButton.disabled = false;
            promoMessage.textContent = promoInput.value.trim() ? 'Tap Apply to preview the discount.' : '';
        }

        if (!selectedPackage || !guestsInput.value || !checkInDate.value || !checkInTime.value) {
            finishSection.hidden = true;
            return;
        }

        const guestCount = Number.parseInt(guestsInput.value, 10);
        const extraGuests = Math.max(0, guestCount - 2);
        const extraGuestRate = Number(pricingData.extraGuestRate || 0);
        const total = selectedPackage.rate + extraGuests * extraGuestRate;
        totalOutput.textContent = money(promo?.total ?? total);
        if (promo) {
            totalCopy.textContent = `${money(promo.original)} before promo.`;
        } else {
            totalCopy.textContent = extraGuests
                ? `${money(selectedPackage.rate)} package + ${extraGuests} extra guest${extraGuests === 1 ? '' : 's'} at ${money(extraGuestRate)} each.`
                : 'The selected package includes up to 2 guests.';
        }

        const [year, month, day] = checkInDate.value.split('-').map(Number);
        const [hour, minute] = checkInTime.value.split(':').map(Number);
        const checkIn = new Date(year, month - 1, day, hour, minute, 0, 0);
        const checkOut = new Date(checkIn);
        if (Number(selectedPackage.hours) === 720) {
            const originalDay = checkOut.getDate();
            checkOut.setDate(1);
            checkOut.setMonth(checkOut.getMonth() + 1);
            const lastDay = new Date(checkOut.getFullYear(), checkOut.getMonth() + 1, 0).getDate();
            checkOut.setDate(Math.min(originalDay, lastDay));
        } else {
            checkOut.setTime(checkOut.getTime() + Number(selectedPackage.hours) * 60 * 60 * 1000);
        }

        const date = checkOut.toLocaleDateString('en-PH', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
        const time = checkOut.toLocaleTimeString('en-PH', { hour: 'numeric', minute: '2-digit' });
        checkoutOutput.textContent = `${date} · ${time}`;
        finishSection.hidden = false;
    }

    async function applyPromo() {
        const code = promoInput.value.trim().toUpperCase();
        promoInput.value = code;
        updateSummary();
        if (!code) {
            promoMessage.textContent = 'Enter a promo code first.';
            promoInput.focus();
            return;
        }

        const request = new AbortController();
        promoRequest = request;
        const timeout = window.setTimeout(() => request.abort(), 12000);
        promoButton.disabled = true;
        promoMessage.textContent = 'Checking promo…';

        try {
            const response = await fetch(selectedRoom.promoQuoteUrl, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new URLSearchParams({
                    _token: form.elements._token.value,
                    booking_type: form.elements.booking_type.value,
                    promo_code: code,
                    hours: hoursInput.value,
                    cooling_type: coolingInput.value,
                    guests: guestsInput.value,
                    check_in: checkInDate.value,
                }),
                signal: request.signal,
            });
            const quote = await response.json().catch(() => ({}));
            if (promoRequest !== request) return;
            if (!response.ok || !Number.isFinite(quote.total)) {
                promoMessage.textContent = quote.errors?.promo_code?.[0] || 'Could not check this promo. Try again.';
                return;
            }
            updateSummary(quote);
            promoMessage.textContent = quote.message;
        } catch {
            if (promoRequest === request) promoMessage.textContent = 'Could not check this promo. Try again.';
        } finally {
            window.clearTimeout(timeout);
            if (promoRequest === request) {
                promoRequest = null;
                promoButton.disabled = false;
            }
        }
    }

    function selectGuestCount(count, button) {
        guestsInput.value = String(count);
        guestOptions.querySelectorAll('[data-guest-count]').forEach(option => {
            const isSelected = option === button;
            option.classList.toggle('is-selected', isSelected);
            option.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
        });
        selectionError.hidden = true;
        updateSummary();
    }

    function renderGuestOptions(restoreCount = '') {
        guestOptions.replaceChildren();
        guestsInput.value = '';
        for (let count = 1; count <= roomCapacity; count += 1) {
            const button = document.createElement('button');
            button.className = 'walkin-guest-option';
            button.type = 'button';
            button.dataset.guestCount = String(count);
            button.textContent = `${count} ${count === 1 ? 'guest' : 'guests'}`;
            button.setAttribute('aria-pressed', 'false');
            button.addEventListener('click', () => selectGuestCount(count, button));
            guestOptions.append(button);
            if (String(count) === String(restoreCount)) selectGuestCount(count, button);
        }
        capacityCopy.textContent = `Select up to ${roomCapacity} guests. Extra guests are ₱${Number(pricingData.extraGuestRate || 0)} each after the first 2.`;
    }

    function selectPackage(packageOption, button) {
        selectedPackage = packageOption;
        hoursInput.value = String(packageOption.hours);
        coolingInput.value = packageOption.cooling;
        packageGrid.querySelectorAll('[data-package-option]').forEach(option => {
            const isSelected = option === button;
            option.classList.toggle('is-selected', isSelected);
            option.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
        });
        selectionError.hidden = true;
        guestSection.hidden = false;
        arrivalSection.hidden = false;
        updateSummary();
    }

    function renderPackages(roomId, restoreOldChoice = false) {
        const packages = pricingData.rooms?.[roomId] || [];
        packageCopy.textContent = `Available rates for ${selectedRoom?.name || 'this room'}.`;
        packageSection.hidden = !roomId;
        packageGrid.replaceChildren();
        selectedPackage = null;
        hoursInput.value = '';
        coolingInput.value = '';
        guestSection.hidden = true;
        arrivalSection.hidden = true;
        finishSection.hidden = true;
        renderGuestOptions(restoreOldChoice ? initialGuests : '');

        packages.forEach(packageOption => {
            const button = document.createElement('button');
            button.className = 'walkin-package-option';
            button.type = 'button';
            button.dataset.packageOption = '';
            button.setAttribute('aria-pressed', 'false');

            const copy = document.createElement('span');
            copy.className = 'walkin-package-copy';
            const length = document.createElement('strong');
            length.textContent = packageOption.duration;
            const cooling = document.createElement('small');
            cooling.textContent = packageOption.coolingLabel;
            copy.append(length, cooling);

            const rate = document.createElement('b');
            rate.textContent = money(packageOption.rate);
            button.append(copy, rate);
            button.addEventListener('click', () => selectPackage(packageOption, button));
            packageGrid.append(button);

            if (restoreOldChoice && String(packageOption.hours) === initialHours && packageOption.cooling === initialCooling) {
                selectPackage(packageOption, button);
            }
        });

        updateSummary();
    }

    function selectRoom(button, restore = false) {
        const roomId = button.dataset.roomId;
        if (!roomId) return;
        selectedRoom = {
            id: roomId,
            name: button.dataset.roomName,
            type: button.dataset.roomType,
            capacity: Number(button.dataset.roomGuests || 2),
            promoQuoteUrl: button.dataset.promoQuoteUrl,
        };
        roomCapacity = selectedRoom.capacity;
        roomInput.value = roomId;
        roomTriggerCopy.textContent = `${selectedRoom.name} · ${selectedRoom.type} · up to ${roomCapacity} guests`;
        roomSummary.textContent = `${selectedRoom.type} · up to ${roomCapacity} guests`;
        roomSummary.hidden = false;
        roomButtons.forEach(option => {
            const isSelected = option === button;
            option.classList.toggle('is-selected', isSelected);
            option.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
        });
        roomPanel.hidden = true;
        roomTrigger.setAttribute('aria-expanded', 'false');
        selectionError.hidden = true;
        renderPackages(roomId, restore);
    }

    function renderTimeOptions() {
        timeOptions.replaceChildren();
        for (let hour = 0; hour < 24; hour += 1) {
            const value = `${String(hour).padStart(2, '0')}:00`;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'walkin-time-option';
            button.textContent = new Date(2000, 0, 1, hour).toLocaleTimeString('en-PH', { hour: 'numeric', minute: '2-digit' });
            button.disabled = checkInDate.value === pricingData.today && hour <= propertyNow.getHours();
            if (value === checkInTime.value) button.classList.add('is-selected');
            button.addEventListener('click', () => selectTime(value));
            timeOptions.append(button);
        }
    }

    function renderCalendar() {
        const year = calendarCursor.getFullYear();
        const month = calendarCursor.getMonth();
        calendarMonth.textContent = calendarCursor.toLocaleDateString('en-PH', { month: 'long', year: 'numeric' });
        const firstAllowedMonth = new Date(today.getFullYear(), today.getMonth(), 1);
        calendarPrevious.disabled = calendarCursor <= firstAllowedMonth;
        calendarToday.disabled = checkInDate.value === pricingData.today;
        calendarDays.replaceChildren();

        const firstWeekday = new Date(year, month, 1).getDay();
        const lastDay = new Date(year, month + 1, 0).getDate();
        for (let blank = 0; blank < firstWeekday; blank += 1) {
            const spacer = document.createElement('span');
            spacer.className = 'walkin-calendar-spacer';
            spacer.setAttribute('aria-hidden', 'true');
            calendarDays.append(spacer);
        }

        for (let day = 1; day <= lastDay; day += 1) {
            const date = new Date(year, month, day);
            const value = toIsoDate(date);
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'walkin-calendar-day';
            button.textContent = String(day);
            button.dataset.calendarDate = value;
            button.disabled = value < pricingData.today;
            button.setAttribute('aria-label', date.toLocaleDateString('en-PH', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }));
            button.setAttribute('aria-pressed', value === checkInDate.value ? 'true' : 'false');
            if (value === checkInDate.value) button.classList.add('is-selected');
            if (value === pricingData.today) {
                button.classList.add('is-today');
                button.setAttribute('aria-current', 'date');
            }
            button.addEventListener('click', () => selectDate(value));
            calendarDays.append(button);
        }
    }

    function positionCalendar() {
        calendar.classList.remove('opens-above');
        const fieldBounds = dateTrigger.closest('.walkin-date-time-field').getBoundingClientRect();
        const spaceBelow = window.innerHeight - fieldBounds.bottom - 16;
        const spaceAbove = fieldBounds.top - 16;
        if (spaceBelow < calendar.offsetHeight && spaceAbove > spaceBelow) {
            calendar.classList.add('opens-above');
        }
    }

    calendarDays.addEventListener('keydown', event => {
        const currentButton = event.target.closest('.walkin-calendar-day');
        if (!currentButton) return;

        const offsets = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
        let offset = offsets[event.key];
        const currentDate = parseDate(currentButton.dataset.calendarDate);
        if (event.key === 'Home') offset = -currentDate.getDay();
        if (event.key === 'End') offset = 6 - currentDate.getDay();
        if (offset === undefined) return;

        event.preventDefault();
        currentDate.setDate(currentDate.getDate() + offset);
        const nextValue = toIsoDate(currentDate);
        if (nextValue < pricingData.today) return;

        if (currentDate.getMonth() !== calendarCursor.getMonth() || currentDate.getFullYear() !== calendarCursor.getFullYear()) {
            calendarCursor = new Date(currentDate.getFullYear(), currentDate.getMonth(), 1);
            renderCalendar();
            positionCalendar();
        }
        calendarDays.querySelector(`[data-calendar-date="${nextValue}"]`)?.focus();
    });

    function selectDate(value) {
        checkInDate.value = value;
        dateCopy.textContent = formatLongDate(value);
        calendar.hidden = true;
        dateTrigger.setAttribute('aria-expanded', 'false');
        timeOptions.hidden = true;
        timeTrigger.setAttribute('aria-expanded', 'false');
        if (value === pricingData.today && checkInTime.value) {
            const [hour, minute] = checkInTime.value.split(':').map(Number);
            const selectedMinutes = hour * 60 + minute;
            const currentMinutes = propertyNow.getHours() * 60 + propertyNow.getMinutes();
            if (selectedMinutes <= currentMinutes) {
                checkInTime.value = '';
                timeCopy.textContent = 'Choose a time';
            }
        }
        selectionError.hidden = true;
        updateSummary();
        dateTrigger.focus();
    }

    function selectTime(value) {
        checkInTime.value = value;
        const [hour] = value.split(':').map(Number);
        timeCopy.textContent = new Date(2000, 0, 1, hour).toLocaleTimeString('en-PH', { hour: 'numeric', minute: '2-digit' });
        timeOptions.hidden = true;
        timeTrigger.setAttribute('aria-expanded', 'false');
        selectionError.hidden = true;
        updateSummary();
    }

    roomTrigger.addEventListener('click', () => {
        const opening = roomPanel.hidden;
        closePanels(opening ? roomPanel : null);
        roomPanel.hidden = !opening;
        roomTrigger.setAttribute('aria-expanded', opening ? 'true' : 'false');
        if (opening) roomPanel.querySelector('[data-room-option]')?.focus();
    });
    roomPanel.addEventListener('click', event => {
        const roomButton = event.target.closest('[data-room-option]');
        if (roomButton) selectRoom(roomButton);
        if (event.target.closest('[data-close-room-options]')) {
            roomPanel.hidden = true;
            roomTrigger.setAttribute('aria-expanded', 'false');
            roomTrigger.focus();
        }
    });

    dateTrigger.addEventListener('click', () => {
        const opening = calendar.hidden;
        closePanels(opening ? calendar : null);
        const selectedDate = parseDate(checkInDate.value || pricingData.today);
        calendarCursor = new Date(selectedDate.getFullYear(), selectedDate.getMonth(), 1);
        renderCalendar();
        calendar.hidden = !opening;
        dateTrigger.setAttribute('aria-expanded', opening ? 'true' : 'false');
        if (opening) {
            positionCalendar();
            const selectedDay = calendarDays.querySelector('.walkin-calendar-day.is-selected:not(:disabled)');
            const firstEnabledDay = calendarDays.querySelector('.walkin-calendar-day:not(:disabled)');
            (selectedDay || firstEnabledDay)?.focus();
        }
    });

    calendarPrevious.addEventListener('click', () => {
        calendarCursor.setMonth(calendarCursor.getMonth() - 1);
        renderCalendar();
        positionCalendar();
    });

    calendarNext.addEventListener('click', () => {
        calendarCursor.setMonth(calendarCursor.getMonth() + 1);
        renderCalendar();
        positionCalendar();
    });

    calendarToday.addEventListener('click', () => selectDate(pricingData.today));

    timeTrigger.addEventListener('click', () => {
        if (!checkInDate.value) return;
        const opening = timeOptions.hidden;
        closePanels(opening ? timeOptions : null);
        renderTimeOptions();
        timeOptions.hidden = !opening;
        timeTrigger.setAttribute('aria-expanded', opening ? 'true' : 'false');
    });

    document.addEventListener('click', event => {
        if (!event.target.closest('.walkin-room-picker')) {
            roomPanel.hidden = true;
            roomTrigger.setAttribute('aria-expanded', 'false');
        }
        if (!event.target.closest('.walkin-date-time-field')) {
            calendar.hidden = true;
            timeOptions.hidden = true;
            dateTrigger.setAttribute('aria-expanded', 'false');
            timeTrigger.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        const openTrigger = !calendar.hidden ? dateTrigger : (!timeOptions.hidden ? timeTrigger : (!roomPanel.hidden ? roomTrigger : null));
        closePanels();
        openTrigger?.focus();
    });

    promoButton.addEventListener('click', applyPromo);
    promoInput.addEventListener('input', () => updateSummary());
    promoInput.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            promoButton.click();
        }
    });

    form.addEventListener('submit', event => {
        let message = '';
        let target = null;
        if (!roomInput.value) {
            message = 'Choose a room first.';
            target = roomTrigger;
        } else if (!selectedPackage) {
            message = 'Choose a rate package.';
            target = packageGrid.querySelector('button');
        } else if (!guestsInput.value) {
            message = 'Select the number of guests.';
            target = guestOptions.querySelector('button');
        } else if (!checkInDate.value) {
            message = 'Choose a check-in date.';
            target = checkInDate;
        } else if (checkInDate.value < pricingData.today) {
            message = 'Choose today or a future check-in date.';
            target = checkInDate;
        } else if (!checkInTime.value) {
            message = 'Choose a check-in time.';
            target = timeTrigger;
        }

        if (message) {
            event.preventDefault();
            selectionError.textContent = message;
            selectionError.hidden = false;
            target?.focus();
            target?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    dateCopy.textContent = formatLongDate(checkInDate.value);
    if (checkInTime.value) {
        const [hour] = checkInTime.value.split(':').map(Number);
        timeCopy.textContent = new Date(2000, 0, 1, hour).toLocaleTimeString('en-PH', { hour: 'numeric', minute: '2-digit' });
    }

    const oldRoom = roomButtons.find(button => button.dataset.roomId === initialRoomId);
    if (oldRoom) selectRoom(oldRoom, true);
})();

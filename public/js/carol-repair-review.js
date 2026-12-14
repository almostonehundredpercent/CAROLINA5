(() => {
    const form = document.querySelector('[data-carol-review-url]');
    const dialog = document.querySelector('[data-carol-repair-dialog]');
    if (!form || !dialog) return;

    const { problem, notes, asset_reference: asset } = form.elements;
    const itemNames = form.querySelector('#carol-room-repair-items');
    const reviewButton = form.querySelector('[data-carol-review-open]');
    const noteStatus = form.querySelector('[data-carol-note-status]');
    const output = name => dialog.querySelector('[data-carol-' + name + ']');
    const buyingForm = output('buying-form');
    const buyingQuery = buyingForm.elements.query;
    const buyingButton = buyingForm.querySelector('button');
    const buyingStatus = output('buying-status');
    const quote = output('quote');
    const fields = Object.fromEntries(
        [...quote.querySelectorAll('[data-carol-field]')].map(input => [input.dataset.carolField, input])
    );
    const alternativeFields = [
        fields.alternativeQuote, fields.alternativeDowntime, fields.quoteMode, fields.parts, fields.labor,
        fields.delivery, fields.restoration, fields.source, fields.checked, fields.stock,
    ];
    const alternativeDrafts = new Map();
    let selectedAlternative = fields.alternative.value;
    const tabs = [...dialog.querySelectorAll('[data-carol-tab]')];
    const panels = [...dialog.querySelectorAll('[data-carol-panel]')];
    const price = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP', minimumFractionDigits: 2 });
    const day = new Intl.DateTimeFormat('en-PH', { month: 'short', day: 'numeric', timeZone: 'Asia/Manila' });
    const checkedAt = new Intl.DateTimeFormat('en-PH', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit', timeZone: 'Asia/Manila' });
    let recentRepairs;
    try {
        recentRepairs = JSON.parse(form.dataset.carolRecentRepairs || '[]');
    } catch {
        recentRepairs = [];
    }
    let draftKey = '';
    let request = null;
    let buyingRequest = null;
    let details = null;
    let currentAdvice = null;
    let dismissedSignature = '';
    let promptSignature = '';
    let returnFocus = null;
    let lastAddedNote = '';

    // Existing AC and TV recommendations provide extra context for expensive components.
    const normalize = value => String(value || '').toLowerCase()
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9 ]/g, ' ').replace(/\s+/g, ' ').trim();
    const acDevicePattern = /\b(?:aircon|air con|air conditioner|air conditioning|a c|ac|hvac|compressor|refrigerant|freon|evaporator|condenser|pcb|inverter)\b/;
    const tvDevicePattern = /\b(?:tv|television)\b/;
    const tvRepairCuePattern = /\b(?:backlight|oled|qled|t con|tcon|main board|mainboard|power board|power supply board|screen replacement|panel replacement|cracked screen|cracked panel|broken screen|damaged screen|screen failure|panel failure|burn in|burned in|burnt in|image retention)\b/;
    function deviceFor(issue) {
        if (tvDevicePattern.test(issue) || tvRepairCuePattern.test(issue)) return 'TV';
        if (/\b(?:refrigerator|fridge|freezer)\b/.test(issue)) return '';
        return acDevicePattern.test(issue) ? 'AC' : '';
    }
    const acFaultPatterns = [
        ['compressor', /\bcompressor\b/],
        ['control board', /\b(?:pcb|control board|circuit board|inverter board)\b/],
        ['coil', /\b(?:coil|evaporator|condenser)\b/],
        ['refrigerant', /\b(?:refrigerant|freon|gas)\b/],
        ['cooling', /\b(?:not cooling|not cold|weak cooling|warm air|no cooling)\b/],
        ['power', /\b(?:power|capacitor|motor|fan|breaker|fuse|wiring)\b/],
        ['general fault', /\b(?:not working|broken|failure|failed|fault|malfunction)\b/],
        ['leak', /\b(?:leak|leaking|drip|dripping|water)\b/],
        ['noise', /\b(?:noise|noisy|rattle|vibration)\b/],
    ];
    const tvFaultPatterns = [
        ['screen/panel', /\b(?:screen|display|panel|pixels?|burn in|image retention|vertical lines|horizontal lines|flickering|stains|black screen|blank screen|no picture|no display)\b/],
        ['backlight', /\b(?:backlight|led strips?)\b/],
        ['board', /\b(?:main board|power board|power supply|t con|tcon|motherboard|logic board)\b/],
        ['power', /\b(?:power|won t turn on|will not turn on|not turning on|shuts? off|restarts?|boot loop)\b/],
        ['audio', /\b(?:no sound|no audio|speaker|crackling|distorted audio)\b/],
        ['ports', /\b(?:hdmi|usb|antenna port|ethernet port|input port)\b/],
        ['signal/cables', /\b(?:signal|no signal|antenna|hdmi cable|video cable|source|input cable)\b/],
        ['remote/control', /\b(?:remote|infrared|ir sensor|receiver|buttons?)\b/],
        ['network/apps', /\b(?:wifi|wi fi|bluetooth|internet|network|apps|streaming|firmware|software|operating system)\b/],
        ['mount/stand', /\b(?:stand|mount|bracket|loose screws?)\b/],
        ['overheating', /\b(?:overheat|overheating|burning smell|smoke|sparks?)\b/],
        ['liquid damage', /\b(?:liquid|water|moisture|corrosion|corroded)\b/],
        ['physical damage', /\b(?:cracked|crack|shattered|impact|broken)\b/],
    ];
    function classifyAdvice(text, roomId) {
        const issue = normalize(text);
        const deviceType = deviceFor(issue);
        if (!issue || form.elements.kind.value !== 'repair' || !deviceType) return null;

        const faultPatterns = deviceType === 'TV' ? tvFaultPatterns : acFaultPatterns;
        const componentTypes = [];
        let multipleMajorParts = false;
        let repeatedLeak = false;

        if (deviceType === 'AC') {
            if (/\bcompressor\b/.test(issue)) componentTypes.push('compressor');
            if (/\b(?:pcb|control board|circuit board|inverter board)\b/.test(issue)) componentTypes.push('control board');
            if (/\b(?:evaporator coil|condenser coil|coil)\b/.test(issue) && /\b(?:leak|leaking|corrosion|corroded|rust|rusted)\b/.test(issue)) componentTypes.push('damaged coil');
            if (/\b(?:severe|heavy|advanced)\s+(?:rust|corrosion)\b|\b(?:severely|heavily)\s+(?:rusted|corroded)\b/.test(issue)) componentTypes.push('severe corrosion');

            const majorComponentCount = ['compressor', 'control board', 'damaged coil'].filter(type => componentTypes.includes(type)).length;
            repeatedLeak = /\b(?:repeated|repeat|recurring|recurs|again|keeps|returning)\b/.test(issue)
                && /\b(?:refrigerant|freon|gas|coil|leak|leaking)\b/.test(issue);
            if (repeatedLeak) componentTypes.push('repeated leak');
            multipleMajorParts = majorComponentCount >= 2;
            if (multipleMajorParts) componentTypes.push('multiple major parts');
        } else {
            const panelDamage = (
                /\b(?:screen|display|panel)\b/.test(issue)
                && /\b(?:crack|cracked|shattered|broken|damaged|failure|failed|burn in|burned in|burnt in|replacement|dead pixels?)\b/.test(issue)
            ) || /\b(?:burn in|burned in|burnt in|image retention)\b/.test(issue);
            const backlight = /\b(?:backlight|led strips?|backlight strips?)\b/.test(issue);
            const majorBoard = /\b(?:main board|power board|power supply board|t con board|tcon board|t con|tcon|motherboard|logic board)\b/.test(issue);
            const liquidDamage = /\b(?:liquid|water|moisture|corrosion|corroded)\b/.test(issue)
                && /\b(?:damage|damaged|spill|spilled|inside|ingress|corrosion|corroded)\b/.test(issue);

            if (panelDamage) componentTypes.push('screen/panel damage');
            if (backlight) componentTypes.push('backlight');
            if (majorBoard) componentTypes.push('major board');
            if (liquidDamage) componentTypes.push('liquid damage');

            const majorTvComponentCount = [panelDamage, backlight, majorBoard, liquidDamage].filter(Boolean).length;
            multipleMajorParts = majorTvComponentCount >= 2;
            if (multipleMajorParts) componentTypes.push('multiple major components');
        }

        const currentFaults = faultPatterns.filter(([, pattern]) => pattern.test(issue)).map(([key]) => key);
        const previous = !asset.value.trim() && recentRepairs.find(record => {
            if (String(record.room_id) !== String(roomId)) return false;
            const previousIssue = normalize(record.problem);
            return deviceFor(previousIssue) === deviceType
                && faultPatterns.some(([key, pattern]) => currentFaults.includes(key) && pattern.test(previousIssue));
        });
        if (!componentTypes.length && !previous) return null;

        const room = form.querySelector('[name="room_id"]:checked');
        const roomName = room?.closest('.ops-room-choice')?.querySelector('.ops-room-bottom > span')?.textContent.trim() || 'this room';
        const reasons = [];
        if (deviceType === 'AC') {
            if (componentTypes.includes('compressor')) reasons.push('Compressor work is a major-cost repair.');
            if (componentTypes.includes('control board')) reasons.push('A PCB or inverter-board repair can be costly, especially on an older unit.');
            if (componentTypes.includes('damaged coil')) reasons.push('A leaking or corroded coil can make a repair expensive and short-lived.');
            if (componentTypes.includes('severe corrosion')) reasons.push('Severe corrosion can make a repair temporary even when a patch is possible.');
            if (repeatedLeak) reasons.push('The description says this refrigerant or coil leak has returned.');
            if (multipleMajorParts) reasons.push('More than one major component is listed, so repair costs can add up quickly.');
        } else {
            if (componentTypes.includes('screen/panel damage')) reasons.push('Screen or panel replacement is possible and can be a major share of the cost of a comparable TV.');
            if (componentTypes.includes('backlight')) reasons.push('Backlight strips can often be replaced. Compare a model-specific parts and labor quote with a comparable TV.');
            if (componentTypes.includes('major board')) reasons.push('Board replacement may fix the TV. Check parts availability and get a model-specific installed quote.');
            if (componentTypes.includes('liquid damage')) reasons.push('Limited corrosion can sometimes be repaired. A technician should assess the extent of the damage and the risk of another failure.');
            if (multipleMajorParts) reasons.push('Costs stack when several major components fail; compare the full parts, labor, and service quote with a replacement TV.');
        }
        if (previous) reasons.push(deviceType === 'TV'
            ? 'A similar completed TV repair was recorded for ' + roomName + ' within 30 days. Add its invoice to the new quote when comparing repair against replacement.'
            : 'A similar completed AC repair was recorded for ' + roomName + ' within the last 30 days.');

        let message;
        if (deviceType === 'AC') {
            message = previous
                ? 'This issue may be repairable, but a similar completed repair happened within 30 days. Compare the repair quote with a replacement quote before approving.'
                : repeatedLeak
                    ? 'This issue may be repairable, but repeated refrigerant or coil leaks can become costly. Compare the repair quote with a replacement quote before approving.'
                    : 'This issue may be repairable. Consider getting a replacement quote and comparing the total cost before approving the repair.';
        } else {
            message = previous
                ? 'This TV repair may be fixable, but a similar repair was completed within 30 days. Compare the combined repeat-repair cost with replacement before approving more work.'
                : 'This TV repair may be fixable, but may not be worth fixing if parts and labor approach replacement cost. Compare a written quote with a similar replacement TV before approving.';
        }

        const reason = reasons.join(' ');
        const signature = [previous ? roomId : '', componentTypes.slice().sort().join(','), previous ? 'repeat' : ''].join(':');
        return { signature, message, reason, note: reasons[0] };
    }

    const room = () => form.querySelector('[name="room_id"]:checked');
    const eligible = () => form.elements.kind.value === 'repair' && room() && problem.value.trim();
    const exact = value => String(value ?? '').trim().toLowerCase().replace(/\s+/g, ' ');

    function updateItemNames() {
        const options = new Map();
        recentRepairs.forEach(record => {
            const name = record.asset_reference?.trim();
            if (!name || String(record.room_id) !== room()?.value || options.has(exact(name))) return;
            const option = document.createElement('option');
            option.value = name;
            options.set(exact(name), option);
        });
        itemNames.replaceChildren(...options.values());
    }

    function showPanel(name) {
        tabs.forEach(tab => tab.setAttribute('aria-pressed', String(tab.dataset.carolTab === name)));
        panels.forEach(panel => { panel.hidden = panel.dataset.carolPanel !== name; });
    }

    function amount(input) {
        if (input.value === '' || !input.validity.valid) return null;
        return Math.round(input.valueAsNumber * 100);
    }

    function updateQuote() {
        const nextAlternative = fields.alternative.value;
        if (nextAlternative !== selectedAlternative) {
            alternativeDrafts.set(selectedAlternative, alternativeFields.map(input => input.value));
            const saved = alternativeDrafts.get(nextAlternative);
            alternativeFields.forEach((input, index) => {
                input.value = saved?.[index] ?? (input instanceof HTMLSelectElement ? input.options[0].value : '');
            });
            selectedAlternative = nextAlternative;
        }
        renderComparison();
    }

    function comparison() {
        const repeatQuote = amount(fields.repeatQuote);
        const itemized = fields.quoteMode.value === 'itemized';
        const parts = [fields.parts, fields.labor, fields.delivery, fields.restoration].map(amount);
        const alternative = itemized
            ? (parts.every(value => value !== null) ? parts.reduce((total, value) => total + value, 0) : null)
            : amount(fields.alternativeQuote);
        const average = details?.history?.average ?? null;
        const repeat = repeatQuote ?? (average === null ? null : Math.round(average * 100));
        return { repeat, repeatQuote, alternative, itemized };
    }

    function renderComparison() {
        const { repeat, repeatQuote, alternative, itemized } = comparison();
        const comparable = details?.history?.comparable_count ?? details?.history?.priced_count ?? 0;
        output('quote-total').hidden = itemized;
        output('quote-items').hidden = !itemized;
        output('repeat-cost').textContent = repeat === null ? 'Quote needed' : price.format(repeat / 100);
        output('repeat-basis').textContent = repeatQuote !== null ? 'Staff-entered quote' : repeat === null ? '' :
            'Estimate from ' + comparable + ' comparable ' + (comparable === 1 ? 'repair' : 'repairs');
        output('repeat-downtime').textContent = fields.repeatDowntime.value.trim();
        output('alternative-title').textContent = fields.alternative.value;
        output('alternative-cost').textContent = alternative === null ? 'Quote needed' : price.format(alternative / 100);
        output('alternative-basis').textContent = alternative !== null
            ? (itemized ? 'Total of entered costs' : 'Staff-entered quote')
            : itemized ? 'Add each cost to calculate the total' : '';
        output('alternative-downtime').textContent = fields.alternativeDowntime.value.trim();
    }

    function addRow(list, title, description, value, href) {
        const row = document.createElement('li');
        const entry = document.createElement('div');
        const label = document.createElement(href ? 'a' : 'strong');
        label.textContent = title;
        if (href) {
            label.href = href;
            label.target = '_blank';
            label.rel = 'noopener noreferrer';
        }
        const info = document.createElement('small');
        info.textContent = description;
        const right = document.createElement('strong');
        right.textContent = value;
        entry.append(label, info);
        row.append(entry, right);
        list.append(row);
    }

    function clearBuyingResults() {
        ['local', 'online'].forEach(group => {
            output(group + '-offers').hidden = true;
            output(group + '-list').replaceChildren();
        });
        output('marketplace-searches').hidden = true;
        output('marketplace-searches-list').replaceChildren();
    }

    function renderMarketplaceSearches(query) {
        const term = query.trim();
        const encoded = encodeURIComponent(term);
        const list = output('marketplace-searches-list');
        list.replaceChildren();
        addRow(list, 'Shopee Philippines', 'Search listings for “' + term + '”', 'Search', 'https://shopee.ph/search?keyword=' + encoded);
        addRow(list, 'Lazada Philippines', 'Search listings for “' + term + '”', 'Search', 'https://www.lazada.com.ph/catalog/?q=' + encoded);
        output('marketplace-searches').hidden = false;
    }

    function renderBuyingGroup(group, offers) {
        const list = output(group + '-list');
        output(group + '-offers').hidden = offers.length === 0;
        offers.forEach((offer, index) => {
            const brand = offer.brand && !offer.title.toLowerCase().includes(offer.brand.toLowerCase()) ? offer.brand : '';
            const sku = offer.sku && !offer.title.toLowerCase().includes(offer.sku.toLowerCase()) ? 'SKU ' + offer.sku : '';
            const facts = [offer.merchant, offer.location, brand, sku, offer.quality].filter(Boolean).join(' · ');
            const href = /^https:\/\//i.test(offer.url) ? offer.url : null;
            addRow(list, offer.title, facts, price.format(offer.price), href);
            const priceCell = list.lastElementChild.lastElementChild;
            if (offer.compare_at_price > offer.price) {
                const was = document.createElement('small');
                was.textContent = 'Was ' + price.format(offer.compare_at_price);
                priceCell.append(was);
            }
            if (index === 0 && offers.length > 1) {
                const lowest = document.createElement('small');
                lowest.textContent = 'Lowest listed';
                priceCell.append(lowest);
            }
        });
    }

    async function searchBuyingOptions(event) {
        event.preventDefault();
        buyingRequest?.abort();
        const controller = new AbortController();
        buyingRequest = controller;
        clearBuyingResults();
        buyingButton.disabled = true;
        buyingStatus.textContent = 'Checking retailer prices and stock…';
        try {
            const response = await fetch(dialog.dataset.carolBuyingUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.elements._token.value },
                body: JSON.stringify({ query: buyingQuery.value.trim(), category: details?.category?.key ?? null }),
                signal: controller.signal,
            });
            const data = await response.json();
            if (controller.signal.aborted) return;
            if (response.status === 422) {
                buyingStatus.textContent = 'Enter a model number or the required size and part.';
                return;
            }
            if (!response.ok) throw new Error('Product search unavailable');
            renderBuyingGroup('local', data.branch);
            renderBuyingGroup('online', data.online);
            if (data.suppliers?.length) {
                renderSuppliers(data.suppliers);
            }
            const hasListings = data.branch.length || data.online.length;
            if (!hasListings) renderMarketplaceSearches(buyingQuery.value);
            const recognized = data.recognized_component?.name
                ? ' CAROL recognized ' + data.recognized_component.name + ' as a replacement part.'
                : '';
            const applianceSearch = ['ac', 'fan', 'refrigerator', 'tv'].includes(details?.category?.key);
            if (data.recognized_component) {
                output('local-offers').querySelector('h3').textContent = 'Matching parts reporting stock';
                output('online-offers').querySelector('h3').textContent = 'Matching parts available to order';
            } else if (applianceSearch) {
                output('local-offers').querySelector('h3').textContent = 'Replacement equipment reporting stock';
                output('online-offers').querySelector('h3').textContent = 'Replacement equipment available to order';
            } else {
                output('local-offers').querySelector('h3').textContent = 'Matching items reporting stock';
                output('online-offers').querySelector('h3').textContent = 'Matching items available to order';
            }
            const information = hasListings
                ? 'Checked ' + checkedAt.format(new Date(data.checked_at)) + ' Manila time.' + recognized
                : 'No matching item or live price was found.' + recognized + ' Nearby supplier leads and marketplace searches are suggestions only; contact suppliers to confirm compatibility, stock, and current price.';
            const unavailable = data.unavailable_sources.length
                ? ' Could not check ' + data.unavailable_sources.join(', ') + '.' : '';
            buyingStatus.textContent = information + unavailable;
            if (!data.branch.length && !data.online.length) {
                output('additional-suppliers').open = true;
            }
        } catch {
            if (!controller.signal.aborted) buyingStatus.textContent = 'Retailer lookup is temporarily unavailable. Try again.';
        } finally {
            if (buyingRequest === controller && !controller.signal.aborted) buyingButton.disabled = false;
        }
    }

    function renderSuppliers(supplierList) {
        const suppliers = output('suppliers');
        suppliers.replaceChildren();
        supplierList.forEach(supplier => {
            const href = /^https:\/\//i.test(supplier.url) ? supplier.url : null;
            addRow(suppliers, supplier.name, supplier.location,
                supplier.type === 'catalog' ? 'Check catalog; confirm stock' : 'Ask for a quote', href);
        });
        output('additional-suppliers').hidden = !suppliers.childElementCount;
    }

    function renderReview() {
        const history = details?.history;
        const count = history?.count ?? 0;
        const assetName = asset.value.trim();
        const roomName = room()?.closest('.ops-room-choice')?.querySelector('.ops-room-bottom > span')?.textContent.trim();
        output('review-context').textContent = [roomName, assetName || details?.category?.label].filter(Boolean).join(' · ');
        output('review-heading').textContent = count > 1 ? 'Review repeat repairs' :
            currentAdvice ? 'Fixable, but consider a replacement' : 'Review repair options';
        const evidence = output('evidence');
        evidence.hidden = !history;
        if (history) {
            const countLabel = count === 1 ? '1 repair' : count + ' repairs';
            const costLabel = history.total === null ? 'No recorded costs' :
                price.format(history.total) + ' recorded' + (history.priced_count < count ? ' for ' + history.priced_count + ' of ' + count : '');
            evidence.textContent = countLabel + ' in 30 days · ' + costLabel;
        }
        const guidance = count > 1
            ? 'This item has recent repair history. Confirm what caused the current fault, then compare another repair with a fix that addresses that cause.'
            : 'Confirm the cause and item specifications before pricing a repair or replacement.';
        output('review-message').textContent = currentAdvice?.message || guidance;
        output('review-reason').textContent = currentAdvice?.reason || '';
        output('review-reason').hidden = !currentAdvice?.reason;

        output('material-title').textContent = details?.category ? details.category.label + ' materials to check' : 'Materials to check';
        output('materials').textContent = details?.materials?.length
            ? details.materials.join(' · ')
            : 'Confirm the damaged part and its specifications before ordering.';
        renderSuppliers(details?.suppliers ?? []);

        output('history-basis').textContent = !history
            ? 'Repair history is unavailable.'
            : history.match_basis === 'asset'
                ? 'Completed repairs for ' + assetName + ' in this room.'
                : 'Completed repairs with the same description in this room. Add an item name to track it across different notes.';
        const rows = output('history');
        rows.replaceChildren();
        history?.rows?.forEach(record => {
            const description = [record.problem, record.cause].filter(Boolean).join(' · ');
            addRow(rows, day.format(new Date(record.completed_at)), description, record.cost === null ? 'Cost missing' : price.format(record.cost));
        });
        renderComparison();
    }

    async function loadReview() {
        request?.abort();
        const controller = new AbortController();
        request = controller;
        const status = output('load-status');
        status.textContent = 'Checking repair history and suppliers…';
        output('add-note').disabled = true;

        try {
            const response = await fetch(form.dataset.carolReviewUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.elements._token.value },
                body: JSON.stringify({ room_id: room().value, problem: problem.value.trim(), asset_reference: asset.value.trim() }),
                signal: controller.signal,
            });
            if (!response.ok) throw new Error('Review unavailable');
            const data = await response.json();
            if (controller.signal.aborted) return;
            details = data;
            status.textContent = '';
            renderReview();
        } catch {
            if (!controller.signal.aborted) {
                status.textContent = 'CAROL could not load the history or suppliers. Reopen the review to try again.';
            }
        } finally {
            if (request === controller && !controller.signal.aborted) output('add-note').disabled = false;
        }
    }

    function openReview() {
        if (!eligible() || dialog.open) return;
        const key = JSON.stringify([room().value, exact(problem.value), exact(asset.value)]);
        if (key !== draftKey) {
            Object.values(fields).forEach(input => {
                if (input instanceof HTMLSelectElement) input.selectedIndex = 0;
                else input.value = '';
            });
            if (currentAdvice) fields.alternative.value = 'Replacement';
            alternativeDrafts.clear();
            selectedAlternative = fields.alternative.value;
            quote.open = false;
            buyingQuery.value = '';
            buyingStatus.textContent = '';
            clearBuyingResults();
            output('materials-details').open = false;
            output('additional-suppliers').open = false;
            draftKey = key;
        }
        details = null;
        output('note-error').hidden = true;
        returnFocus = form.contains(document.activeElement) ? document.activeElement : problem;
        showPanel('compare');
        renderReview();
        dialog.showModal();
        loadReview();
    }

    function refreshAdvice(openIfNew = false) {
        reviewButton.hidden = !eligible();
        currentAdvice = eligible() ? classifyAdvice(problem.value + ' ' + notes.value, room().value) : null;
        const item = exact(asset.value);
        const description = exact(problem.value);
        const prior = !eligible() ? [] : recentRepairs.filter(record =>
            String(record.room_id) === room().value && (item
                ? exact(record.asset_reference) === item
                : !record.asset_reference && exact(record.problem) === description)
        );
        promptSignature = prior.length >= 2 ? JSON.stringify([room().value, item || description]) : currentAdvice?.signature || '';
        if (openIfNew && promptSignature && promptSignature !== dismissedSignature) openReview();
    }

    function appendReview() {
        const { repeat, repeatQuote, alternative, itemized } = comparison();
        const inactiveAmounts = fields.quoteMode.value === 'itemized' ? [fields.alternativeQuote] :
            [fields.parts, fields.labor, fields.delivery, fields.restoration];
        const invalid = Object.values(fields).find(input => !inactiveAmounts.includes(input) && !input.validity.valid);
        if (invalid) {
            showPanel('compare');
            quote.open = true;
            invalid.reportValidity();
            return;
        }
        const source = [fields.source.value.trim(), fields.checked.value, fields.stock.selectedIndex > 0 ? fields.stock.value : ''].filter(Boolean);
        const formatCost = (value, label, downtime, qualifier) => label + ' ' + (value === null ? 'quote needed' : price.format(value / 100) + qualifier) +
            (downtime.value.trim() ? ' (' + downtime.value.trim() + ')' : '');
        const breakdown = ['parts', 'labor', 'delivery', 'restoration'].map(key => key + ' ' + price.format(amount(fields[key]) / 100));
        const costs = [
            formatCost(repeat, 'Repair', fields.repeatDowntime, repeatQuote === null ? ' est.' : ''),
            formatCost(alternative, fields.alternative.value, fields.alternativeDowntime, '')
                + (alternative !== null && source.length ? ' (' + source.join(', ') + ')' : '')
                + (alternative !== null && itemized ? ' [' + breakdown.join(', ') + ']' : ''),
        ];
        const explanation = currentAdvice?.note || (details?.history?.count > 1
            ? 'Check the cause against recent repairs and get a quote for a fix that addresses it.'
            : 'Confirm the cause and specifications before deciding.');
        const note = ['CAROL · Repair Review', explanation, ...costs].join(' · ');
        let existing = notes.value.trim();
        if (lastAddedNote && existing.endsWith(lastAddedNote)) {
            existing = existing.slice(0, -lastAddedNote.length).replace(/ · $/, '');
        }
        const newValue = [existing, note].filter(Boolean).join(' · ');
        if (!existing.includes(note) && newValue.length > notes.maxLength) {
            const error = output('note-error');
            error.textContent = 'Shorten Repair notes by ' + (newValue.length - notes.maxLength) + ' characters to add this review.';
            error.hidden = false;
            return;
        }
        if (!existing.includes(note)) notes.value = newValue;
        lastAddedNote = note;
        noteStatus.textContent = 'CAROL’s review is in the draft. It will be saved when you schedule the repair.';
        noteStatus.hidden = false;
        returnFocus = notes;
        dialog.close();
    }

    tabs.forEach(tab => tab.addEventListener('click', () => showPanel(tab.dataset.carolTab)));
    buyingForm.addEventListener('submit', searchBuyingOptions);
    buyingQuery.addEventListener('input', () => {
        buyingRequest?.abort();
        buyingButton.disabled = false;
        buyingStatus.textContent = '';
        clearBuyingResults();
    });
    quote.addEventListener('input', updateQuote);
    quote.addEventListener('change', updateQuote);
    reviewButton.addEventListener('click', openReview);
    output('review-close').addEventListener('click', () => dialog.close());
    output('continue').addEventListener('click', () => dialog.close());
    output('add-note').addEventListener('click', appendReview);
    dialog.addEventListener('close', () => {
        if (dialog.open) return;
        request?.abort();
        if (buyingButton.disabled) buyingStatus.textContent = '';
        buyingRequest?.abort();
        buyingButton.disabled = false;
        dismissedSignature = promptSignature;
        returnFocus?.focus();
    });
    [problem, notes, asset].forEach(input => input.addEventListener('input', () => refreshAdvice()));
    [problem, notes, asset].forEach(input => input.addEventListener('blur', event => {
        if (event.relatedTarget !== reviewButton) refreshAdvice(true);
    }));
    form.querySelectorAll('[name="room_id"], [name="kind"]').forEach(input => input.addEventListener('change', () => {
        updateItemNames();
        refreshAdvice(true);
    }));
    updateItemNames();
    refreshAdvice();
})();

const root = document.querySelector('[data-store-chat]');

if (root) {
    const panel = document.querySelector('#store-chat-panel');
    const toggle = root.querySelector('[data-chat-toggle]');
    const close = root.querySelector('[data-chat-close]');
    const restart = root.querySelector('[data-chat-new]');
    const form = root.querySelector('[data-chat-form]');
    const field = form.elements.message;
    const submit = form.querySelector('button[type=submit]');
    const log = root.querySelector('[data-chat-history]');
    const welcome = root.querySelector('[data-chat-welcome]');
    const chips = Array.from(root.querySelectorAll('[data-chat-example]'));
    const csrf = form.elements._token.value;
    let inFlight = false;
    let loaded = false;
    let retry = null;

    function setBusy(busy) {
        inFlight = busy;
        submit.disabled = busy;
        restart.disabled = busy;
        chips.forEach((chip) => { chip.disabled = busy; });
    }

    function scrollLog() {
        log.scrollTop = log.scrollHeight;
    }

    function setOpen(open) {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        (open ? field : toggle).focus({ preventScroll: true });
        if (open && !loaded && !inFlight) restore();
    }

    function bubble(message, role) {
        const paragraph = document.createElement('p');
        paragraph.classList.add('store-chat-bubble');
        if (role === 'user') paragraph.classList.add('store-chat-user');
        paragraph.textContent = message;
        log.append(paragraph);
        scrollLog();
        return paragraph;
    }

    function internalUrl(value, product = false) {
        try {
            const url = new URL(value, location.origin);
            if (url.origin !== location.origin) return null;
            if (product && !url.pathname.startsWith('/shop/')) return null;
            return url.href;
        } catch {
            return null;
        }
    }

    function addProducts(products = []) {
        const list = document.createElement('ul');
        list.className = 'store-chat-products';
        for (const product of products) {
            const url = internalUrl(product.url, true);
            if (!url) continue;
            const item = document.createElement('li');
            const link = document.createElement('a');
            link.href = url;
            const photo = internalUrl(product.image);
            if (product.image && photo) {
                const image = document.createElement('img');
                image.src = photo;
                image.alt = '';
                image.loading = 'lazy';
                link.append(image);
            }
            const info = document.createElement('span');
            const name = document.createElement('strong');
            const price = document.createElement('span');
            const stock = document.createElement('small');
            name.textContent = product.name;
            price.textContent = product.price;
            stock.textContent = product.availability;
            stock.className = 'store-chat-product-stock';
            if (product.availability === 'In stock') stock.classList.add('store-chat-in-stock');
            info.append(name, price, stock);
            link.append(info);
            item.append(link);
            list.append(item);
        }
        if (list.childElementCount) log.append(list);
    }

    function addActions(actions = []) {
        const group = document.createElement('div');
        group.className = 'store-chat-actions';
        for (const action of actions) {
            const url = internalUrl(action.url);
            if (!url) continue;
            const link = document.createElement('a');
            link.href = url;
            link.textContent = action.label;
            group.append(link);
        }
        if (group.childElementCount) log.append(group);
        scrollLog();
    }

    function renderAnswer(data, pending = null) {
        const text = data.reply || 'No reply was recorded. You can send your question again or contact the store.';
        if (pending) {
            pending.textContent = text;
            pending.classList.remove('store-chat-pending');
        } else {
            bubble(text, 'assistant');
        }
        addProducts(data.products ?? []);
        addActions(data.actions ?? []);
    }

    async function restore() {
        setBusy(true);
        try {
            const response = await fetch(root.dataset.historyEndpoint, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!response.ok) return;
            const data = await response.json();
            welcome.hidden = data.turns.length > 0;
            for (const turn of data.turns) {
                bubble(turn.message, 'user');
                renderAnswer(turn);
            }
            loaded = true;
        } catch {
            // Keep the composer available if the earlier transcript cannot be loaded.
        } finally {
            setBusy(false);
        }
    }

    async function sendJson(url, body = {}) {
        const response = await fetch(url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(body),
        });
        return [response, await response.json()];
    }

    toggle.addEventListener('click', () => setOpen(panel.hidden));
    close.addEventListener('click', () => setOpen(false));
    root.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) setOpen(false);
    });
    field.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            if (!inFlight) form.requestSubmit();
        }
    });
    for (const chip of chips) {
        chip.addEventListener('click', () => {
            field.value = chip.dataset.chatExample;
            form.requestSubmit();
        });
    }
    restart.addEventListener('click', async () => {
        if (inFlight) return;
        setBusy(true);
        try {
            const [response] = await sendJson(root.dataset.newEndpoint);
            if (!response.ok) throw new Error('New conversation could not be started');
            log.replaceChildren(welcome);
            welcome.hidden = false;
            loaded = true;
            retry = null;
            field.value = '';
            field.focus({ preventScroll: true });
        } catch {
            bubble('A new conversation could not be started. Try again in a moment.', 'assistant');
        } finally {
            setBusy(false);
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const message = field.value.trim();
        if (!message || inFlight) return;
        setBusy(true);
        loaded = true;
        welcome.hidden = true;
        const requestId = retry?.message === message ? retry.id : globalThis.crypto?.randomUUID?.();
        retry = null;
        field.value = '';
        const userBubble = bubble(message, 'user');
        const pending = bubble('Checking the catalogue…', 'assistant');
        pending.classList.add('store-chat-pending');
        try {
            const [response, data] = await sendJson(root.dataset.endpoint, { message, request_id: requestId });
            if (data.reply) {
                renderAnswer(data, pending);
            } else {
                userBubble.remove();
                pending.classList.remove('store-chat-pending');
                pending.textContent = response.status === 419 ? 'Refresh the page to reconnect to chat.'
                    : (data.errors?.message?.[0] || data.message || 'We could not send your message.');
                if (!field.value) field.value = message;
            }
        } catch {
            userBubble.remove();
            pending.classList.remove('store-chat-pending');
            pending.textContent = 'The connection was interrupted. Send your message again to retry.';
            if (!field.value) field.value = message;
            retry = { message, id: requestId };
        } finally {
            setBusy(false);
            scrollLog();
        }
    });
}

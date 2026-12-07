const panelRoot = document.querySelector('[data-store-chat]');

if (panelRoot) {
    const panel = panelRoot.querySelector('#store-chat-panel');
    const toggle = panelRoot.querySelector('[data-chat-toggle]');
    const close = panelRoot.querySelector('[data-chat-close]');
    const form = panelRoot.querySelector('[data-chat-form]');
    const field = form.elements.message;
    const submit = form.querySelector('button[type=submit]');
    const log = panelRoot.querySelector('[data-chat-history]');
    const chips = [...panelRoot.querySelectorAll('[data-chat-example]')];
    const token = form.elements._token.value;
    const turns = [];
    let inFlight = false;

    function setOpen(open) {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        (open ? field : toggle).focus();
    }

    function bubble(message, role) {
        const paragraph = document.createElement('p');
        paragraph.classList.add('store-chat-bubble');
        if (role === 'user') paragraph.classList.add('store-chat-user');
        paragraph.textContent = message;
        log.append(paragraph);
        log.scrollTop = log.scrollHeight;
        return paragraph;
    }

    function addProducts(products) {
        const list = document.createElement('ul');
        list.className = 'store-chat-products';
        for (const product of products ?? []) {
            const url = new URL(product.url, location.origin);
            if (url.origin !== location.origin || !url.pathname.startsWith('/shop/')) continue;
            const row = document.createElement('li');
            const link = document.createElement('a');
            link.href = url.href;
            link.textContent = product.name + ' · ' + product.price;
            row.append(link);
            list.append(row);
        }
        if (list.childElementCount) log.append(list);
        log.scrollTop = log.scrollHeight;
    }

    toggle.addEventListener('click', () => setOpen(panel.hidden));
    close.addEventListener('click', () => setOpen(false));
    panelRoot.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !panel.hidden) setOpen(false);
    });
    for (const chip of chips) {
        chip.addEventListener('click', () => {
            field.value = chip.dataset.chatExample;
            form.requestSubmit();
        });
    }
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const message = field.value.trim();
        if (!message || inFlight) return;
        inFlight = true;
        submit.disabled = true;
        chips.forEach(chip => { chip.disabled = true; });
        field.value = '';
        bubble(message, 'user');
        const pending = bubble('Looking that up…', 'assistant');
        try {
            const response = await fetch(panelRoot.dataset.endpoint, {
                method: 'POST',
                headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token},
                body: JSON.stringify({message, history: turns.slice(-4)}),
            });
            const data = await response.json();
            if (!response.ok) {
                const explanation = data.errors?.message?.[0] || data.message;
                pending.textContent = response.status === 419 ? 'Refresh the page to reopen chat.' :
                    (explanation || 'Chat is unavailable. Please contact the store.');
                return;
            }
            pending.textContent = data.reply;
            turns.push({role:'user', message}, {role:'assistant', message:data.reply.slice(0, 400)});
            if (turns.length > 4) turns.splice(0, turns.length - 4);
            addProducts(data.products);
        } catch {
            pending.textContent = 'Chat is unavailable. Please contact the store.';
        } finally {
            submit.disabled = false;
            chips.forEach(chip => { chip.disabled = false; });
            inFlight = false;
            log.scrollTop = log.scrollHeight;
        }
    });
}

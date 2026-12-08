import Alpine from '@alpinejs/csp';
import './store-chat.js';

Alpine.data('navigation', () => ({
    open: false,
    get classes() { return this.open ? 'mobile-open' : ''; },
    toggle() { this.open = !this.open; },
    close() { this.open = false; },
}));

Alpine.data('carousel', () => ({
    index: 0,
    get active() { return Number(this.$el.dataset.index) === this.index; },
    next() { this.index = (this.index + 1) % Number(this.$root.dataset.slides); },
    previous() { this.index = (this.index + Number(this.$root.dataset.slides) - 1) % Number(this.$root.dataset.slides); },
}));

Alpine.start();

for (const button of document.querySelectorAll('[data-password-toggle]')) {
    const password = document.getElementById(button.getAttribute('aria-controls'));
    const icon = button.querySelector('i');
    button.hidden = false;
    button.addEventListener('click', () => {
        const reveal = password.type === 'password';
        password.type = reveal ? 'text' : 'password';
        button.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
        icon.className = reveal ? 'icon-eye-off' : 'icon-eye';
    });
}

for (const form of document.querySelectorAll('[data-search]')) {
    const input = form.querySelector('input');
    const box = form.querySelector('[data-suggestions]');
    let timer;
    let pending;
    const close = () => { box.hidden = true; box.replaceChildren(); };
    const schedule = () => {
        clearTimeout(timer);
        pending?.abort();
        close();
        const q = input.value.trim();
        if (q.length < 2) return;
        timer = setTimeout(async () => {
            pending = new AbortController();
            try {
                const url = new URL(form.dataset.search, location.origin);
                url.searchParams.set('q', q);
                const response = await fetch(url, { signal: pending.signal, headers: { Accept: 'application/json' } });
                if (!response.ok || input.value.trim() !== q) return;
                const suggestions = await response.json();
                for (const suggestion of suggestions) {
                    const link = document.createElement('a');
                    link.textContent = suggestion.name;
                    link.href = suggestion.url;
                    box.append(link);
                }
                box.hidden = suggestions.length === 0 || !form.contains(document.activeElement);
            } catch (error) {
                if (error.name !== 'AbortError') close();
            }
        }, 210);
    };
    input.addEventListener('input', schedule);
    input.addEventListener('focus', schedule);
    form.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !form.contains(event.relatedTarget)) close();
    });
    form.addEventListener('keydown', (event) => {
        const links = [...box.querySelectorAll('a')];
        if (event.key === 'Escape') { input.focus(); close(); }
        if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && links.length && !box.hidden) {
            event.preventDefault();
            const index = links.indexOf(document.activeElement);
            links[event.key === 'ArrowDown' ? (index + 1) % links.length : (index < 1 ? links.length - 1 : index - 1)]?.focus();
        }
    });
}
for (const form of document.querySelectorAll('form[data-confirm]')) {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
}
for (const button of document.querySelectorAll('[data-thumb]')) {
    button.addEventListener('click', () => {
        const main = document.querySelector('[data-gallery-main]');
        main.src = button.dataset.thumb;
        main.alt = button.dataset.alt;
    });
}
for (const button of document.querySelectorAll('[data-print]')) button.addEventListener('click', () => window.print());

const mode = document.querySelector('[name=mode][data-booking-mode]');
if (mode) {
    const service = document.querySelector('[name=service_offering_id]');
    const onsite = document.querySelector('[data-onsite-fields]');
    const summary = document.querySelector('[data-fee-summary]');
    const preferred = document.querySelector('[data-booking-time]');
    const workshopNote = document.querySelector('[data-workshop-note]');
    const workshopInfo = document.querySelector('[data-workshop-info]');
    const calloutInfo = document.querySelector('[data-callout-info]');
    const update = () => {
        const choice = service.selectedOptions[0];
        const options = [...mode.options];
        for (const option of options) option.disabled = choice?.dataset[option.value] === '0';
        if (mode.selectedOptions[0]?.disabled) mode.value = options.find((option) => !option.disabled)?.value || '';
        onsite.hidden = mode.value !== 'onsite';
        summary.hidden = onsite.hidden;
        preferred.hidden = mode.value === 'remote';
        preferred.querySelector('input').required = mode.value === 'onsite';
        workshopInfo.hidden = mode.value !== 'workshop';
        calloutInfo.hidden = !workshopInfo.hidden;
        if (workshopNote) workshopNote.hidden = workshopInfo.hidden;
        for (const input of onsite.querySelectorAll('input')) input.required = !onsite.hidden;
    };
    mode.addEventListener('change', update);
    service.addEventListener('change', update);
    update();
}
const savedAddress = document.querySelector('[data-saved-address]');
if (savedAddress) {
    savedAddress.addEventListener('change', () => {
        if (!savedAddress.value) return;
        for (const [name, value] of Object.entries(JSON.parse(savedAddress.value))) {
            savedAddress.form.elements[name].value = value;
        }
    });
}

const photoInput = document.querySelector('[data-product-photos]');
if (photoInput) {
    const previews = document.querySelector('[data-product-previews]');
    let selection = 0;
    photoInput.addEventListener('change', () => {
        const currentSelection = ++selection;
        const files = [...photoInput.files].slice(0, 8).filter(
            file => ['image/jpeg', 'image/png', 'image/webp'].includes(file.type) && file.size <= 4 * 1024 * 1024,
        );
        previews.replaceChildren();
        previews.hidden = files.length === 0;
        for (const file of files) {
            const photo = document.createElement('img');
            photo.alt = file.name;
            const reader = new FileReader();
            reader.addEventListener('load', () => {
                if (selection === currentSelection) {
                    photo.src = reader.result;
                    previews.append(photo);
                }
            });
            reader.readAsDataURL(file);
        }
    });
}

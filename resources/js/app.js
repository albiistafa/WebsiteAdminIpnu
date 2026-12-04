import Alpine from '@alpinejs/csp';

Alpine.data('layout', () => ({
    menuOpen: false,
    init() {
        this.desktop = window.matchMedia('(min-width: 64rem)');
        this.onBreakpoint = () => {
            if (this.desktop.matches && this.menuOpen) {
                this.menuOpen = false;
                this.$nextTick(() => this.$refs.desktopNavigation.querySelector('a').focus());
            }
        };
        this.desktop.addEventListener('change', this.onBreakpoint);
    },
    destroy() {
        this.desktop.removeEventListener('change', this.onBreakpoint);
    },
    openMenu() {
        this.menuOpen = true;
        this.$nextTick(() => this.$refs.menuClose.focus());
    },
    closeMenu() {
        if (!this.menuOpen) return;
        this.menuOpen = false;
        this.$nextTick(() => this.$refs.menuButton.focus());
    },
    trapMenu(event) {
        if (event.key !== 'Tab') return;
        const controls = [...this.$refs.mobileNavigation.querySelectorAll('a[href], button:not(:disabled):not([tabindex="-1"])')];
        const first = controls[0];
        const last = controls[controls.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    },
}));
window.Alpine = Alpine;
Alpine.start();

document.addEventListener('submit', (event) => {
    if (event.defaultPrevented) return;
    const form = event.target;
    if (form.getAttribute('aria-busy') === 'true') {
        event.preventDefault();
        return;
    }
    form.setAttribute('aria-busy', 'true');
    const status = document.createElement('p');
    status.className = 'hint';
    status.setAttribute('role', 'status');
    status.dataset.submitStatus = '';
    status.textContent = form.method === 'get' ? 'Memuat hasil pencarian…' : 'Memproses permintaan…';
    form.after(status);
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[aria-busy="true"]').forEach((form) => form.removeAttribute('aria-busy'));
    document.querySelectorAll('[data-submit-status]').forEach((status) => status.remove());
});

document.querySelectorAll('[data-filter-auto]').forEach((input) => {
    input.addEventListener('change', () => input.form.requestSubmit());
});

document.querySelectorAll('[data-filter-menu]').forEach((menu) => {
    menu.addEventListener('toggle', () => {
        if (menu.open) document.querySelectorAll('[data-filter-menu]').forEach((other) => {
            if (other !== menu) other.open = false;
        });
    });
});
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') document.querySelectorAll('[data-filter-menu][open]').forEach((menu) => {
        menu.open = false;
        menu.querySelector('summary').focus();
    });
});
document.addEventListener('click', (event) => {
    document.querySelectorAll('[data-filter-menu][open]').forEach((menu) => {
        if (!menu.contains(event.target)) menu.open = false;
    });
});

document.querySelectorAll('[data-training-form]').forEach((form) => {
    const organization = form.querySelector('[data-training-organization]');
    const type = form.querySelector('[data-training-type]');
    const syncTypes = () => {
        const selected = organization.selectedOptions[0];
        const body = selected?.dataset.body;
        [...type.options].forEach((option) => {
            const available = option.dataset.body === body;
            option.hidden = !available;
            option.disabled = !available;
        });
        if (type.selectedOptions[0]?.disabled) type.value = [...type.options].find((option) => !option.disabled)?.value ?? '';
    };
    organization.addEventListener('change', syncTypes);
    syncTypes();
});

document.querySelectorAll('[data-letter-form]').forEach((form) => {
    const organization = form.querySelector('[name="organization_id"]');
    const period = form.querySelector('[name="period_id"]');
    const periodOptions = [...period.options].map((option) => option.cloneNode(true));
    const body = form.querySelector('[name="body"]');
    const direction = form.querySelector('[name="direction"]');
    const recipient = form.querySelector('[name="recipient_organization_id"]');
    const sync = () => {
        body.value = organization.selectedOptions[0]?.dataset.body ?? '';
        const selectedPeriod = period.value;
        period.replaceChildren(...periodOptions.filter((option) => !option.value || option.dataset.organization === organization.value).map((option) => option.cloneNode(true)));
        period.value = selectedPeriod;
        if (!period.value) period.value = '';
        [...recipient.options].forEach((option) => {
            const available = !option.value || option.value !== organization.value;
            option.hidden = !available;
            option.disabled = !available;
        });
        if (recipient.selectedOptions[0]?.disabled) recipient.value = '';
        recipient.disabled = direction.value !== 'outgoing';
        if (recipient.disabled) recipient.value = '';
    };
    organization.addEventListener('change', sync);
    direction.addEventListener('change', sync);
    sync();
});


document.querySelectorAll('[data-delete-open]').forEach((button) => {
    const dialog = button.nextElementSibling;
    button.addEventListener('click', () => dialog.showModal());
    dialog.querySelector('[data-delete-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
});

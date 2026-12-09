import Alpine from 'alpinejs';

window.Alpine = Alpine;

document.addEventListener('alpine:init', () => {
    Alpine.store('theme', {
        dark: localStorage.getItem('eqms-theme') === 'dark',
        init() {
            this.apply();
        },
        toggle() {
            this.dark = !this.dark;
            localStorage.setItem('eqms-theme', this.dark ? 'dark' : 'light');
            this.apply();
        },
        apply() {
            document.documentElement.classList.toggle('dark', this.dark);
        },
    });

    Alpine.store('sidebar', {
        collapsed: localStorage.getItem('eqms-sidebar-collapsed') === 'true',
        mobileOpen: false,
        toggle() {
            this.collapsed = !this.collapsed;
            localStorage.setItem('eqms-sidebar-collapsed', String(this.collapsed));
        },
    });

    Alpine.store('commandPalette', {
        open: false,
        query: '',
        results: [],
        loading: false,
        timer: null,
        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.query = '';
                this.results = [];
            }
        },
        search() {
            clearTimeout(this.timer);
            if (this.query.trim().length < 2) {
                this.results = [];
                return;
            }
            this.loading = true;
            this.timer = setTimeout(async () => {
                try {
                    const res = await fetch(`/search?q=${encodeURIComponent(this.query.trim())}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (res.ok) {
                        const data = await res.json();
                        this.results = data.results || [];
                    }
                } catch (e) {
                    this.results = [];
                } finally {
                    this.loading = false;
                }
            }, 180);
        },
    });
});

Alpine.start();

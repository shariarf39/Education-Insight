import './bootstrap';
import Alpine from 'alpinejs';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;
// Site base URL (works when installed in a sub-folder, e.g. /Client_project/Education_Insight)
const base = (document.querySelector('meta[name="base-url"]')?.content || '').replace(/\/$/, '');
const lang = document.documentElement.lang === 'en' ? 'en' : 'bn';
const bnDigits = (s) => (lang === 'bn' ? String(s).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]) : String(s));

/* ---------- Theme (dark mode) ---------- */
Alpine.store('theme', {
    dark: document.documentElement.classList.contains('dark'),
    toggle() {
        this.dark = !this.dark;
        document.documentElement.classList.toggle('dark', this.dark);
        localStorage.setItem('theme', this.dark ? 'dark' : 'light');
    },
});

/* ---------- Live clock ---------- */
Alpine.data('clock', () => ({
    time: '',
    init() {
        const tick = () => {
            const t = new Date().toLocaleTimeString(lang === 'bn' ? 'bn-BD' : 'en-US', {
                hour: 'numeric', minute: '2-digit', second: '2-digit', timeZone: 'Asia/Dhaka',
            });
            this.time = t;
        };
        tick();
        setInterval(tick, 1000);
    },
}));

/* ---------- Sticky compact header ---------- */
Alpine.data('siteHeader', () => ({
    compact: false,
    mobileOpen: false,
    searchOpen: false,
    init() {
        const onScroll = () => { this.compact = window.scrollY > 160; };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    },
}));

/* ---------- Search overlay with live suggestions ---------- */
Alpine.data('searchOverlay', (endpoint) => ({
    q: '',
    results: [],
    loading: false,
    timer: null,
    fetch() {
        clearTimeout(this.timer);
        if (this.q.trim().length < 2) { this.results = []; return; }
        this.timer = setTimeout(async () => {
            this.loading = true;
            try {
                const res = await fetch(`${endpoint}?lang=${lang}&q=${encodeURIComponent(this.q)}`);
                this.results = await res.json();
            } finally { this.loading = false; }
        }, 250);
    },
}));

/* ---------- Latest news live list ---------- */
Alpine.data('latestNews', (endpoint) => ({
    items: null,
    init() { setInterval(() => this.refresh(), 60000); },
    async refresh() {
        try {
            const res = await fetch(`${endpoint}?lang=${lang}`);
            this.items = await res.json();
        } catch (e) { /* offline */ }
    },
}));

/* ---------- Poll voting ---------- */
Alpine.data('poll', (pollId, voted, url) => ({
    voted,
    selected: null,
    message: '',
    options: {},
    total: null,
    async vote() {
        if (!this.selected) return;
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
            body: JSON.stringify({ option: this.selected }),
        });
        const data = await res.json();
        this.message = data.message || '';
        if (data.options) {
            data.options.forEach((o) => { this.options[o.id] = o; });
            this.total = data.total;
            this.voted = true;
        }
    },
    pct(id, fallback) { return this.options[id] ? this.options[id].percent : fallback; },
    digits: bnDigits,
}));

/* ---------- Article tools ---------- */
Alpine.data('articleTools', (postId, bookmarkUrl, isBookmarked) => ({
    size: Number(localStorage.getItem('articleSize') || 18),
    speaking: false,
    copied: false,
    bookmarked: isBookmarked,
    init() {
        this.apply();
        // Count the view once the article is actually opened in a browser.
        const key = `viewed_${postId}`;
        if (!sessionStorage.getItem(key)) {
            sessionStorage.setItem(key, '1');
            fetch(`${base}/ajax/view/${postId}`, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf() }, keepalive: true });
        }
    },
    apply() { document.documentElement.style.setProperty('--article-size', `${this.size}px`); localStorage.setItem('articleSize', this.size); },
    bigger() { this.size = Math.min(26, this.size + 2); this.apply(); },
    smaller() { this.size = Math.max(14, this.size - 2); this.apply(); },
    print() { window.print(); },
    async copy() {
        await navigator.clipboard.writeText(window.location.href.split('#')[0]);
        this.copied = true;
        setTimeout(() => { this.copied = false; }, 2000);
    },
    listen() {
        if (!('speechSynthesis' in window)) return;
        if (this.speaking) { speechSynthesis.cancel(); this.speaking = false; return; }
        const text = document.querySelector('[data-article-text]')?.innerText || '';
        const u = new SpeechSynthesisUtterance(text);
        u.lang = lang === 'bn' ? 'bn-BD' : 'en-US';
        const voice = speechSynthesis.getVoices().find((v) => v.lang.startsWith(lang === 'bn' ? 'bn' : 'en'));
        if (voice) u.voice = voice;
        u.onend = () => { this.speaking = false; };
        speechSynthesis.speak(u);
        this.speaking = true;
    },
    async toggleBookmark() {
        if (!bookmarkUrl) { window.location.href = `${base}/login`; return; }
        const res = await fetch(bookmarkUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' } });
        if (res.ok) this.bookmarked = (await res.json()).bookmarked;
    },
    share(network) {
        const url = encodeURIComponent(window.location.href.split('#')[0]);
        const title = encodeURIComponent(document.title);
        const map = {
            facebook: `https://www.facebook.com/sharer/sharer.php?u=${url}`,
            whatsapp: `https://wa.me/?text=${title}%20${url}`,
            messenger: `fb-messenger://share/?link=${url}`,
            x: `https://x.com/intent/post?url=${url}&text=${title}`,
            linkedin: `https://www.linkedin.com/sharing/share-offsite/?url=${url}`,
            telegram: `https://t.me/share/url?url=${url}&text=${title}`,
        };
        if (network === 'native' && navigator.share) { navigator.share({ title: document.title, url: decodeURIComponent(url) }); return; }
        window.open(map[network], '_blank', 'noopener,width=640,height=560');
    },
}));

/* ---------- Live blog (auto-refreshing timeline) ---------- */
Alpine.data('liveBlog', (endpoint) => ({
    updates: [],
    lastId: 0,
    fresh: 0,
    async init() {
        await this.load();
        setInterval(() => this.load(true), 30000);
    },
    async load(incremental = false) {
        const res = await fetch(`${endpoint}?lang=${lang}${incremental && this.lastId ? `&after=${this.lastId}` : ''}`);
        const data = await res.json();
        if (!data.length) return;
        if (incremental) { this.updates = [...data, ...this.updates]; this.fresh += data.length; } else { this.updates = data; }
        this.lastId = Math.max(this.lastId, ...data.map((u) => u.id));
    },
}));

/* ---------- Infinite scroll for category pages ---------- */
Alpine.data('infiniteScroll', (nextUrl) => ({
    next: nextUrl,
    loading: false,
    init() {
        const io = new IntersectionObserver((entries) => { if (entries[0].isIntersecting) this.more(); }, { rootMargin: '400px' });
        io.observe(this.$refs.sentinel);
    },
    async more() {
        if (!this.next || this.loading) return;
        this.loading = true;
        const res = await fetch(this.next, { headers: { Accept: 'application/json' } });
        const data = await res.json();
        this.$refs.list.insertAdjacentHTML('beforeend', data.html);
        this.next = data.next || null;
        this.loading = false;
    },
}));

/* ---------- Newsletter ---------- */
Alpine.data('newsletter', (url) => ({
    email: '',
    message: '',
    async submit() {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
            body: JSON.stringify({ email: this.email }),
        });
        const data = await res.json();
        this.message = data.message || Object.values(data.errors || {}).flat().join(' ');
        if (res.ok) this.email = '';
    },
}));

/* ---------- Carousel ---------- */
Alpine.data('carousel', () => ({
    scroll(dir) { this.$refs.track.scrollBy({ left: dir * this.$refs.track.clientWidth * 0.8, behavior: 'smooth' }); },
}));

/* ---------- Lightbox for galleries ---------- */
Alpine.data('lightbox', (images) => ({
    images,
    index: null,
    open(i) { this.index = i; },
    close() { this.index = null; },
    prev() { this.index = (this.index - 1 + this.images.length) % this.images.length; },
    next() { this.index = (this.index + 1) % this.images.length; },
}));

window.Alpine = Alpine;
Alpine.start();

/* ---------- Ad impressions: count only ads that become visible ---------- */
const seenAds = new Set();
const flushAds = () => {
    if (!seenAds.size) return;
    const body = new FormData();
    body.append('ids', [...seenAds].join(','));
    body.append('_token', csrf());
    navigator.sendBeacon(`${base}/ajax/ad-impressions`, body);
    seenAds.clear();
};
const adObserver = new IntersectionObserver((entries) => {
    entries.forEach((e) => {
        if (e.isIntersecting) { seenAds.add(e.target.dataset.adId); adObserver.unobserve(e.target); }
    });
}, { threshold: 0.5 });
document.querySelectorAll('[data-ad-id]').forEach((el) => adObserver.observe(el));
setInterval(flushAds, 10000);
document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden') flushAds(); });

/* ---------- PWA ---------- */
if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
    window.addEventListener('load', () => navigator.serviceWorker.register(`${base}/sw.js`, { scope: `${base}/` }).catch(() => {}));
}

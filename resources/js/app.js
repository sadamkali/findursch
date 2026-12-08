import './bootstrap';
import Alpine from 'alpinejs';
import intersect from '@alpinejs/intersect';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import anchor from '@alpinejs/anchor';

Alpine.plugin(intersect);
Alpine.plugin(collapse);
Alpine.plugin(focus);
Alpine.plugin(anchor);

window.Alpine = Alpine;
// Clear selections left by the retired school-comparison feature.
try { window.localStorage.removeItem('compare_schools'); } catch (error) { /* Storage may be unavailable in restricted browsers. */ }
// Global Alpine components


Alpine.data('homepageHero', (configuredSlides) => ({
    slides: Array.isArray(configuredSlides) ? configuredSlides : [],
    active: 0,
    timer: null,
    get currentSlide() {
        return this.slides[this.active] || this.slides[0] || {
            image_url: '',
            title: 'Find the right school for your child',
            description: 'Browse nursery, primary, secondary, vocational and university listings across Uganda, and explore school profiles.',
            button_label: '',
            button_url: '',
        };
    },
    get backgroundStyle() {
        const image = this.currentSlide.image_url;
        return image ? { '--hero-background-image': 'url(' + JSON.stringify(image) + ')' } : {};
    },
    init() {
        this.slides = this.slides.filter(slide => slide && slide.image_url);
        if (!this.slides.length) {
            this.slides = [{
                image_url: '',
                title: 'Find the right school for your child',
                description: 'Browse nursery, primary, secondary, vocational and university listings across Uganda, and explore school profiles.',
                button_label: '',
                button_url: '',
            }];
        }
        if (this.slides.length > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            this.timer = window.setInterval(() => this.next(), 6500);
        }
    },
    destroy() {
        if (this.timer) window.clearInterval(this.timer);
    },
    show(index) {
        this.active = index;
    },
    next() {
        this.active = (this.active + 1) % this.slides.length;
    },
    previous() {
        this.active = (this.active - 1 + this.slides.length) % this.slides.length;
    },
}));


Alpine.data('homepageSchoolStack', (cardCount) => ({
    count: Math.max(0, Number(cardCount) || 0),
    offset: 0,
    transitioning: false,
    timer: null,
    transitionTimer: null,
    reducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    init() {
        if (this.count > 1 && !this.reducedMotion) {
            this.timer = window.setInterval(() => this.advance(), 6500);
        }
    },
    destroy() {
        if (this.timer) window.clearInterval(this.timer);
        if (this.transitionTimer) window.clearTimeout(this.transitionTimer);
    },
    slotFor(index) {
        return this.count ? (index - this.offset + this.count) % this.count : 0;
    },
    isVisible(index) {
        return this.slotFor(index) < 3;
    },
    cardStyle(index) {
        const slot = this.slotFor(index);

        return {
            transform: `translate3d(0, ${slot * 110}px, 0)`,
            marginLeft: slot === 1 ? '40px' : (slot === 2 ? '14px' : '0px'),
            opacity: this.transitioning && slot === this.count - 1 ? 0 : 1,
        };
    },
    advance() {
        if (this.count < 2 || this.transitioning) return;

        this.transitioning = true;
        this.offset = (this.offset + 1) % this.count;
        this.transitionTimer = window.setTimeout(() => {
            this.transitioning = false;
            this.transitionTimer = null;
        }, 850);
    },
}));


Alpine.data('schoolCarousel', () => ({
    activePage: 0,
    pages: 1,
    timer: null,
    paused: false,
    reducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    resizeHandler: null,
    pauseHandler: null,
    resumeHandler: null,
    init() {
        this.resizeHandler = () => this.measure();
        this.pauseHandler = () => { this.paused = true; };
        this.resumeHandler = () => { this.paused = false; };
        window.addEventListener('resize', this.resizeHandler, { passive: true });
        this.$el.addEventListener('mouseenter', this.pauseHandler);
        this.$el.addEventListener('mouseleave', this.resumeHandler);
        this.$el.addEventListener('focusin', this.pauseHandler);
        this.$el.addEventListener('focusout', this.resumeHandler);
        this.$nextTick(() => this.measure());
    },
    destroy() {
        this.stop();
        if (this.resizeHandler) window.removeEventListener('resize', this.resizeHandler);
        if (this.pauseHandler) {
            this.$el.removeEventListener('mouseenter', this.pauseHandler);
            this.$el.removeEventListener('focusin', this.pauseHandler);
        }
        if (this.resumeHandler) {
            this.$el.removeEventListener('mouseleave', this.resumeHandler);
            this.$el.removeEventListener('focusout', this.resumeHandler);
        }
    },
    start() {
        if (this.reducedMotion || this.pages < 2 || this.timer) return;
        this.timer = window.setInterval(() => { if (!this.paused) this.go((this.activePage + 1) % this.pages); }, 6500);
    },
    stop() {
        if (this.timer) window.clearInterval(this.timer);
        this.timer = null;
    },
    measure() {
        const track = this.$refs.track;
        if (!track || !track.clientWidth) return;
        this.pages = Math.max(1, Math.ceil((track.scrollWidth - 1) / track.clientWidth));
        this.activePage = Math.min(this.pages - 1, Math.round(track.scrollLeft / track.clientWidth));
        if (this.pages > 1) this.start();
        else this.stop();
    },
    sync() { this.measure(); },
    go(page) {
        const track = this.$refs.track;
        if (!track) return;
        this.activePage = ((page % this.pages) + this.pages) % this.pages;
        track.scrollTo({ left: this.activePage * track.clientWidth, behavior: this.reducedMotion ? 'auto' : 'smooth' });
    },
    next() { this.go(this.activePage + 1); },
    previous() { this.go(this.activePage - 1); },
}));

Alpine.data('homepageHorizontalCarousel', () => ({
    canScroll: false,
    timer: null,
    paused: false,
    reducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    resizeHandler: null,
    pauseHandler: null,
    resumeHandler: null,
    init() {
        this.resizeHandler = () => this.measure();
        this.pauseHandler = () => { this.paused = true; };
        this.resumeHandler = () => { this.paused = false; };
        window.addEventListener('resize', this.resizeHandler, { passive: true });
        this.$el.addEventListener('mouseenter', this.pauseHandler);
        this.$el.addEventListener('mouseleave', this.resumeHandler);
        this.$el.addEventListener('focusin', this.pauseHandler);
        this.$el.addEventListener('focusout', this.resumeHandler);
        this.$nextTick(() => this.measure());
    },
    destroy() {
        if (this.timer) window.clearInterval(this.timer);
        if (this.resizeHandler) window.removeEventListener('resize', this.resizeHandler);
        if (this.pauseHandler) {
            this.$el.removeEventListener('mouseenter', this.pauseHandler);
            this.$el.removeEventListener('focusin', this.pauseHandler);
        }
        if (this.resumeHandler) {
            this.$el.removeEventListener('mouseleave', this.resumeHandler);
            this.$el.removeEventListener('focusout', this.resumeHandler);
        }
    },
    measure() {
        const track = this.$refs.track;
        if (!track) return;
        this.canScroll = track.scrollWidth > track.clientWidth + 8;
        if (this.canScroll && !this.reducedMotion && !this.timer) {
            this.timer = window.setInterval(() => { if (!this.paused) this.next(); }, 7000);
        } else if (!this.canScroll && this.timer) {
            window.clearInterval(this.timer);
            this.timer = null;
        }
    },
    move(direction) {
        const track = this.$refs.track;
        const card = track?.firstElementChild;
        if (!track || !card) return;
        const styles = window.getComputedStyle(track);
        const gap = parseFloat(styles.columnGap || styles.gap) || 24;
        const step = card.getBoundingClientRect().width + gap;
        const maximum = Math.max(0, track.scrollWidth - track.clientWidth);
        const target = direction > 0
            ? (track.scrollLeft + step >= maximum - 4 ? 0 : track.scrollLeft + step)
            : (track.scrollLeft - step <= 4 ? maximum : track.scrollLeft - step);
        track.scrollTo({ left: target, behavior: this.reducedMotion ? 'auto' : 'smooth' });
    },
    next() { this.move(1); },
    previous() { this.move(-1); },
}));

Alpine.data('homepageLeadCarousel', (count) => ({
    active: 0,
    count: Number(count) || 0,
    timer: null,
    paused: false,
    reducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    init() {
        this.pauseHandler = () => { this.paused = true; };
        this.resumeHandler = () => { this.paused = false; };
        this.$el.addEventListener('mouseenter', this.pauseHandler);
        this.$el.addEventListener('mouseleave', this.resumeHandler);
        this.$el.addEventListener('focusin', this.pauseHandler);
        this.$el.addEventListener('focusout', this.resumeHandler);
        if (this.count > 1 && !this.reducedMotion) {
            this.timer = window.setInterval(() => { if (!this.paused) this.next(); }, 6500);
        }
    },
    destroy() {
        if (this.timer) window.clearInterval(this.timer);
        if (this.pauseHandler) {
            this.$el.removeEventListener('mouseenter', this.pauseHandler);
            this.$el.removeEventListener('focusin', this.pauseHandler);
        }
        if (this.resumeHandler) {
            this.$el.removeEventListener('mouseleave', this.resumeHandler);
            this.$el.removeEventListener('focusout', this.resumeHandler);
        }
    },
    show(index) { this.active = Math.max(0, Math.min(this.count - 1, Number(index) || 0)); },
    next() { if (this.count > 1) this.active = (this.active + 1) % this.count; },
    previous() { if (this.count > 1) this.active = (this.active - 1 + this.count) % this.count; },
}));

Alpine.data('homepageRows', (items) => ({
    items: Array.isArray(items) ? items : [],
    active: 0,
    timer: null,
    paused: false,
    reducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    get visibleItems() {
        if (!this.items.length) return [];
        const visible = Math.min(3, this.items.length);
        return Array.from({ length: visible }, (_, offset) => this.items[(this.active + offset) % this.items.length]);
    },
    init() {
        this.pauseHandler = () => { this.paused = true; };
        this.resumeHandler = () => { this.paused = false; };
        this.$el.addEventListener('mouseenter', this.pauseHandler);
        this.$el.addEventListener('mouseleave', this.resumeHandler);
        this.$el.addEventListener('focusin', this.pauseHandler);
        this.$el.addEventListener('focusout', this.resumeHandler);
        if (this.items.length > 3 && !this.reducedMotion) {
            this.timer = window.setInterval(() => { if (!this.paused) this.next(); }, 7500);
        }
    },
    destroy() {
        if (this.timer) window.clearInterval(this.timer);
        if (this.pauseHandler) {
            this.$el.removeEventListener('mouseenter', this.pauseHandler);
            this.$el.removeEventListener('focusin', this.pauseHandler);
        }
        if (this.resumeHandler) {
            this.$el.removeEventListener('mouseleave', this.resumeHandler);
            this.$el.removeEventListener('focusout', this.resumeHandler);
        }
    },
    next() { if (this.items.length > 1) this.active = (this.active + 1) % this.items.length; },
    previous() { if (this.items.length > 1) this.active = (this.active - 1 + this.items.length) % this.items.length; },
}));

Alpine.data('homepageQuotes', (items) => ({
    quotes: Array.isArray(items) ? items : [],
    active: 0,
    timer: null,
    paused: false,
    reducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    get quote() {
        return this.quotes[this.active] || { rating: 5, body: '', initial: 'F', name: 'FindURSCH', school: '' };
    },
    init() {
        this.pauseHandler = () => { this.paused = true; };
        this.resumeHandler = () => { this.paused = false; };
        this.$el.addEventListener('mouseenter', this.pauseHandler);
        this.$el.addEventListener('mouseleave', this.resumeHandler);
        this.$el.addEventListener('focusin', this.pauseHandler);
        this.$el.addEventListener('focusout', this.resumeHandler);
        if (this.quotes.length > 1 && !this.reducedMotion) {
            this.timer = window.setInterval(() => { if (!this.paused) this.next(); }, 8000);
        }
    },
    destroy() {
        if (this.timer) window.clearInterval(this.timer);
        if (this.pauseHandler) {
            this.$el.removeEventListener('mouseenter', this.pauseHandler);
            this.$el.removeEventListener('focusin', this.pauseHandler);
        }
        if (this.resumeHandler) {
            this.$el.removeEventListener('mouseleave', this.resumeHandler);
            this.$el.removeEventListener('focusout', this.resumeHandler);
        }
    },
    show(index) { this.active = Math.max(0, Math.min(this.quotes.length - 1, Number(index) || 0)); },
    next() { if (this.quotes.length > 1) this.active = (this.active + 1) % this.quotes.length; },
}));

Alpine.data('schoolTabs', () => ({
    active: 'overview',
    setTab(tab) { this.active = tab }
}));

Alpine.data('searchSuggestions', () => ({
    q: '',
    results: [],
    open: false,
    loading: false,
    async search() {
        if (this.q.length < 2) {
            this.results = [];
            this.open = false;
            return;
        }
        this.loading = true;
        try {
            const r = await fetch(`/api/search/suggest?q=${encodeURIComponent(this.q)}`);
            const d = await r.json();
            this.results = d.data || [];
            this.open = true;
        } catch (e) {
            this.results = [];
        }
        this.loading = false;
    }
}));

Alpine.data('lightbox', () => ({
    open: false,
    activeIndex: 0,
    images: [],
    show(images, index) {
        this.images = images;
        this.activeIndex = index;
        this.open = true;
        document.body.style.overflow = 'hidden';
    },
    close() {
        this.open = false;
        document.body.style.overflow = '';
    },
    next() {
        this.activeIndex = (this.activeIndex + 1) % this.images.length;
    },
    prev() {
        this.activeIndex = (this.activeIndex - 1 + this.images.length) % this.images.length;
    }
}));
 

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (!prefersReducedMotion && 'IntersectionObserver' in window) {
    document.documentElement.classList.add('motion-enabled');

    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.12,
        rootMargin: '0px 0px -48px 0px',
    });

    const observeRevealTargets = (root = document) => {
        const elements = [];

        if (root instanceof Element && root.matches('[data-reveal]')) elements.push(root);
        if (root.querySelectorAll) elements.push(...root.querySelectorAll('[data-reveal]'));

        elements.forEach(element => {
            if (element.dataset.revealObserved) return;
            element.dataset.revealObserved = 'true';
            revealObserver.observe(element);
        });
    };

    observeRevealTargets();

    const revealMutationObserver = new MutationObserver(mutations => {
        mutations.forEach(mutation => {
            mutation.addedNodes.forEach(node => {
                if (node instanceof Element) observeRevealTargets(node);
            });
        });
    });

    if (document.body) {
        revealMutationObserver.observe(document.body, { childList: true, subtree: true });
    }
} else {
    document.querySelectorAll('[data-reveal]').forEach(element => element.classList.add('is-visible'));
}


// The reference homepage is connected to live FindURSCH data and accessible controls.
function initializeFindURSCHHomepage() {
    const home = document.querySelector('.findursch-home-page');
    if (!home || home.dataset.homeInteractionsReady === 'true') return;
    home.dataset.homeInteractionsReady = 'true';

    const schoolTrack = home.querySelector('[data-home-school-track]');
    const schoolStep = () => {
        const card = schoolTrack?.querySelector('.school');
        return card ? card.getBoundingClientRect().width + 24 : 320;
    };
    home.querySelector('[data-home-school-prev]')?.addEventListener('click', () => {
        schoolTrack?.scrollBy({ left: -schoolStep(), behavior: 'smooth' });
    });
    home.querySelector('[data-home-school-next]')?.addEventListener('click', () => {
        schoolTrack?.scrollBy({ left: schoolStep(), behavior: 'smooth' });
    });

    const schoolDots = [...home.querySelectorAll('[data-home-school-dot]')];
    schoolDots.forEach(dot => dot.addEventListener('click', () => {
        schoolTrack?.scrollTo({
            left: Number(dot.dataset.homeSchoolDot || 0) * schoolStep(),
            behavior: 'smooth'
        });
    }));
    schoolTrack?.addEventListener('scroll', () => {
        if (!schoolDots.length) return;
        const active = Math.max(0, Math.min(
            schoolDots.length - 1,
            Math.round(schoolTrack.scrollLeft / schoolStep())
        ));
        schoolDots.forEach((dot, index) => dot.classList.toggle('on', index === active));
    }, { passive: true });

    const hero = home.querySelector('[data-home-hero]');
    if (hero) {
        const heroSlides = [...hero.querySelectorAll('[data-home-hero-slide]')];
        const heroDots = [...hero.querySelectorAll('[data-home-hero-dot]')];
        const heroTitle = hero.querySelector('[data-home-hero-title]');
        const heroDescription = hero.querySelector('[data-home-hero-description]');
        const heroCta = hero.querySelector('[data-home-hero-cta]');
        const previousButton = hero.querySelector('[data-home-hero-prev]');
        const nextButton = hero.querySelector('[data-home-hero-next]');
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        let activeHeroSlide = Math.max(0, heroSlides.findIndex(slide => slide.classList.contains('is-active')));
        let heroPaused = reducedMotion;
        let pointerStart = null;

        const showHeroSlide = index => {
            if (!heroSlides.length) return;
            activeHeroSlide = (index + heroSlides.length) % heroSlides.length;

            heroSlides.forEach((slide, slideIndex) => {
                const isActive = slideIndex === activeHeroSlide;
                slide.classList.toggle('is-active', isActive);
                slide.setAttribute('aria-hidden', String(!isActive));
            });

            heroDots.forEach((dot, dotIndex) => {
                const isActive = dotIndex === activeHeroSlide;
                dot.classList.toggle('on', isActive);
                dot.setAttribute('aria-pressed', String(isActive));
            });

            const slide = heroSlides[activeHeroSlide];
            if (heroTitle) heroTitle.textContent = slide.dataset.slideTitle || '';
            if (heroDescription) {
                heroDescription.textContent = slide.dataset.slideDescription || '';
                heroDescription.hidden = !slide.dataset.slideDescription;
            }

            if (heroCta) {
                const label = (slide.dataset.slideButtonLabel || '').trim();
                const url = (slide.dataset.slideButtonUrl || '').trim();
                const internalUrl = url.startsWith('/') && !url.startsWith('//');
                let safeExternalUrl = false;
                try {
                    safeExternalUrl = new URL(url).protocol === 'https:';
                } catch {
                    safeExternalUrl = false;
                }

                if (label && (internalUrl || safeExternalUrl)) {
                    heroCta.textContent = label;
                    heroCta.href = url;
                    heroCta.hidden = false;
                } else {
                    heroCta.hidden = true;
                    heroCta.removeAttribute('href');
                    heroCta.textContent = '';
                }
            }
        };

        if (heroSlides.length > 0) {
            showHeroSlide(activeHeroSlide);
        }

        previousButton?.addEventListener('click', () => showHeroSlide(activeHeroSlide - 1));
        nextButton?.addEventListener('click', () => showHeroSlide(activeHeroSlide + 1));
        heroDots.forEach(dot => dot.addEventListener('click', () => {
            showHeroSlide(Number(dot.dataset.homeHeroDot || 0));
        }));

        if (heroSlides.length > 1) {
            const autoplay = window.setInterval(() => {
                if (!hero.isConnected) {
                    window.clearInterval(autoplay);
                    return;
                }
                if (!heroPaused && !document.hidden) {
                    showHeroSlide(activeHeroSlide + 1);
                }
            }, 6500);

            home.__homepageHeroTimer = autoplay;
            hero.addEventListener('mouseenter', () => { heroPaused = true; });
            hero.addEventListener('mouseleave', () => { heroPaused = reducedMotion; });
            hero.addEventListener('focusin', () => { heroPaused = true; });
            hero.addEventListener('focusout', event => {
                if (!hero.contains(event.relatedTarget)) heroPaused = reducedMotion;
            });

            hero.addEventListener('pointerdown', event => {
                if (event.pointerType !== 'touch') return;
                pointerStart = { x: event.clientX, y: event.clientY };
                heroPaused = true;
            }, { passive: true });

            hero.addEventListener('pointerup', event => {
                if (!pointerStart) return;
                const deltaX = event.clientX - pointerStart.x;
                const deltaY = event.clientY - pointerStart.y;
                pointerStart = null;
                if (Math.abs(deltaX) > 48 && Math.abs(deltaX) > Math.abs(deltaY) * 1.25) {
                    showHeroSlide(activeHeroSlide + (deltaX < 0 ? 1 : -1));
                }
                heroPaused = reducedMotion;
            }, { passive: true });

            hero.addEventListener('pointercancel', () => {
                pointerStart = null;
                heroPaused = reducedMotion;
            }, { passive: true });
        }
    }

    const lead = home.querySelector('[data-home-news-lead]');
    if (lead) {
        const slides = [...lead.querySelectorAll('[data-home-news-slide]')];
        const dots = [...lead.querySelectorAll('[data-home-news-dot]')];
        let active = Math.max(0, slides.findIndex(slide => !slide.hidden));
        const show = index => {
            if (!slides.length) return;
            active = (index + slides.length) % slides.length;
            slides.forEach((slide, i) => { slide.hidden = i !== active; });
            dots.forEach((dot, i) => dot.classList.toggle('on', i === active));
        };
        lead.querySelector('[data-home-news-prev]')?.addEventListener('click', () => show(active - 1));
        lead.querySelector('[data-home-news-next]')?.addEventListener('click', () => show(active + 1));
        dots.forEach(dot => dot.addEventListener('click', () => show(Number(dot.dataset.homeNewsDot || 0))));
    }

    home.querySelectorAll('[data-home-row-rotator]').forEach(list => {
        const rows = [...list.querySelectorAll('.row')];
        if (rows.length <= 3) return;
        let start = 0;
        const render = () => rows.forEach((row, index) => {
            row.hidden = ((index - start + rows.length) % rows.length) >= 3;
        });
        list.querySelector('[data-home-row-prev]')?.addEventListener('click', () => {
            start = (start - 1 + rows.length) % rows.length;
            render();
        });
        list.querySelector('[data-home-row-next]')?.addEventListener('click', () => {
            start = (start + 1) % rows.length;
            render();
        });
        render();
    });

    home.querySelectorAll('[data-home-reviews]').forEach(reviews => {
        const slides = [...reviews.querySelectorAll('[data-home-review-slide]')];
        const dots = [...reviews.querySelectorAll('[data-home-review-dot]')];
        const show = index => {
            slides.forEach((slide, i) => { slide.hidden = i !== index; });
            dots.forEach((dot, i) => dot.classList.toggle('on', i === index));
        };
        dots.forEach(dot => dot.addEventListener('click', () => {
            show(Number(dot.dataset.homeReviewDot || 0));
        }));
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeFindURSCHHomepage, { once: true });
} else {
    initializeFindURSCHHomepage();
}
document.addEventListener('livewire:navigated', initializeFindURSCHHomepage);

Alpine.start();

function initializeFindUrSchContextualTooltips() {
    if (document.documentElement.dataset.findurschHelpInstalled === 'true') return;
    document.documentElement.dataset.findurschHelpInstalled = 'true';
    const selector = 'a[href], button, input:not([type="hidden"]), select, textarea, [role="button"], [role="tab"], [data-help]';
    const tooltip = document.createElement('div');
    tooltip.className = 'findursch-context-tooltip';
    tooltip.hidden = true;
    tooltip.setAttribute('role', 'tooltip');
    const heading = document.createElement('strong');
    heading.textContent = 'HOW TO USE THIS';
    const message = document.createElement('span');
    tooltip.append(heading, message);
    document.body.appendChild(tooltip);
    let activeElement = null;
    let previousDescription = null;
    const clean = value => String(value || '').replace(/\s+/g, ' ').trim();

    function controlName(element) {
        const aria = clean(element.getAttribute('aria-label'));
        if (aria) return aria;
        const labels = element.labels ? Array.from(element.labels).map(label => clean(label.textContent)).filter(Boolean) : [];
        if (labels.length) return labels.join(' ');
        const parent = element.closest('label');
        if (parent) {
            const clone = parent.cloneNode(true);
            clone.querySelectorAll('input, select, textarea, button').forEach(child => child.remove());
            const label = clean(clone.textContent);
            if (label) return label;
        }
        return clean(element.getAttribute('placeholder') || (element.tagName === 'INPUT' ? element.value : '') || element.textContent);
    }

    function guidance(name) {
        const value = name.toLowerCase().replace(/[.…]+$/g, '').trim();
        if (/^(search|find)/.test(value)) return 'Run the search using the text entered in the search field. Clear the field to return to the full list.';
        if (/^(save|update|apply|submit)/.test(value)) return 'Review the information entered in this form, then use this action to save or apply the changes.';
        if (/^(add|create|new)/.test(value)) return 'Open the form to add a new item. Complete required fields and review the details before saving.';
        if (/^(upload|choose file|select file)/.test(value)) return 'Choose a file from your device. Check the accepted file types and size limit shown beside the upload control.';
        if (/^(export|download)/.test(value)) return 'Download a copy of the selected record or current view.';
        if (/^(delete|remove)/.test(value)) return 'Remove the selected item. Check the record before confirming because this action may not be reversible.';
        if (/^(edit|manage)/.test(value)) return 'Open the editing workspace to review and update this record.';
        if (/^(view|open|review)/.test(value)) return 'Open this page or record to inspect its details and available actions.';
        if (/^(close|cancel|back)/.test(value)) return 'Close this panel or return to the previous view. Unsaved changes may be discarded.';
        if (/^(log out|logout|sign out)/.test(value)) return 'End your current FindUrSch session and return to the sign-in page.';
        if (/^(send|publish|post)/.test(value)) return 'Review the content and recipients or publication settings before sending or making it visible.';
        return null;
    }

    function helpFor(element) {
        const explicit = clean(element.dataset.help || element.getAttribute('aria-description') || element.title);
        if (element.hasAttribute('title')) {
            element.removeAttribute('title');
            if (explicit && !element.dataset.help) element.dataset.help = explicit;
        }
        if (explicit) return explicit.slice(0, 260);
        const name = controlName(element);
        if (!name) return '';
        const tag = element.tagName.toLowerCase();
        const type = tag === 'input' ? element.type : '';
        if (type === 'file') return 'Choose a file from your device. Check accepted formats and the file-size limit shown nearby.';
        if (type === 'checkbox' || type === 'radio') return 'Select this option to ' + name.toLowerCase().replace(/[.!?]+$/g, '') + '.';
        if (tag === 'select') return 'Choose the option that best matches ' + name.toLowerCase() + '.';
        if (tag === 'textarea') return 'Enter the details for ' + name.toLowerCase() + '. Follow the guidance and character limit shown with the field.';
        if (tag === 'input') return 'Enter ' + name.toLowerCase() + ' here. Follow the field format and required-field guidance.';
        const action = guidance(name);
        if (action) return action;
        if (tag === 'a') return 'Open ' + name + ' to view that page or resource.';
        return 'Use this control to ' + name.charAt(0).toLowerCase() + name.slice(1).replace(/[.!?]+$/g, '') + '.';
    }

    function hide() {
        if (activeElement && previousDescription !== null) {
            if (previousDescription === '') activeElement.removeAttribute('aria-description');
            else activeElement.setAttribute('aria-description', previousDescription);
        }
        activeElement = null;
        previousDescription = null;
        tooltip.hidden = true;
    }

    function show(element) {
        if (!(element instanceof HTMLElement) || element.closest('[data-tooltip-ignore="true"]')) return;
        if (element instanceof HTMLInputElement && ['hidden', 'submit', 'reset'].includes(element.type)) return;
        const text = helpFor(element);
        if (!text) return;
        hide();
        activeElement = element;
        previousDescription = element.getAttribute('aria-description');
        element.setAttribute('aria-description', text);
        message.textContent = text;
        const rect = element.getBoundingClientRect();
        const above = rect.top > 105;
        const center = rect.left + rect.width / 2;
        const left = Math.min(Math.max(center, 155), Math.max(155, window.innerWidth - 155));
        tooltip.style.left = left + 'px';
        tooltip.style.top = (above ? Math.max(10, rect.top - 9) : Math.min(window.innerHeight - 10, rect.bottom + 9)) + 'px';
        tooltip.style.transform = above ? 'translate(-50%, -100%)' : 'translate(-50%, 0)';
        tooltip.hidden = false;
    }

    document.addEventListener('pointerover', event => {
        if (event.pointerType === 'touch') return;
        const element = event.target instanceof Element ? event.target.closest(selector) : null;
        if (element && element !== activeElement) show(element);
    }, true);
    document.addEventListener('pointerout', event => {
        if (event.pointerType === 'touch') return;
        const element = event.target instanceof Element ? event.target.closest(selector) : null;
        const next = event.relatedTarget instanceof Element ? event.relatedTarget.closest(selector) : null;
        if (element && element === activeElement && next !== element) hide();
    }, true);
    document.addEventListener('pointerdown', event => {
        if (event.pointerType !== 'touch') return;
        const element = event.target instanceof Element ? event.target.closest(selector) : null;
        if (element) show(element);
    }, true);
    document.addEventListener('focusin', event => {
        const element = event.target instanceof Element ? event.target.closest(selector) : null;
        if (element) show(element);
    }, true);
    document.addEventListener('focusout', event => {
        const element = event.target instanceof Element ? event.target.closest(selector) : null;
        if (element && element === activeElement) hide();
    }, true);
    document.addEventListener('keydown', event => { if (event.key === 'Escape') hide(); }, true);
    window.addEventListener('scroll', hide, true);
    window.addEventListener('resize', hide);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeFindUrSchContextualTooltips, { once: true });
} else {
    initializeFindUrSchContextualTooltips();
}


/**
 * A persistent help entry point for public and signed-in account screens.
 * The contextual tooltip above explains individual controls; this panel makes
 * that guidance discoverable on touch devices and for first-time visitors.
 */
function initializeFindUrSchHelpCentre() {
    if (document.documentElement.dataset.findurschHelpCentreInstalled === 'true' || !document.body) return;
    document.documentElement.dataset.findurschHelpCentreInstalled = 'true';

    const selector = 'a[href], button, input:not([type="hidden"]), select, textarea, [role="button"], [role="tab"], [data-help]';
    const clean = value => String(value || '').replace(/\s+/g, ' ').trim();
    const uiSelector = '.findursch-help-centre, .findursch-help-centre__launcher, .findursch-context-tooltip';

    function controlName(element) {
        const aria = clean(element.getAttribute('aria-label'));
        if (aria) return aria;
        const labels = element.labels ? Array.from(element.labels).map(label => clean(label.textContent)).filter(Boolean) : [];
        if (labels.length) return labels.join(' ');
        const parent = element.closest('label');
        if (parent) {
            const clone = parent.cloneNode(true);
            clone.querySelectorAll('input, select, textarea, button').forEach(child => child.remove());
            const label = clean(clone.textContent);
            if (label) return label;
        }
        return clean(element.getAttribute('placeholder') || (element.tagName === 'INPUT' ? element.value : '') || element.textContent);
    }

    function explanation(element) {
        const explicit = clean(element.dataset.help || element.getAttribute('aria-description') || element.title);
        if (explicit) return explicit;
        const name = controlName(element);
        if (!name) return '';
        const tag = element.tagName.toLowerCase();
        const type = tag === 'input' ? element.type : '';
        if (type === 'file') return 'Choose a file from your device. Check the accepted formats and file-size limit shown nearby.';
        if (type === 'checkbox' || type === 'radio') return 'Select this option to ' + name.toLowerCase().replace(/[.!?]+$/g, '') + '.';
        if (tag === 'select') return 'Choose the option that best matches ' + name.toLowerCase() + '.';
        if (tag === 'textarea') return 'Enter ' + name.toLowerCase() + ' here. Follow the field guidance and character limit shown nearby.';
        if (tag === 'input') return 'Enter ' + name.toLowerCase() + ' here. Follow the expected format and required-field guidance.';
        const value = name.toLowerCase().replace(/[.…]+$/g, '').trim();
        if (/^(search|find)/.test(value)) return 'Search using the text entered here. Clear the field to return to the full list.';
        if (/^(save|update|apply|submit)/.test(value)) return 'Review the information entered in this form, then use this action to save the changes.';
        if (/^(add|create|new)/.test(value)) return 'Open the form to add a new item. Complete required fields before saving.';
        if (/^(edit|manage)/.test(value)) return 'Open the editing workspace to review and update this record.';
        if (/^(delete|remove)/.test(value)) return 'Remove the selected item. Check the record before confirming.';
        if (/^(send|publish|post)/.test(value)) return 'Review the content and recipients or publication settings before sending or publishing.';
        if (tag === 'a') return 'Open ' + name + ' to view that page or resource.';
        return 'Use this control to ' + name.charAt(0).toLowerCase() + name.slice(1).replace(/[.!?]+$/g, '') + '.';
    }

    function pageSummary() {
        const title = clean(document.querySelector('main h1')?.textContent || document.querySelector('h1')?.textContent || document.title || 'this page');
        const lower = title.toLowerCase();
        if (lower.includes('saved school')) return 'Use this page to review schools you have saved. Open a school to see its profile, or remove it from your saved list when it is no longer relevant.';
        if (lower.includes('enquir')) return 'Review your school enquiries and their responses. Open an enquiry to see the message history and any next steps.';
        if (lower.includes('review')) return 'Review the feedback you have submitted. Check each school and review status before making changes.';
        if (lower.includes('profile')) return 'Keep your account details accurate. Update your contact information and save your changes before leaving the page.';
        if (lower.includes('school')) return 'Use this page to find, review or manage school information. Check the school name and location before submitting changes.';
        return 'Use the links, forms and actions on this page to complete the task. Each visible control can show a short explanation of what it does.';
    }

    const panel = document.createElement('section');
    panel.className = 'findursch-help-centre';
    panel.hidden = true;
    panel.setAttribute('aria-label', 'FindUrSch help centre');
    panel.innerHTML = '<header class="findursch-help-centre__head"><div><span class="findursch-help-centre__eyebrow">FINDURSCH HELP CENTRE</span><h2>How to use this page</h2><p class="findursch-help-centre__summary"></p></div><button type="button" class="findursch-help-centre__close" aria-label="Close help">×</button></header><div class="findursch-help-centre__body"><div class="findursch-help-centre__quick"><b>Quick guide</b><span>Hover over a control on a computer, or tap/focus it on a phone or keyboard, to see its explanation. Choose an item below to jump to its control.</span></div><div class="findursch-help-centre__items"></div><p class="findursch-help-centre__note">The actions available depend on your account permissions and the status of each record.</p></div>';
    document.body.appendChild(panel);

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'findursch-help-centre__launcher';
    button.dataset.tooltipIgnore = 'true';
    button.setAttribute('aria-label', 'Open FindUrSch help centre');
    button.setAttribute('aria-controls', 'findursch-help-centre-panel');
    button.setAttribute('aria-expanded', 'false');
    button.textContent = '?  Help';
    panel.id = 'findursch-help-centre-panel';
    document.body.appendChild(button);

    const summary = panel.querySelector('.findursch-help-centre__summary');
    const items = panel.querySelector('.findursch-help-centre__items');

    function renderItems() {
        const seen = new Set();
        const found = [];
        document.querySelectorAll(selector).forEach(element => {
            if (!(element instanceof HTMLElement) || element.closest(uiSelector)) return;
            if (element instanceof HTMLInputElement && ['hidden', 'submit', 'reset'].includes(element.type)) return;
            const rect = element.getBoundingClientRect();
            if (!rect.width || !rect.height || rect.bottom < 0 || rect.top > window.innerHeight * 2) return;
            const name = controlName(element);
            const text = explanation(element);
            if (!name || !text) return;
            const key = (name + '|' + text).toLowerCase();
            if (seen.has(key)) return;
            seen.add(key);
            found.push({ element, name, text });
        });
        items.replaceChildren();
        if (!found.length) {
            const empty = document.createElement('p');
            empty.className = 'findursch-help-centre__empty';
            empty.textContent = 'No visible controls were found on this page. Open an account section to see its item-by-item guidance.';
            items.appendChild(empty);
            return;
        }
        found.slice(0, 24).forEach(item => {
            const entry = document.createElement('button');
            entry.type = 'button';
            entry.className = 'findursch-help-centre__item';
            const name = document.createElement('b');
            name.textContent = item.name;
            const text = document.createElement('span');
            text.textContent = item.text;
            entry.append(name, text);
            entry.addEventListener('click', () => {
                panel.hidden = true;
                button.setAttribute('aria-expanded', 'false');
                item.element.scrollIntoView({ behavior: 'smooth', block: 'center' });
                if (typeof item.element.focus === 'function') item.element.focus({ preventScroll: true });
            });
            items.appendChild(entry);
        });
    }

    function close() {
        panel.hidden = true;
        button.setAttribute('aria-expanded', 'false');
    }

    button.addEventListener('click', () => {
        const open = panel.hidden;
        if (open) {
            const title = clean(document.querySelector('main h1')?.textContent || document.querySelector('h1')?.textContent || document.title || 'this page');
            panel.querySelector('h2').textContent = 'How to use ' + title;
            summary.textContent = pageSummary();
            renderItems();
        }
        panel.hidden = !open;
        button.setAttribute('aria-expanded', String(open));
    });
    panel.querySelector('.findursch-help-centre__close').addEventListener('click', close);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') close();
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeFindUrSchHelpCentre, { once: true });
} else {
    initializeFindUrSchHelpCentre();
}

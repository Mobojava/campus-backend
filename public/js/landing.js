(() => {
    'use strict';

    const root = document.documentElement;
    root.classList.remove('no-js');
    root.classList.add('js');

    const themeToggle = document.querySelector('[data-theme-toggle]');
    const themeColorMeta = document.querySelector('meta[name="theme-color"]');
    const themeStorageKey = 'pardis-theme';

    const syncTheme = () => {
        const isDark = root.classList.contains('dark');

        if (themeToggle) {
            const label = isDark ? 'تغییر به تم روشن' : 'تغییر به تم تاریک';
            themeToggle.setAttribute('aria-label', label);
            themeToggle.setAttribute('title', label);
            themeToggle.setAttribute('aria-pressed', String(isDark));
        }

        if (themeColorMeta) {
            themeColorMeta.setAttribute('content', isDark ? '#060610' : '#f7f5fc');
        }
    };

    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const isDark = root.classList.toggle('dark');

            try {
                localStorage.setItem(themeStorageKey, isDark ? 'dark' : 'light');
            } catch (error) {
                // Theme still switches for this visit if storage is unavailable.
            }

            syncTheme();
        });
    }

    syncTheme();

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const canHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    const persianDigits = '۰۱۲۳۴۵۶۷۸۹';
    const toPersian = (value) => String(value).replace(/\d/g, (digit) => persianDigits[Number(digit)]);

    const nav = document.querySelector('[data-nav]');
    let lastScrolled = false;

    const syncNav = () => {
        const scrolled = window.scrollY > 24;
        if (nav && scrolled !== lastScrolled) {
            nav.classList.toggle('is-scrolled', scrolled);
            lastScrolled = scrolled;
        }
    };

    const revealItems = Array.from(document.querySelectorAll('[data-reveal]'));

    if (reducedMotion || !('IntersectionObserver' in window)) {
        revealItems.forEach((item) => item.classList.add('is-in'));
    } else {
        const revealObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -12% 0px', threshold: .12 });

        revealItems.forEach((item) => revealObserver.observe(item));
    }

    const counters = Array.from(document.querySelectorAll('[data-count]'));

    const runCounter = (el) => {
        const target = Number(el.dataset.count || 0);
        if (!Number.isFinite(target) || target <= 0) {
            el.textContent = toPersian(0);
            return;
        }
        // Small totals are already meaningful at a glance; counting them
        // only flashes a zero-first animation on mobile.
        if (target < 10 || reducedMotion) {
            el.textContent = toPersian(target);
            return;
        }
        const duration = 1300;
        const start = performance.now();

        const tick = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = toPersian(Math.round(target * eased));
            if (progress < 1) {
                requestAnimationFrame(tick);
            }
        };
        requestAnimationFrame(tick);
    };

    const strip = document.querySelector('.strip');

    if (strip && 'IntersectionObserver' in window) {
        const stripObserver = new IntersectionObserver((entries) => {
            strip.classList.toggle('is-offscreen', !entries[0].isIntersecting);
        }, { rootMargin: '120px 0px' });
        stripObserver.observe(strip);
    }

    document.addEventListener('visibilitychange', () => {
        root.classList.toggle('is-paused', document.hidden);
    });

    if ('IntersectionObserver' in window && counters.length) {
        const counterObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    runCounter(entry.target);
                    counterObserver.unobserve(entry.target);
                }
            });
        }, { threshold: .5 });
        counters.forEach((counter) => counterObserver.observe(counter));
    }

    const phoneStage = document.querySelector('[data-phone-stage]');
    const windowMock = document.querySelector('[data-window]');
    const appVisual = document.querySelector('[data-app-visual]');
    const logoStack = document.querySelector('[data-logo-stack]');
    const steps = document.querySelector('[data-steps]');
    const hero = document.querySelector('.hero');

    const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

    const tilt = {
        rx: 4,
        ry: -8,
        targetRx: 4,
        targetRy: -8,
        active: false,
        raf: 0,
    };

    const writeTilt = () => {
        tilt.raf = 0;
        tilt.rx += (tilt.targetRx - tilt.rx) * .12;
        tilt.ry += (tilt.targetRy - tilt.ry) * .12;

        if (phoneStage) {
            phoneStage.style.setProperty('--rx', `${tilt.rx.toFixed(2)}deg`);
            phoneStage.style.setProperty('--ry', `${tilt.ry.toFixed(2)}deg`);
        }

        const settled = Math.abs(tilt.rx - tilt.targetRx) < .01 && Math.abs(tilt.ry - tilt.targetRy) < .01;
        if (!settled) {
            tilt.raf = requestAnimationFrame(writeTilt);
        }
    };

    const scheduleTilt = () => {
        if (!tilt.raf) {
            tilt.raf = requestAnimationFrame(writeTilt);
        }
    };

    if (phoneStage && canHover && !reducedMotion) {
        const heroVisual = phoneStage.closest('.hero-visual') || phoneStage.parentElement;

        heroVisual.addEventListener('pointermove', (event) => {
            const rect = heroVisual.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width - .5;
            const y = (event.clientY - rect.top) / rect.height - .5;
            tilt.targetRy = -8 + x * 14;
            tilt.targetRx = 4 - y * 12;
            scheduleTilt();
        }, { passive: true });

        heroVisual.addEventListener('pointerleave', () => {
            tilt.targetRx = 4;
            tilt.targetRy = -8;
            scheduleTilt();
        }, { passive: true });
    }

    let frameRequested = false;
    const writtenVars = new WeakMap();

    const setVar = (el, name, value) => {
        let cache = writtenVars.get(el);
        if (!cache) {
            cache = {};
            writtenVars.set(el, cache);
        }
        if (cache[name] === value) {
            return;
        }
        cache[name] = value;
        el.style.setProperty(name, value);
    };

    const inView = (rect, margin = 160) => rect.bottom > -margin && rect.top < window.innerHeight + margin;

    const syncScroll = () => {
        frameRequested = false;
        const wide = window.innerWidth > 720;

        if (wide && hero && phoneStage) {
            const rect = hero.getBoundingClientRect();
            if (inView(rect)) {
                const progress = clamp((window.innerHeight - rect.top) / (rect.height + window.innerHeight), 0, 1);
                setVar(phoneStage, '--shift', `${((progress - .5) * 46).toFixed(1)}px`);
            }
        }

        if (wide && windowMock && !reducedMotion) {
            const rect = windowMock.getBoundingClientRect();
            if (inView(rect)) {
                const progress = clamp(1 - (rect.top + rect.height * .3) / window.innerHeight, 0, 1);
                setVar(windowMock, '--win-ry', `${(-8 + progress * 12).toFixed(2)}deg`);
                setVar(windowMock, '--win-rx', `${(3 - progress * 3).toFixed(2)}deg`);
            }
        }

        if (wide && logoStack && appVisual && !reducedMotion) {
            const rect = appVisual.getBoundingClientRect();
            if (inView(rect)) {
                const progress = clamp((window.innerHeight - rect.top) / (window.innerHeight + rect.height), 0, 1);
                setVar(logoStack, '--ary', `${(-20 + progress * 34).toFixed(2)}deg`);
                setVar(logoStack, '--arx', `${(12 - progress * 9).toFixed(2)}deg`);
            }
        }

        if (steps && !reducedMotion) {
            const rect = steps.getBoundingClientRect();
            if (inView(rect)) {
                const flow = clamp((window.innerHeight * .78 - rect.top) / rect.height, 0, 1);
                setVar(steps, '--flow', flow.toFixed(3));
            }
        }

        syncNav();
    };

    const requestScrollSync = () => {
        if (!frameRequested) {
            frameRequested = true;
            requestAnimationFrame(syncScroll);
        }
    };

    window.addEventListener('scroll', requestScrollSync, { passive: true });
    window.addEventListener('resize', requestScrollSync, { passive: true });
    syncScroll();

    if (canHover && !reducedMotion) {
        const features = Array.from(document.querySelectorAll('[data-feature]'));

        features.forEach((card) => {
            card.addEventListener('pointermove', (event) => {
                const rect = card.getBoundingClientRect();
                const x = (event.clientX - rect.left) / rect.width - .5;
                const y = (event.clientY - rect.top) / rect.height - .5;
                card.style.setProperty('--fy', `${(x * 6).toFixed(2)}deg`);
                card.style.setProperty('--fx', `${(-y * 6).toFixed(2)}deg`);
            }, { passive: true });

            card.addEventListener('pointerleave', () => {
                card.style.setProperty('--fy', '0deg');
                card.style.setProperty('--fx', '0deg');
            }, { passive: true });
        });
    }
})();

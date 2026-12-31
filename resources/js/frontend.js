import '../css/frontend.css';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const initCourseTabs = () => {
    document.querySelectorAll('[data-course-tabs]').forEach((wrapper) => {
        const nav = wrapper.querySelector('[data-course-tablist]');
        const links = Array.from(wrapper.querySelectorAll('[data-course-tab]'));

        if (!nav || links.length === 0) {
            return;
        }

        const prev = wrapper.querySelector('[data-course-tabs-prev]');
        const next = wrapper.querySelector('[data-course-tabs-next]');
        let currentTarget = links.find((link) => link.getAttribute('aria-current') === 'true')?.dataset.tabTarget ?? null;

        const setScrollState = () => {
            const max = Math.max(0, nav.scrollWidth - nav.clientWidth);
            const canLeft = nav.scrollLeft > 4;
            const canRight = nav.scrollLeft < max - 4;

            wrapper.dataset.canScrollLeft = canLeft ? 'true' : 'false';
            wrapper.dataset.canScrollRight = canRight ? 'true' : 'false';

            if (prev) {
                prev.disabled = !canLeft;
                prev.tabIndex = canLeft ? 0 : -1;
            }

            if (next) {
                next.disabled = !canRight;
                next.tabIndex = canRight ? 0 : -1;
            }
        };

        const centerTab = (link, behavior) => {
            const targetLeft = link.offsetLeft - (nav.clientWidth - link.offsetWidth) / 2;

            nav.scrollTo({
                left: Math.max(0, targetLeft),
                behavior,
            });
        };

        const setActive = (target, shouldScroll = false) => {
            const changed = currentTarget !== target;
            let activeLink = null;

            links.forEach((link) => {
                const isActive = link.dataset.tabTarget === target;

                if (isActive) {
                    link.setAttribute('aria-current', 'true');
                    activeLink = link;
                } else {
                    link.removeAttribute('aria-current');
                }
            });

            currentTarget = target;

            if (shouldScroll && activeLink && changed) {
                centerTab(activeLink, prefersReducedMotion ? 'auto' : 'smooth');
            }
        };

        const scrollTabs = (direction) => {
            const amount = Math.max(160, nav.clientWidth * 0.6);

            nav.scrollBy({
                left: direction * amount,
                behavior: prefersReducedMotion ? 'auto' : 'smooth',
            });
        };

        prev?.addEventListener('click', () => scrollTabs(-1));
        next?.addEventListener('click', () => scrollTabs(1));

        links.forEach((link) => {
            link.addEventListener('click', () => {
                const target = link.dataset.tabTarget;

                if (target) {
                    setActive(target);
                }
            });
        });

        const sections = links
            .map((link) => document.getElementById(link.dataset.tabTarget ?? ''))
            .filter(Boolean);

        if ('IntersectionObserver' in window && sections.length > 0) {
            const visibility = new Map();

            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    visibility.set(entry.target.id, entry.isIntersecting);
                });

                const activeSection = sections.find((section) => visibility.get(section.id));

                if (activeSection) {
                    setActive(activeSection.id, true);
                }
            }, {
                rootMargin: '-120px 0px -55% 0px',
                threshold: 0,
            });

            sections.forEach((section) => observer.observe(section));
        }

        nav.addEventListener('scroll', setScrollState, { passive: true });
        window.addEventListener('resize', setScrollState);
        setScrollState();

        const initialHash = window.location.hash.replace('#', '');
        if (initialHash && links.some((link) => link.dataset.tabTarget === initialHash)) {
            setActive(initialHash, true);
            const activeLink = links.find((link) => link.dataset.tabTarget === initialHash);
            if (activeLink) {
                centerTab(activeLink, 'auto');
                setScrollState();
            }
        }
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCourseTabs);
} else {
    initCourseTabs();
}

/**
 * Motion design — slow and cinematic (cahier des charges §6.4).
 * Durations 1 → 1.6 s, soft easings (power2.out / expo.out).
 * Everything is skipped when the visitor prefers reduced motion.
 *
 * Markup API (data attributes):
 *   data-hero / data-hero-media / data-hero-line   Hero: slow de-zoom, line-by-line title, parallax
 *   data-reveal="fade-up"                          Fades up when scrolled into view
 *   data-reveal-group + data-reveal="clip"         Images revealed bottom → top, staggered 0.15 s
 *   data-parallax="0.15"                           Soft parallax (fraction of the element height)
 *   data-words                                     Text fading in word by word while scrolling
 *   data-tilt                                      Slight tilt on hover (desktop only)
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

gsap.registerPlugin(ScrollTrigger);

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const root = document.documentElement;

function smoothScroll() {
    const lenis = new Lenis({ duration: 1.2, easing: (t) => 1 - Math.pow(1 - t, 4) });
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add((time) => lenis.raf(time * 1000));
    gsap.ticker.lagSmoothing(0);

    // Anchor links (#four…) glide instead of jumping.
    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href*="#"]');
        if (!link || link.origin !== location.origin || link.pathname !== location.pathname) return;
        const target = document.querySelector(link.hash);
        if (!target) return;
        event.preventDefault();
        lenis.scrollTo(target, { offset: -72 });
        history.replaceState(null, '', link.hash);
    });

    return lenis;
}

function hero() {
    document.querySelectorAll('[data-hero]').forEach((hero) => {
        const media = hero.querySelector('[data-hero-media]');
        const lines = hero.querySelectorAll('[data-hero-line]');
        const fades = hero.querySelectorAll('[data-hero-fade]');

        const tl = gsap.timeline({ defaults: { ease: 'expo.out' } });
        if (media) tl.fromTo(media, { scale: 1.15 }, { scale: 1, duration: 2.5 }, 0);
        tl.fromTo(lines, { y: 0, yPercent: 110 }, { y: 0, yPercent: 0, duration: 1.4, stagger: 0.12 }, 0.2);
        tl.fromTo(fades, { autoAlpha: 0, y: 24 }, { autoAlpha: 1, y: 0, duration: 1.2, ease: 'power2.out', stagger: 0.1 }, 0.7);

        if (media) {
            gsap.to(media, {
                yPercent: 12,
                ease: 'none',
                scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: true },
            });
        }
    });
}

function reveals() {
    gsap.utils.toArray('[data-reveal="fade-up"]').forEach((el) => {
        gsap.fromTo(
            el,
            { autoAlpha: 0, y: 40 },
            { autoAlpha: 1, y: 0, duration: 1.2, ease: 'power2.out', scrollTrigger: { trigger: el, start: 'top 85%', once: true } },
        );
    });

    gsap.utils.toArray('[data-reveal-group]').forEach((group) => {
        const items = group.querySelectorAll('[data-reveal="clip"]');
        gsap.fromTo(
            items,
            { clipPath: 'inset(100% 0% 0% 0%)', autoAlpha: 1 },
            {
                clipPath: 'inset(0% 0% 0% 0%)',
                duration: 1.4,
                ease: 'expo.out',
                stagger: 0.15,
                scrollTrigger: { trigger: group, start: 'top 80%', once: true },
            },
        );
    });
}

function parallax() {
    gsap.utils.toArray('[data-parallax]').forEach((el) => {
        const amount = Number(el.dataset.parallax) || 0.15;
        gsap.fromTo(
            el,
            { yPercent: -amount * 50 },
            {
                yPercent: amount * 50,
                ease: 'none',
                scrollTrigger: { trigger: el.parentElement, start: 'top bottom', end: 'bottom top', scrub: true },
            },
        );
    });
}

function words() {
    gsap.utils.toArray('[data-words]').forEach((el) => {
        const text = el.textContent.trim().split(/\s+/);
        el.setAttribute('aria-label', el.textContent.trim());
        el.innerHTML = text.map((w) => `<span class="word" aria-hidden="true">${w}</span>`).join(' ');

        gsap.fromTo(
            el.querySelectorAll('.word'),
            { opacity: 0.15 },
            { opacity: 1, ease: 'none', stagger: 0.05, scrollTrigger: { trigger: el, start: 'top 80%', end: 'bottom 45%', scrub: true } },
        );
    });
}

function tilt() {
    if (!window.matchMedia('(hover: hover)').matches) return;

    document.querySelectorAll('[data-tilt]').forEach((el) => {
        el.addEventListener('mousemove', (event) => {
            const rect = el.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width - 0.5;
            const y = (event.clientY - rect.top) / rect.height - 0.5;
            gsap.to(el, { rotateY: x * 4, rotateX: -y * 4, duration: 0.8, ease: 'power2.out', transformPerspective: 900 });
        });
        el.addEventListener('mouseleave', () => gsap.to(el, { rotateX: 0, rotateY: 0, duration: 1.2, ease: 'expo.out' }));
    });
}

/** Short page fade (0.4 s) when following an internal link. */
function pageTransitions() {
    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (
            !link || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || link.target === '_blank' ||
            link.origin !== location.origin || link.hash || link.hasAttribute('download') || link.pathname.startsWith('/admin')
        ) {
            return;
        }
        event.preventDefault();
        gsap.to('main', { autoAlpha: 0, duration: 0.4, ease: 'power2.out', onComplete: () => (location.href = link.href) });
    });

    // Coming back with the browser "back" button restores a visible page.
    window.addEventListener('pageshow', (event) => event.persisted && gsap.set('main', { autoAlpha: 1 }));
}

function start() {
    window.__motionReady = true;

    if (reduceMotion) {
        root.classList.remove('motion');
        return;
    }

    smoothScroll();
    hero();
    reveals();
    parallax();
    words();
    tilt();
    pageTransitions();
    gsap.fromTo('main', { autoAlpha: 0 }, { autoAlpha: 1, duration: 0.4, ease: 'power2.out' });

    // Initial hidden states are now owned by GSAP.
    requestAnimationFrame(() => root.classList.remove('motion'));
    window.addEventListener('load', () => ScrollTrigger.refresh());
}

start();

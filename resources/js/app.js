import Lenis from 'lenis';

const frameCount = 192;
const frameCache = new Map();
const sequenceSection = document.querySelector('#sequence-section');
const sequenceImage = document.querySelector('#sequence-image');
const heroContent = document.querySelector('#hero-content');
const productCard = document.querySelector('#product-card');
const scrollCue = document.querySelector('#scroll-cue');
const topbar = document.querySelector('#topbar');
let targetFrameIndex = -1;
let displayedFrameIndex = -1;
let lastFrameIndex = -1;
let lastTopbarState = false;
let sequenceMetrics = { top: 0, height: 0, viewport: window.innerHeight };
let scrollUpdateFrame;

function framePath(index) {
    const root = window.matchMedia('(max-width: 820px)').matches
        ? sequenceImage.dataset.mobileRoot
        : sequenceImage.dataset.desktopRoot;

    return `${root}/ezgif-frame-${String(index + 1).padStart(3, '0')}.jpg`;
}

function clamp(value, minimum, maximum) {
    return Math.min(Math.max(value, minimum), maximum);
}

function measureSequence() {
    if (!sequenceSection) {
        return;
    }

    sequenceMetrics = {
        top: sequenceSection.offsetTop,
        height: sequenceSection.offsetHeight,
        viewport: window.innerHeight,
    };
}

function displayFrame(index, image) {
    if (!sequenceImage || index !== targetFrameIndex) {
        return;
    }

    sequenceImage.src = image.src;
    displayedFrameIndex = index;
}

function requestFrame(index) {
    if (!sequenceImage || index < 0 || index >= frameCount || frameCache.has(index)) {
        return;
    }

    const image = new Image();
    image.decoding = 'async';
    image.onload = () => {
        if (index === targetFrameIndex) {
            displayFrame(index, image);
        }
    };
    image.onerror = () => {
        console.error(`Unable to load hero frame ${index + 1}.`);
    };
    image.src = framePath(index);
    frameCache.set(index, image);
}

function showFrame(index, direction) {
    if (!sequenceImage) {
        return;
    }

    targetFrameIndex = index;
    if (index === displayedFrameIndex) {
        return;
    }

    const image = frameCache.get(index);

    if (image?.complete && image.naturalWidth > 0) {
        displayFrame(index, image);
    } else {
        requestFrame(index);
    }

    requestFrame(index + direction);
    requestFrame(index + direction * 2);
    requestFrame(index - direction);

    frameCache.forEach((_, cachedIndex) => {
        if (Math.abs(cachedIndex - index) > 3) {
            frameCache.delete(cachedIndex);
        }
    });
}

function updateSequence(scrollPosition = window.scrollY) {
    if (!sequenceSection) {
        return;
    }

    const scrollableDistance = sequenceMetrics.height - sequenceMetrics.viewport;
    const progress = scrollableDistance > 0
        ? clamp((scrollPosition - sequenceMetrics.top) / scrollableDistance, 0, 1)
        : 0;
    const frameIndex = clamp(Math.floor(progress * (frameCount - 1)), 0, frameCount - 1);

    if (sequenceImage) {
        if (frameIndex !== lastFrameIndex) {
            showFrame(frameIndex, frameIndex >= lastFrameIndex ? 1 : -1);
            lastFrameIndex = frameIndex;
        }
        sequenceImage.style.transform = `scale(${1.02 + progress * 0.025})`;
    }

    const heroOpacity = clamp(1 - progress / 0.23, 0, 1);
    const heroMove = progress * 90;
    if (heroContent) {
        heroContent.style.opacity = heroOpacity;
        heroContent.style.transform = `translateY(calc(-44% - ${heroMove}px))`;
    }

    const cardProgress = clamp((progress - 0.43) / 0.19, 0, 1);
    if (productCard) {
        productCard.style.opacity = cardProgress;
        productCard.style.transform = `translate(-50%, -42%) translateY(${35 * (1 - cardProgress)}px)`;
    }

    if (scrollCue) {
        scrollCue.style.opacity = clamp(1 - progress / 0.12, 0, 1);
    }

    if (topbar) {
        const isScrolled = scrollPosition > sequenceMetrics.viewport * 0.82;
        if (isScrolled !== lastTopbarState) {
            topbar.classList.toggle('scrolled', isScrolled);
            lastTopbarState = isScrolled;
        }
    }
}

function scheduleSequenceUpdate() {
    if (scrollUpdateFrame) {
        return;
    }

    scrollUpdateFrame = window.requestAnimationFrame(() => {
        scrollUpdateFrame = undefined;
        updateSequence();
    });
}

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const lenisAllowed = document.body.dataset.lenis !== 'off';
let lenis;
let animationFrame;

function startLenis() {
    if (!lenisAllowed || lenis) {
        return;
    }

    window.removeEventListener('scroll', scheduleSequenceUpdate);
    lenis = new Lenis({ anchors: true });
    lenis.on('scroll', ({ scroll }) => updateSequence(scroll));

    function animate(time) {
        lenis.raf(time);
        animationFrame = window.requestAnimationFrame(animate);
    }

    animationFrame = window.requestAnimationFrame(animate);
}

function stopLenis() {
    if (!lenis) {
        return;
    }

    window.cancelAnimationFrame(animationFrame);
    lenis.destroy();
    lenis = undefined;
    window.addEventListener('scroll', scheduleSequenceUpdate, { passive: true });
    measureSequence();
    updateSequence();
}

if (lenisAllowed && !reducedMotion.matches) {
    startLenis();
} else {
    window.addEventListener('scroll', scheduleSequenceUpdate, { passive: true });
}

reducedMotion.addEventListener('change', (event) => {
    if (event.matches) {
        stopLenis();
    } else {
        startLenis();
    }
});

window.addEventListener('resize', () => {
    measureSequence();
    frameCache.clear();
    displayedFrameIndex = -1;
    lastFrameIndex = -1;
    updateSequence(lenis?.animatedScroll ?? window.scrollY);
});
measureSequence();
updateSequence();

if ('IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.14 });

    document.querySelectorAll('.reveal').forEach((element) => revealObserver.observe(element));
} else {
    document.querySelectorAll('.reveal').forEach((element) => element.classList.add('visible'));
}

const showcase = document.querySelector('.scroll-showcase');
const showcaseSteps = document.querySelectorAll('[data-showcase-step]');
const showcaseImages = document.querySelectorAll('[data-showcase-image]');
const showcaseProgress = document.querySelectorAll('[data-showcase-progress]');

if (showcase && showcaseSteps.length > 0 && 'IntersectionObserver' in window) {
    const showcaseObserver = new IntersectionObserver((entries) => {
        const activeEntry = entries
            .filter((entry) => entry.isIntersecting)
            .sort((first, second) => second.intersectionRatio - first.intersectionRatio)[0];

        if (!activeEntry) {
            return;
        }

        const activeIndex = activeEntry.target.dataset.showcaseStep;
        showcaseImages.forEach((image) => {
            image.classList.toggle('active', image.dataset.showcaseImage === activeIndex);
        });
        showcaseProgress.forEach((indicator) => {
            indicator.classList.toggle('active', indicator.dataset.showcaseProgress === activeIndex);
        });
    }, { rootMargin: '-34% 0px -34% 0px', threshold: [0, 0.25, 0.5, 0.75, 1] });

    showcaseSteps.forEach((step) => showcaseObserver.observe(step));
    showcase.classList.add('showcase-ready');
}

window.addEventListener('pagehide', () => {
    if (animationFrame) {
        window.cancelAnimationFrame(animationFrame);
    }

    if (scrollUpdateFrame) {
        window.cancelAnimationFrame(scrollUpdateFrame);
    }

    lenis?.destroy();
});

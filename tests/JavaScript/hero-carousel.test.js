import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';

const applicationScript = readFileSync(new URL('../../resources/js/app.js', import.meta.url), 'utf8');

class TestClassList {
    values = new Set();

    add(name) {
        this.values.add(name);
    }

    remove(name) {
        this.values.delete(name);
    }

    toggle(name, force = !this.values.has(name)) {
        force ? this.values.add(name) : this.values.delete(name);
        return force;
    }

    contains(name) {
        return this.values.has(name);
    }
}

class TestElement {
    classList = new TestClassList();
    attributes = new Map();
    listeners = new Map();
    textContent = '';

    addEventListener(name, callback) {
        this.listeners.set(name, callback);
    }

    dispatch(name, event = {}) {
        this.listeners.get(name)?.(event);
    }

    setAttribute(name, value) {
        this.attributes.set(name, String(value));
    }

    removeAttribute(name) {
        this.attributes.delete(name);
    }

    getAttribute(name) {
        return this.attributes.get(name) ?? null;
    }

    contains() {
        return false;
    }
}

class TestImage extends TestElement {
    complete = true;
    naturalWidth = 100;
    loading = '';
    fetchPriority = '';
    alt = '';
    onload = null;
    onerror = null;
    #src = '';

    constructor(brokenSources) {
        super();
        this.brokenSources = brokenSources;
    }

    set src(value) {
        this.#src = value;
        this.complete = false;
        this.naturalWidth = 0;

        queueMicrotask(() => {
            this.complete = true;

            if (this.brokenSources.has(value)) {
                this.onerror?.();
                return;
            }

            this.naturalWidth = 100;
            this.onload?.();
        });
    }

    get src() {
        return this.#src;
    }
}

function makeCarousel(slides, { brokenSources = [], initialImageBroken = false, reducedMotion = false } = {}) {
    const broken = new Set(brokenSources);
    const images = [new TestImage(broken), new TestImage(broken)];
    const indicators = slides.map(() => new TestElement());
    const previous = new TestElement();
    const next = new TestElement();
    const status = new TestElement();
    const carousel = new TestElement();
    const timers = new Map();
    let timerId = 0;

    images[0].classList.add('is-active');
    carousel.dataset = { slides: JSON.stringify(slides) };
    carousel.querySelectorAll = (selector) => selector === '.home-carousel-image' ? images : indicators;
    carousel.querySelector = (selector) => ({
        '.home-carousel-previous': previous,
        '.home-carousel-next': next,
        '[data-carousel-status]': status,
    })[selector] ?? null;

    if (initialImageBroken) {
        images[0].complete = false;
        images[0].naturalWidth = 0;
        images[0].src = slides[0].src;
    }

    const window = {
        matchMedia: () => ({ matches: reducedMotion }),
        setTimeout(callback, delay) {
            const id = ++timerId;
            timers.set(id, { callback, delay });
            return id;
        },
        clearTimeout(id) {
            timers.delete(id);
        },
    };
    const document = {
        querySelector: () => null,
        querySelectorAll: (selector) => selector === '[data-hero-carousel]' ? [carousel] : [],
    };
    const deterministicMath = Object.create(Math);
    deterministicMath.random = () => 0.999999;

    runInNewContext(applicationScript, {
        document,
        window,
        queueMicrotask,
        JSON,
        Math: deterministicMath,
        Array,
        Set,
        String,
    });

    return {
        carousel,
        images,
        indicators,
        next,
        previous,
        status,
        timers,
        async flush() {
            await new Promise((resolve) => setImmediate(resolve));
        },
        async advance(delay = 6000) {
            const entry = [...timers.entries()].find(([, timer]) => timer.delay === delay);
            assert.ok(entry, `No hay temporizador de ${delay} ms`);
            timers.delete(entry[0]);
            entry[1].callback();
            await this.flush();
        },
    };
}

const eightSlides = [
    'campanya-bicicletas.png',
    'charla-insti.jpg',
    'Collage-solidario-carrusel.png',
    'mercadillo-solidario.jpg',
    'solidaridad-distribucion.png',
    'solifest.png',
    'taller-inf.jpg',
    'voluntariado-logistica.png',
].map((filename, index) => ({ src: `/slides/${filename}`, alt: `Fotografía ${index + 1}` }));

test('next, previous and indicators navigate the full slide set manually', async () => {
    const carousel = makeCarousel(eightSlides);

    carousel.next.dispatch('click');
    await carousel.flush();
    assert.match(carousel.status.textContent, /^Fotografía 2 de 8:/);

    carousel.previous.dispatch('click');
    await carousel.flush();
    assert.match(carousel.status.textContent, /^Fotografía 1 de 8:/);

    carousel.indicators[7].dispatch('click');
    await carousel.flush();
    assert.match(carousel.status.textContent, /^Fotografía 8 de 8:/);

    for (let index = 0; index < eightSlides.length; index += 1) {
        carousel.indicators[index].dispatch('click');
        await carousel.flush();

        const activeImage = carousel.images.find((image) => image.classList.contains('is-active'));
        assert.equal(activeImage.src, eightSlides[index].src);
    }
});

test('autoplay advances even with reduced motion requested and the pointer over the carousel', async () => {
    const carousel = makeCarousel(eightSlides, { reducedMotion: true });

    carousel.carousel.dispatch('mouseenter');

    for (let index = 1; index < eightSlides.length; index += 1) {
        await carousel.advance();
        assert.match(carousel.status.textContent, new RegExp(`^Fotografía ${index + 1} de 8:`));
    }

    await carousel.advance();
    assert.match(carousel.status.textContent, /^Fotografía 1 de 8:/);
    assert.equal(carousel.timers.size, 1);
});

test('a failed slide is skipped without preventing subsequent autoplay', async () => {
    const carousel = makeCarousel(eightSlides, { brokenSources: ['/slides/charla-insti.jpg'] });

    await carousel.advance();

    assert.match(carousel.status.textContent, /^Fotografía 3 de 8:/);
    assert.equal(carousel.images[1].src, '/slides/Collage-solidario-carrusel.png');
    assert.equal(carousel.timers.size, 1);
});

test('an initially broken image advances to the next valid slide', async () => {
    const carousel = makeCarousel(eightSlides, {
        brokenSources: ['/slides/campanya-bicicletas.png'],
        initialImageBroken: true,
    });

    await carousel.flush();

    assert.match(carousel.status.textContent, /^Fotografía 2 de 8:/);
    assert.equal(carousel.images[1].src, '/slides/charla-insti.jpg');
    assert.equal(carousel.timers.size, 1);
});

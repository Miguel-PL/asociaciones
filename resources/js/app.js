const menuToggle = document.querySelector('.site-menu-toggle');
const siteNavigation = document.querySelector('#site-navigation');

if (menuToggle && siteNavigation) {
    menuToggle.addEventListener('click', () => {
        const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
        menuToggle.setAttribute('aria-expanded', String(!isOpen));
        menuToggle.setAttribute('aria-label', isOpen ? 'Abrir menú' : 'Cerrar menú');
        siteNavigation.classList.toggle('is-open', !isOpen);
    });

    siteNavigation.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', 'Abrir menú');
            siteNavigation.classList.remove('is-open');
        }
    });
}

document.querySelectorAll('[data-hero-carousel]').forEach((carousel) => {
    let slides;

    try {
        slides = JSON.parse(carousel.dataset.slides ?? '[]');
    } catch {
        return;
    }

    if (!Array.isArray(slides) || slides.length < 2) return;

    const images = [...carousel.querySelectorAll('.home-carousel-image')];
    const indicators = [...carousel.querySelectorAll('.home-carousel-indicator')];
    const status = carousel.querySelector('[data-carousel-status]');
    let order = slides.map((_, index) => index);
    const failedSlides = new Set();
    let position = 0;
    let activeLayer = 0;
    let timer;
    let interactionTimer;
    let pausedForInteraction = false;
    let pausedByFocus = false;

    const shuffle = (items) => {
        const result = [...items];
        for (let index = result.length - 1; index > 0; index -= 1) {
            const swap = Math.floor(Math.random() * (index + 1));
            [result[index], result[swap]] = [result[swap], result[index]];
        }
        return result;
    };

    const updateIndicators = () => {
        indicators.forEach((indicator, index) => {
            const current = index === position;
            indicator.classList.toggle('is-active', current);
            indicator.setAttribute('aria-current', String(current));
        });
    };

    const show = (nextPosition, failedAttempts = 0) => {
        let candidatePosition = nextPosition;
        let skippedSlides = 0;

        while (failedSlides.has(order[candidatePosition]) && skippedSlides < order.length) {
            candidatePosition = (candidatePosition + 1) % order.length;
            skippedSlides += 1;
        }

        if (skippedSlides === order.length) return;

        const nextLayer = 1 - activeLayer;
        const slideIndex = order[candidatePosition];
        const slide = slides[slideIndex];
        const image = images[nextLayer];

        image.onload = () => {
            image.onload = null;
            image.onerror = null;
            image.classList.add('is-active');
            images[activeLayer].classList.remove('is-active');
            images[activeLayer].setAttribute('aria-hidden', 'true');
            image.removeAttribute('aria-hidden');
            position = candidatePosition;
            activeLayer = nextLayer;
            updateIndicators();
            if (status) status.textContent = `Fotografía ${position + 1} de ${slides.length}: ${slide.alt}`;
            schedule();
        };
        image.onerror = () => {
            image.onload = null;
            image.onerror = null;
            failedSlides.add(slideIndex);

            // Una ruta estática ausente no debe detener el resto del carrusel.
            if (failedAttempts + 1 < order.length) {
                let followingPosition = (candidatePosition + 1) % order.length;

                if (followingPosition === position) {
                    followingPosition = (followingPosition + 1) % order.length;
                }

                show(followingPosition, failedAttempts + 1);
            }
        };
        image.src = slide.src;
        image.alt = slide.alt;
        image.removeAttribute('aria-hidden');
        image.loading = 'eager';
        image.fetchPriority = 'low';
        if (image.complete && image.naturalWidth > 0) image.onload();
    };

    const initialImage = images[activeLayer];
    const handleInitialImageError = () => {
        initialImage.onerror = null;
        failedSlides.add(order[position]);

        if (failedSlides.size < order.length) {
            show((position + 1) % order.length, 1);
        }
    };

    initialImage.onerror = handleInitialImageError;
    if (initialImage.complete && initialImage.naturalWidth === 0) handleInitialImageError();

    const move = (direction) => {
        let nextPosition = position + direction;
        if (nextPosition >= order.length) {
            const previousSlide = order[position];
            order = shuffle(slides.map((_, index) => index));
            if (order.length > 1 && order[0] === previousSlide) {
                const different = order.findIndex((index) => index !== previousSlide);
                [order[0], order[different]] = [order[different], order[0]];
            }
            nextPosition = 0;
        } else if (nextPosition < 0) {
            nextPosition = order.length - 1;
        }
        show(nextPosition);
    };

    const schedule = () => {
        window.clearTimeout(timer);
        if (failedSlides.size >= order.length - 1 || pausedForInteraction || pausedByFocus) return;
        timer = window.setTimeout(() => move(1), 6000);
    };

    const pauseBriefly = () => {
        pausedForInteraction = true;
        window.clearTimeout(interactionTimer);
        window.clearTimeout(timer);
        interactionTimer = window.setTimeout(() => {
            pausedForInteraction = false;
            schedule();
        }, 6000);
    };

    carousel.querySelector('.home-carousel-previous')?.addEventListener('click', () => {
        pauseBriefly();
        move(-1);
        schedule();
    });
    carousel.querySelector('.home-carousel-next')?.addEventListener('click', () => {
        pauseBriefly();
        move(1);
        schedule();
    });
    indicators.forEach((indicator, index) => indicator.addEventListener('click', () => {
        pauseBriefly();
        show(index);
        schedule();
    }));

    carousel.addEventListener('focusin', () => {
        pausedByFocus = true;
        schedule();
    });
    carousel.addEventListener('focusout', (event) => {
        if (!carousel.contains(event.relatedTarget)) {
            pausedByFocus = false;
            schedule();
        }
    });

    schedule();
});

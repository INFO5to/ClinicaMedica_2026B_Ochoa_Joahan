(() => {
    const root = document.querySelector('[data-medical-guides]');
    if (!root) return;
    const slides = Array.from(root.querySelectorAll('[data-guide-slide]'));
    const dots = Array.from(root.querySelectorAll('[data-guide-index]'));
    const pause = root.querySelector('[data-guide-pause]');
    if (slides.length < 2 || !pause) return;

    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let index = 0;
    let paused = motion.matches;
    let timer = null;
    let animation = null;

    function show(next) {
        if (next === index || next < 0 || next >= slides.length) return;
        if (animation) animation.cancel();
        slides[index].hidden = true;
        index = next;
        slides[index].hidden = false;
        dots.forEach((dot, number) => {
            if (number === index) dot.setAttribute('aria-current', 'true');
            else dot.removeAttribute('aria-current');
        });
        if (!motion.matches && typeof slides[index].animate === 'function') {
            animation = slides[index].animate([
                { opacity: 0, transform: 'translateY(15px)' },
                { opacity: 1, transform: 'translateY(0)' }
            ], { duration: 500, easing: 'cubic-bezier(.22,1,.36,1)' });
        }
    }

    function schedule() {
        window.clearInterval(timer);
        timer = null;
        pause.textContent = paused ? 'Reanudar guías' : 'Pausar guías';
        pause.setAttribute('aria-pressed', String(paused));
        if (!paused && !document.hidden) {
            timer = window.setInterval(() => show((index + 1) % slides.length), 5000);
        }
    }

    pause.addEventListener('click', () => { paused = !paused; schedule(); });
    dots.forEach((dot, number) => dot.addEventListener('click', () => {
        show(number);
        schedule();
    }));
    document.addEventListener('visibilitychange', schedule);
    motion.addEventListener('change', event => {
        if (event.matches) {
            paused = true;
            if (animation) animation.cancel();
            schedule();
        }
    });
    window.addEventListener('pagehide', () => window.clearInterval(timer));
    window.addEventListener('pageshow', schedule);
    schedule();
})();

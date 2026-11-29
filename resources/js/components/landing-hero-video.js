const video = document.querySelector('[data-landing-video]');

if (video) {
    const toggle = document.querySelector('[data-landing-video-toggle]');
    const toggleIcon = document.querySelector('[data-landing-video-toggle-icon]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let pausedByUser = false;

    const syncToggle = () => {
        toggle.setAttribute('aria-pressed', String(pausedByUser));
        toggle.setAttribute('aria-label', pausedByUser ? 'تشغيل فيديو الخلفية' : 'إيقاف فيديو الخلفية');
        toggleIcon.textContent = pausedByUser ? '▶' : 'Ⅱ';
    };

    const stopForReducedMotion = () => {
        video.pause();
        video.classList.add('is-loading');
        toggle.hidden = true;
    };

    const startVideo = async () => {
        if (reducedMotion.matches || pausedByUser) return;

        try {
            await video.play();
            video.classList.remove('is-loading');
            toggle.hidden = false;
        } catch {
            video.classList.add('is-loading');
            toggle.hidden = true;
        }
    };

    video.addEventListener('error', () => {
        video.classList.add('is-loading');
        toggle.hidden = true;
    });

    toggle.addEventListener('click', () => {
        pausedByUser = !pausedByUser;
        syncToggle();

        if (pausedByUser) {
            video.pause();
            return;
        }

        startVideo();
    });

    reducedMotion.addEventListener('change', () => {
        if (reducedMotion.matches) {
            stopForReducedMotion();
            return;
        }

        if (!pausedByUser) startVideo();
    });

    syncToggle();
    if (reducedMotion.matches) {
        stopForReducedMotion();
    } else {
        startVideo();
    }
}

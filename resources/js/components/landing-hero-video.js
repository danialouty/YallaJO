const video = document.querySelector('[data-landing-video]');

if (video) {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    const stopForReducedMotion = () => {
        video.pause();
        video.classList.add('is-loading');
    };

    const startVideo = async () => {
        if (reducedMotion.matches) return;

        try {
            await video.play();
            video.classList.remove('is-loading');
        } catch {
            video.classList.add('is-loading');
        }
    };

    video.addEventListener('error', () => {
        video.classList.add('is-loading');
    });

    reducedMotion.addEventListener('change', () => {
        if (reducedMotion.matches) {
            stopForReducedMotion();
            return;
        }

        startVideo();
    });

    if (reducedMotion.matches) {
        stopForReducedMotion();
    } else {
        startVideo();
    }
}

/* Progressive enhancement: no game logic or server requests. */
(() => {
    const soundButton = document.querySelector('[data-ui-sound]');
    const Context = window.AudioContext || window.webkitAudioContext;
    let enabled = false;
    let context;
    // Sound is opt-in each page, so no autoplay and no surprise sound on navigation.
    if (soundButton && Context) {
        soundButton.hidden = false;
        soundButton.addEventListener('click', async () => {
            enabled = !enabled;
            if (enabled) {
                try {
                    context ||= new Context();
                    await context.resume();
                    if (context.state !== 'running') enabled = false;
                } catch { enabled = false; }
            }
            soundButton.setAttribute('aria-pressed', String(enabled));
            soundButton.querySelector('[data-sound-state]').textContent = enabled ? 'Aktif' : 'Mati';
        });
    }
    function celebrate() {
        if (!enabled || !context || context.state !== 'running') return;
        // Two quiet original notification tones, not a background music track.
        [523.25, 659.25].forEach((frequency, i) => {
            const start = context.currentTime + i * .11;
            const oscillator = context.createOscillator();
            const gain = context.createGain();
            oscillator.type = 'sine';
            oscillator.frequency.value = frequency;
            gain.gain.setValueAtTime(.0001, start);
            gain.gain.exponentialRampToValueAtTime(.045, start + .02);
            gain.gain.exponentialRampToValueAtTime(.0001, start + .15);
            oscillator.connect(gain).connect(context.destination);
            oscillator.start(start);
            oscillator.stop(start + .16);
            oscillator.onended = () => { oscillator.disconnect(); gain.disconnect(); };
        });
    }
    // Observe only the existing success panels. Do not modify game state or submit results.
    for (const panel of document.querySelectorAll('#success-panel,#jigsaw-success,#word-success')) {
        let wasHidden = panel.hidden;
        new MutationObserver(() => {
            if (panel.hidden) panel.classList.remove('ui-fresh-success');
            else if (wasHidden) {
                panel.classList.add('ui-fresh-success');
                try { celebrate(); } catch { /* Feedback must never interrupt play. */ }
            }
            wasHidden = panel.hidden;
        }).observe(panel, { attributes: true, attributeFilter: ['hidden'] });
    }
    for (const image of document.querySelectorAll('img[data-ui-image]')) {
        const fallback = () => {
            if (!image.isConnected) return;
            const message = document.createElement('span');
            message.className = 'ui-missing-image';
            message.textContent = 'Gambar belum tersedia';
            image.replaceWith(message);
        };
        image.addEventListener('error', fallback, {once:true});
        if (image.complete && image.naturalWidth === 0) fallback();
    }
})();

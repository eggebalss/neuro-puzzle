(() => {
    const root = document.getElementById('lesson');
    if (!root) return;
    const image = document.getElementById('lesson-image');
    const audio = document.getElementById('lesson-audio');
    const video = document.getElementById('lesson-video');
    const name = document.getElementById('lesson-say-name');
    const text = document.getElementById('lesson-say-text');
    const status = document.getElementById('lesson-speech-status');
    const synth = window.speechSynthesis;
    let utterance = null;

    function stopSpeech() {
        if (!utterance) return;
        utterance = null;
        synth.cancel();
        status.textContent = '';
    }

    function stopMedia(except = null) {
        for (const player of [audio, video]) {
            if (player && player !== except) player.pause();
        }
    }

    function speak(value) {
        if (!synth || !value) return;
        stopMedia();
        stopSpeech();
        const current = new SpeechSynthesisUtterance(value);
        current.lang = 'id-ID';
        current.rate = 0.85;
        const voice = synth.getVoices().find(v => /^id(?:[-_]|$)/i.test(v.lang));
        if (voice) current.voice = voice;
        utterance = current;
        status.textContent = 'Membacakan dengan suara perangkat…';
        current.onend = () => {
            if (utterance !== current) return;
            utterance = null;
            status.textContent = 'Selesai dibacakan.';
        };
        current.onerror = () => {
            if (utterance !== current) return;
            utterance = null;
            status.textContent = 'Suara perangkat belum tersedia. Kamu dapat membaca teks atau memutar rekaman.';
        };
        try { synth.speak(current); }
        catch { current.onerror(); }
    }

    if (synth && 'SpeechSynthesisUtterance' in window) {
        name.hidden = false;
        name.addEventListener('click', () => speak(root.dataset.name));
        if (text) {
            text.hidden = false;
            text.addEventListener('click', () => speak(root.dataset.explanation));
        }
    }
    const showImageError = () => {
        image.hidden = true;
        document.getElementById('lesson-image-error').hidden = false;
    };
    image.addEventListener('error', showImageError);
    if (image.complete && image.naturalWidth === 0) showImageError();
    for (const [player, errorId] of [[audio, 'lesson-audio-error'], [video, 'lesson-video-error']]) {
        if (!player) continue;
        const error = document.getElementById(errorId);
        player.addEventListener('play', () => { stopSpeech(); stopMedia(player); });
        player.addEventListener('error', () => { error.hidden = false; });
        player.addEventListener('loadedmetadata', () => { error.hidden = true; });
        if (player.error) error.hidden = false;
    }
    window.addEventListener('pagehide', () => { stopSpeech(); stopMedia(); });
})();

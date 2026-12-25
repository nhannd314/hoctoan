/**
 * Short sounds for a right or wrong answer, made in the browser so there are no audio files to load.
 */
const VOLUME = 0.2;

// Each note: frequency in Hz, start and length in seconds.
const SOUNDS = {
    correct: { wave: 'triangle', notes: [[659.25, 0, 0.15], [783.99, 0.1, 0.15], [1046.5, 0.2, 0.4]] },
    // Low and soft: it tells the student, it does not scold.
    wrong: { wave: 'sine', notes: [[329.63, 0, 0.2], [261.63, 0.17, 0.35]] },
};

let context = null;

/**
 * Browsers only allow sound that starts from a click or key press, so call this inside the event handler.
 */
export function unlockSounds() {
    try {
        context ??= new AudioContext();

        if (context.state !== 'running') {
            context.resume().catch(() => {});
        }
    } catch {
        // No audio on this device: the practice works without it.
    }
}

/**
 * @param {'correct' | 'wrong'} name
 */
export function playSound(name) {
    if (context?.state !== 'running') {
        return;
    }

    const { wave, notes } = SOUNDS[name];

    notes.forEach(([frequency, delay, length]) => {
        const start = context.currentTime + delay;
        const oscillator = context.createOscillator();
        const gain = context.createGain();

        oscillator.type = wave;
        oscillator.frequency.value = frequency;
        gain.gain.setValueAtTime(0, start);
        gain.gain.linearRampToValueAtTime(VOLUME, start + 0.015);
        gain.gain.exponentialRampToValueAtTime(0.001, start + length);

        oscillator.connect(gain).connect(context.destination);
        oscillator.start(start);
        oscillator.stop(start + length);
    });
}

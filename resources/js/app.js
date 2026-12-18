// New-order alert: a short two-tone chime (Web Audio, no file needed). Browsers only allow sound after the
// first click on the page, so the board shows a "Turn on sound" button once.
let audio = null;
window.fcEnableSound = () => {
    audio ??= new (window.AudioContext || window.webkitAudioContext)();
    audio.resume();
    localStorage.setItem('fc_sound', '1');
    window.dispatchEvent(new CustomEvent('fc-sound-on'));
};
const chime = () => {
    if (!audio || audio.state !== 'running') return;
    [[880, 0], [1175, 0.18]].forEach(([freq, at]) => {
        const o = audio.createOscillator(), g = audio.createGain();
        o.frequency.value = freq; o.connect(g); g.connect(audio.destination);
        g.gain.setValueAtTime(0.0001, audio.currentTime + at);
        g.gain.exponentialRampToValueAtTime(0.25, audio.currentTime + at + 0.02);
        g.gain.exponentialRampToValueAtTime(0.0001, audio.currentTime + at + 0.4);
        o.start(audio.currentTime + at); o.stop(audio.currentTime + at + 0.45);
    });
};
window.addEventListener('new-order', () => { chime(); document.title = '(New order) Fidian Chops'; });
window.addEventListener('focus', () => { document.title = 'Fidian Chops Admin'; });

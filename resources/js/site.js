// Public website behaviour that is not handled by Livewire: scroll reveals, toast, header shadow.
const reveal = () => {
    const els = document.querySelectorAll('.rv:not(.in)');
    if (!('IntersectionObserver' in window)) { els.forEach(e => e.classList.add('in')); return; }
    const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { threshold: 0.1 });
    els.forEach(e => io.observe(e));
};
document.addEventListener('DOMContentLoaded', reveal);
document.addEventListener('livewire:navigated', reveal);
document.addEventListener('livewire:initialized', () => { if (window.Livewire?.hook) window.Livewire.hook('morphed', () => reveal()); });

addEventListener('scroll', () => document.querySelector('header')?.classList.toggle('sh', scrollY > 8), { passive: true });

window.addEventListener('toast', e => {
    const t = document.getElementById('ts');
    if (!t) return;
    t.textContent = e.detail?.message ?? e.detail ?? '';
    t.classList.add('on');
    setTimeout(() => t.classList.remove('on'), 1600);
});

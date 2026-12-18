// Keep the outline usable on phones, with all links available without JS.
const lessons = document.querySelector('#lessons');
const phone = matchMedia('(max-width: 760px)');
const button = document.createElement('button');
button.type = 'button';
button.className = 'quiet';
button.setAttribute('aria-controls', 'lessons');
lessons.before(button);
function showLessons(open) {
    lessons.hidden = !open;
    button.setAttribute('aria-expanded', String(open));
    button.textContent = open ? 'Hide lessons' : 'Show lessons';
}
function resizeOutline() {
    button.hidden = !phone.matches;
    showLessons(!phone.matches);
}
button.addEventListener('click', () => showLessons(lessons.hidden));
phone.addEventListener('change', resizeOutline);
resizeOutline();

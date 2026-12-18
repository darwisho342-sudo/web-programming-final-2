// A device-local recovery copy never changes a published listing.
(() => {
    const prefix = 'commons:listing:';
    const clear = document.currentScript.dataset.clear;
    if (clear) {
        try { localStorage.removeItem(prefix + clear); } catch {}
        return;
    }
    const form = document.querySelector('#listing');
    const key = prefix + form.dataset.draft;
    const status = document.querySelector('#backup');
    const recovery = document.querySelector('#recover');
    const fields = [...form.querySelectorAll('[required]')];
    const checklist = document.querySelector('#checklist');
    function check() {
        checklist.replaceChildren(...fields.map(field => {
            const item = document.createElement('li');
            item.textContent = (field.value.trim() && field.validity.valid ? '✓ ' : '○ ') +
                field.labels[0].firstChild.textContent;
            return item;
        }));
    }
    check();
    try {
        const saved = JSON.parse(localStorage.getItem(key));
        if (saved) {
            recovery.hidden = false;
            status.textContent = 'Backup available from ' + new Date(saved.time).toLocaleString();
        }
        document.querySelector('#restore').onclick = () => {
            fields.forEach(field => { field.value = saved.values[field.name] ?? ''; });
            recovery.hidden = true;
            status.textContent = 'Backup restored. Save or publish to apply it.';
            check();
        };
        document.querySelector('#discard').onclick = () => {
            localStorage.removeItem(key);
            recovery.hidden = true;
            status.textContent = 'Backup discarded.';
        };
    } catch { status.textContent = 'Local backup unavailable. Save manually.'; }
    form.addEventListener('input', () => {
        check();
        if (!recovery.hidden) return;
        const values = Object.fromEntries(fields.map(field => [field.name,field.value]));
        try {
            localStorage.setItem(key, JSON.stringify({values, time: Date.now()}));
            status.textContent = 'Backed up on this device. Save or publish to sync changes.';
        } catch { status.textContent = 'Local backup unavailable. Save manually.'; }
    });
})();

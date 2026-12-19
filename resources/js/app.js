// Confirmation avant suppression : <form data-confirm="Texte">
document.addEventListener('submit', (e) => {
    const msg = e.target.dataset.confirm;
    if (msg && !window.confirm(msg)) e.preventDefault();
});

// Aperçu d'une image choisie : <input type="file" data-preview="#id-img">
document.addEventListener('change', (e) => {
    const input = e.target;
    if (!input.matches('input[type=file][data-preview]') || !input.files[0]) return;
    const img = document.querySelector(input.dataset.preview);
    if (img) {
        img.src = URL.createObjectURL(input.files[0]);
        img.hidden = false;
    }
});

// Menu latéral sur mobile
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-toggle-nav]');
    if (btn) document.getElementById('side').classList.toggle('max-lg:hidden');
});

// Copier un lien : <button data-copy="texte">
document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-copy]');
    if (!btn) return;
    await navigator.clipboard.writeText(btn.dataset.copy);
    const old = btn.textContent;
    btn.textContent = 'Copié';
    setTimeout(() => (btn.textContent = old), 1500);
});

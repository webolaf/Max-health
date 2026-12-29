// Remember the active settings tab so the page returns to it after saving.
document.querySelectorAll('[data-bs-toggle="list"]').forEach((btn) => btn.addEventListener('shown.bs.tab', () => {
    document.getElementById('tabInput').value = btn.dataset.bsTarget.replace('#tab-', '');
}));

(function () {
    const mode = document.getElementById('filterType');
    if (!mode) return;
    const form = mode.form;
    const groups = form.querySelectorAll('[data-period-mode]');
    function checkRange() {
        for (const [startId, endId] of [['tgl_mulai','tgl_selesai'], ['bln_mulai','bln_selesai']]) {
            const start = document.getElementById(startId), end = document.getElementById(endId);
            if (!start || !end) continue;
            end.setCustomValidity(!start.disabled && start.value && end.value && end.value < start.value ?
                'Waktu akhir tidak boleh sebelum waktu mulai.' : '');
        }
    }
    function sync() {
        groups.forEach(group => {
            const active = group.dataset.periodMode === mode.value;
            group.style.display = active ? 'flex' : 'none';
            group.querySelectorAll('input,select').forEach(input => {
                input.disabled = !active;
                input.required = active && mode.value !== 'bulan_tahun';
                input.setCustomValidity('');
            });
        });
        checkRange();
    }
    mode.addEventListener('change', sync);
    form.addEventListener('input', checkRange);
    form.addEventListener('change', checkRange);
    window.addEventListener('pageshow', sync);
    sync();
})();

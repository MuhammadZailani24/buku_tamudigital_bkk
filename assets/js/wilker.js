// Mengubah foto dan judul tanpa reload, agar data yang sedang diisi tidak hilang.
(function () {
    const select = document.getElementById('pilihWilker');
    const label = document.getElementById('wilkerAktif');
    if (!select) return;
    function updateWilker() {
        const option = select.options[select.selectedIndex];
        const photo = option.dataset.bg || 'assets/images/bg_luar.webp';
        document.body.style.backgroundImage =
            'linear-gradient(rgba(0,0,0,.45), rgba(0,0,0,.45)), url("' + photo + '")';
        if (label) label.textContent = select.value || 'Pilih wilayah kerja';
    }
    select.addEventListener('change', updateWilker);
    window.addEventListener('pageshow', updateWilker);
    updateWilker();
})();

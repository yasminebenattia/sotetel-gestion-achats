document.addEventListener('DOMContentLoaded', function () {
    const header = document.getElementById('ve-sticky');
    if (!header) return;

    function toggleScrolled() {
        if (window.scrollY > 40) {
            header.classList.add('is-scrolled');
        } else {
            header.classList.remove('is-scrolled');
        }
    }

    window.addEventListener('scroll', toggleScrolled);
    toggleScrolled();
});
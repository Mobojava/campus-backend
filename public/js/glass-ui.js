(() => {
    const root = document.documentElement;
    let timer;

    const play = () => {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        root.classList.remove('glass-enter');
        void root.offsetWidth;
        root.classList.add('glass-enter');

        clearTimeout(timer);
        timer = setTimeout(() => root.classList.remove('glass-enter'), 1400);
    };

    document.addEventListener('livewire:navigated', play);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', play, { once: true });
    } else {
        play();
    }
})();

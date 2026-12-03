(() => {
    const dialog = document.getElementById('site-announcement');
    if (dialog && typeof dialog.showModal === 'function') {
        const track = dialog.querySelector('#announcement-slides');
        let showFirstSlide;
        const open = () => {
            if (dialog.open) return;
            showFirstSlide?.();
            track.scrollTop = 0;
            dialog.showModal();
        };
        document.querySelector('[data-reopen-announcement]')?.addEventListener('click', open);

        const key = 'aai:announcement';
        const token = dialog.dataset.announcementKey;
        let dismissed = false;
        if (!dialog.hasAttribute('data-announcement-preview')) {
            try {
                dismissed = sessionStorage.getItem(key) === token;
                if (!dismissed) sessionStorage.setItem(key, token);
            } catch {
                // The dismiss button still works when browser storage is unavailable.
            }
        }
        const slides = Array.from(dialog.querySelectorAll('[data-announcement-slide]'));
        if (slides.length > 1) {
            const count = dialog.querySelector('[data-announcement-count]');
            const status = dialog.querySelector('[data-announcement-status]');
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
            let activeIndex = 0;
            let swipeStart = null;

            function showSlide(index, direction = 0) {
                if (index === activeIndex) return;
                const current = slides[activeIndex];
                const restoreFocus = current.contains(document.activeElement);
                current.hidden = true;
                activeIndex = index;
                track.scrollTop = 0;

                const next = slides[activeIndex];
                const heading = next.querySelector('h3');
                next.hidden = false;
                count.textContent = (activeIndex + 1) + ' dari ' + slides.length;
                status.textContent = count.textContent + '. ' + heading.textContent;
                if (restoreFocus) heading.focus({ preventScroll: true });

                if (direction && !reducedMotion.matches) {
                    next.animate([
                        { transform: 'translateX(' + (direction * 24) + 'px)', opacity: 0.5 },
                        { transform: 'translateX(0)', opacity: 1 }
                    ], { duration: 180, easing: 'ease-out' });
                }
            }

            showFirstSlide = () => showSlide(0);
            const step = direction => showSlide((activeIndex + direction + slides.length) % slides.length, direction);

            for (const button of dialog.querySelectorAll('[data-announcement-step]')) {
                button.addEventListener('click', () => step(Number(button.dataset.announcementStep)));
            }
            dialog.addEventListener('keydown', event => {
                if (event.altKey || event.ctrlKey || event.metaKey) return;
                if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
                event.preventDefault();
                step(event.key === 'ArrowLeft' ? -1 : 1);
            });
            track.addEventListener('pointerdown', event => {
                if (event.pointerType === 'touch' && event.isPrimary) {
                    swipeStart = { id: event.pointerId, x: event.clientX, y: event.clientY };
                }
            });
            track.addEventListener('pointerup', event => {
                if (swipeStart?.id !== event.pointerId) return;
                const x = event.clientX - swipeStart.x;
                const y = event.clientY - swipeStart.y;
                swipeStart = null;
                if (Math.abs(x) >= 45 && Math.abs(x) > Math.abs(y) * 1.4) step(x < 0 ? 1 : -1);
            });
            track.addEventListener('pointercancel', () => { swipeStart = null; });
        }

        if (!dismissed) open();
    }

    const dock = document.querySelector('[data-live-key]');
    const video = dock?.querySelector('video[data-video-src]');
    const frame = dock?.querySelector('iframe');
    if (!video && !frame) return;

    const frameUrl = frame?.getAttribute('src');
    const key = 'aai:live-dock:' + dock.dataset.liveKey;
    const preview = dock.hasAttribute('data-live-preview');
    let savedState = null;
    if (!preview) {
        try {
            savedState = sessionStorage.getItem(key);
        } catch {
            // Storage is optional. The viewport still controls the initial state.
        }
    }
    const compact = window.matchMedia('(max-width: 520px)');
    dock.open = preview || (savedState === null ? !compact.matches : savedState === 'expanded');

    function syncPlayer() {
        if (frame) {
            if (dock.open && !frame.hasAttribute('src')) frame.src = frameUrl;
            if (!dock.open) frame.removeAttribute('src');
            return;
        }

        if (dock.open && !video.hasAttribute('src')) {
            video.muted = video.defaultMuted;
            video.src = video.dataset.videoSrc;
        }
        if (!dock.open) video.pause();
    }

    syncPlayer();
    let changedByVisitor = false;
    dock.querySelector('summary').addEventListener('click', () => {
        changedByVisitor = true;
    });
    dock.addEventListener('toggle', () => {
        syncPlayer();
        if (!preview && changedByVisitor) {
            changedByVisitor = false;
            savedState = dock.open ? 'expanded' : 'collapsed';
            try {
                sessionStorage.setItem(key, savedState);
            } catch {
                // The player can still be opened or collapsed.
            }
        }
    });
    compact.addEventListener('change', event => {
        if (!preview && savedState === null) {
            dock.open = !event.matches;
            syncPlayer();
        }
    });
})();

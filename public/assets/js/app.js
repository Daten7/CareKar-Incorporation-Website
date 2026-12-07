/*
 * CareKar site script: progressive enhancement only. Every page works without it.
 *  - mobile navigation        - sticky header shadow
 *  - booking slot availability (GET /api/slots?date=YYYY-MM-DD)
 *  - saved-vehicle autofill   - confirm dialogs (data-confirm)
 *  - dismissible alerts       - show/hide password
 *  - reveal-on-scroll animation (respects reduced motion)
 *  - contact map loaded only on request (privacy: no third-party request until asked)
 */
(() => {
    'use strict';

    const root = document.documentElement;

    /* Reveal: mark what is already on screen before hiding the rest, to avoid a flash. */
    const revealEls = [...document.querySelectorAll('.reveal')];
    revealEls.forEach((el) => {
        if (el.getBoundingClientRect().top < window.innerHeight) el.classList.add('is-visible');
    });
    root.classList.add('js');

    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -60px 0px' });
        revealEls.filter((el) => !el.classList.contains('is-visible')).forEach((el) => io.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    }

    /* Mobile navigation */
    const toggle = document.querySelector('[data-nav-toggle]');
    const nav = document.getElementById('site-nav');
    if (toggle && nav) {
        const setOpen = (open) => {
            toggle.setAttribute('aria-expanded', String(open));
            nav.classList.toggle('is-open', open);
        };
        toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && nav.classList.contains('is-open')) {
                setOpen(false);
                toggle.focus();
            }
        });
        window.matchMedia('(min-width: 1081px)').addEventListener('change', (e) => { if (e.matches) setOpen(false); });
    }

    /* Header shadow once the page scrolls */
    const header = document.querySelector('[data-header]');
    if (header) {
        const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    /* Dismissible alerts */
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-dismiss]');
        if (btn) btn.closest('[data-dismissible]')?.remove();
    });

    /* Confirm before destructive actions: data-confirm on the form or on the submit button */
    document.addEventListener('submit', (e) => {
        const message = e.submitter?.dataset.confirm || e.target.dataset.confirm;
        if (message && !window.confirm(message)) e.preventDefault();
    });

    /* Prevent double submission of forms */
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        const form = e.target;
        if (form.dataset.submitting) {
            e.preventDefault();
            return;
        }
        form.dataset.submitting = '1';
        // Re-enable if the user navigates back to this page (bfcache).
        window.addEventListener('pageshow', () => delete form.dataset.submitting, { once: true });
    });

    /* Show / hide password */
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        const input = document.getElementById(btn.dataset.togglePassword);
        if (!input) return;
        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
        });
    });

    /* Contact map: load the OpenStreetMap iframe only when the visitor asks for it */
    document.querySelectorAll('[data-map]').forEach((box) => {
        const btn = box.querySelector('[data-map-load]');
        if (!btn) return;
        btn.hidden = false;
        btn.addEventListener('click', () => {
            const frame = document.createElement('iframe');
            frame.title = box.dataset.mapTitle || 'Map';
            frame.loading = 'lazy';
            frame.referrerPolicy = 'no-referrer';
            frame.src = box.dataset.mapSrc;
            box.replaceWith(frame);
        });
    });

    /* Booking form: live slot availability */
    const form = document.querySelector('[data-booking-form]');
    if (form) {
        const dateInput = form.querySelector('[data-slot-date]');
        const timeSelect = form.querySelector('[data-slot-time]');
        const status = form.querySelector('[data-slot-status]');
        const defaultStatus = status?.textContent ?? '';
        let controller;

        const renderSlots = (data) => {
            const previous = timeSelect.value;
            timeSelect.replaceChildren(new Option(data.closed ? 'No times available' : 'Choose a time', ''));
            if (data.closed) {
                timeSelect.disabled = true;
                status.textContent = data.reason || 'No times available on that day.';
                status.classList.add('field-error');
                return;
            }
            timeSelect.disabled = false;
            status.classList.remove('field-error');
            let free = 0;
            data.slots.forEach((slot) => {
                const label = slot.available ? `${slot.time}${slot.remaining === 1 ? ' (last space)' : ''}` : `${slot.time} (full)`;
                const opt = new Option(label, slot.time, false, slot.time === previous && slot.available);
                opt.disabled = !slot.available;
                timeSelect.add(opt);
                if (slot.available) free += 1;
            });
            status.textContent = free === 0
                ? 'That day is fully booked. Please try another date.'
                : `${free} time${free === 1 ? '' : 's'} available on ${new Date(`${data.date}T12:00:00`).toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' })}.`;
        };

        const load = async () => {
            if (!dateInput.value) {
                status.textContent = defaultStatus;
                return;
            }
            controller?.abort();
            controller = new AbortController();
            status.textContent = 'Checking availability…';
            try {
                const res = await fetch(`/api/slots?date=${encodeURIComponent(dateInput.value)}`, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });
                if (!res.ok) throw new Error(String(res.status));
                renderSlots(await res.json());
            } catch (err) {
                if (err.name === 'AbortError') return;
                timeSelect.disabled = false;
                status.textContent = 'Could not check availability right now. Choose a time and we will confirm it.';
            }
        };

        dateInput?.addEventListener('change', load);
        if (dateInput?.value) load();

        /* Saved vehicle: hide the manual make/model/year/plate fields when one is chosen */
        const vehicleSelect = form.querySelector('[data-vehicle-select]');
        const vehicleFields = form.querySelector('[data-vehicle-fields]');
        if (vehicleSelect && vehicleFields) {
            const sync = () => {
                const usingSaved = vehicleSelect.value !== '';
                vehicleFields.querySelectorAll('.field').forEach((field) => {
                    const input = field.querySelector('input');
                    if (!input || input.name === 'mileage') return; // mileage can still be updated
                    field.hidden = usingSaved;
                    input.disabled = usingSaved;
                });
            };
            vehicleSelect.addEventListener('change', sync);
            sync();
        }
    }
})();

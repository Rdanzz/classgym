function closeAllToggles(except) {
    document.querySelectorAll('[data-toggle][aria-expanded="true"]').forEach((trigger) => {
        if (trigger !== except) {
            setExpanded(trigger, false);
        }
    });
}

function setExpanded(trigger, expanded) {
    const target = document.getElementById(trigger.dataset.toggle);

    if (!target) {
        return;
    }

    trigger.setAttribute('aria-expanded', String(expanded));
    target.hidden = !expanded;
}

function setSidebarOpen(open) {
    const sidebar = document.getElementById('admin-sidebar');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const toggle = document.querySelector('[data-sidebar-toggle]');

    if (!sidebar) {
        return;
    }

    sidebar.dataset.open = String(open);

    if (backdrop) {
        backdrop.hidden = !open;
    }

    if (toggle) {
        toggle.setAttribute('aria-expanded', String(open));
    }

    document.body.classList.toggle('overflow-hidden', open);
}

export function initNavigation() {
    document.querySelectorAll('[data-toggle]').forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            const expanded = trigger.getAttribute('aria-expanded') === 'true';
            closeAllToggles(trigger);
            setExpanded(trigger, !expanded);
        });
    });

    document.addEventListener('click', (event) => {
        document.querySelectorAll('[data-toggle][aria-expanded="true"]').forEach((trigger) => {
            const target = document.getElementById(trigger.dataset.toggle);

            if (target && !target.contains(event.target)) {
                setExpanded(trigger, false);
            }
        });
    });

    document.querySelector('[data-sidebar-toggle]')?.addEventListener('click', () => setSidebarOpen(true));
    document.querySelector('[data-sidebar-backdrop]')?.addEventListener('click', () => setSidebarOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        closeAllToggles(null);
        setSidebarOpen(false);
    });
}

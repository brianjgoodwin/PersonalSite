/**
 * Mobile Menu Toggle
 * Handles hamburger menu interaction with proper ARIA attributes,
 * focus management, keyboard navigation, and screen reader announcements
 */

(function() {
    const menuToggle = document.querySelector('.menu-toggle');
    const menu = document.querySelector('.menu');
    const menuStatus = document.getElementById('menu-status');

    if (!menuToggle || !menu) return;

    // The hamburger only exists below 48em (.menu-toggle is display:none by
    // default, shown in the max-width:47.9375em block). Above that the menu
    // is permanently visible and there is no way to toggle it.
    //
    // aria-hidden must therefore be scoped to mobile. It is load-bearing for
    // the CSS -- .menu[aria-hidden="false"] IS the open state (index.css:649)
    // -- but setting it unconditionally told screen readers the entire site
    // navigation did not exist on desktop, where it is plainly visible. On
    // desktop the attribute is removed entirely rather than set to "false",
    // so the menu is simply a normal visible <nav>.
    //
    // Matches the CSS breakpoint exactly; if one changes, change both.
    const mobile = window.matchMedia('(max-width: 47.9375em)');

    const syncHiddenState = () => {
        if (mobile.matches) {
            // Only set the collapsed state if the menu is not already open.
            if (menuToggle.getAttribute('aria-expanded') !== 'true') {
                menu.setAttribute('aria-hidden', 'true');
            }
        } else {
            menu.removeAttribute('aria-hidden');
            // Crossing to desktop while the mobile menu was open would leave
            // aria-expanded="true" on a button nobody can see.
            menuToggle.setAttribute('aria-expanded', 'false');
        }
    };

    syncHiddenState();
    mobile.addEventListener('change', syncHiddenState);

    // Get all focusable elements within the menu
    const getFocusableElements = () => {
        return menu.querySelectorAll(
            'a[href], button, textarea, input, select, [tabindex]:not([tabindex="-1"])'
        );
    };

    // Focus trap - keep focus within menu when open
    const trapFocus = (e) => {
        if (e.key !== 'Tab') return;

        const focusableElements = getFocusableElements();
        const firstFocusable = focusableElements[0];
        const lastFocusable = focusableElements[focusableElements.length - 1];

        if (e.shiftKey && document.activeElement === firstFocusable) {
            // Shift+Tab on first element - go to last
            lastFocusable.focus();
            e.preventDefault();
        } else if (!e.shiftKey && document.activeElement === lastFocusable) {
            // Tab on last element - go to first
            firstFocusable.focus();
            e.preventDefault();
        }
    };

    // Toggle menu open/closed
    const toggleMenu = (shouldOpen) => {
        // Unreachable on desktop in a browser: .menu-toggle is display:none
        // there (index.css:550), so it is out of the tab order and cannot be
        // clicked. Guarded anyway so the function cannot leave inconsistent
        // state if it is ever called another way.
        if (!mobile.matches) return;

        const isExpanded = menuToggle.getAttribute('aria-expanded') === 'true';
        const willOpen = shouldOpen !== undefined ? shouldOpen : !isExpanded;

        // Toggle ARIA attributes.
        //
        // aria-hidden is only meaningful on mobile, where the menu is
        // genuinely collapsed. On desktop it stays absent -- the ESC handler
        // can fire at any viewport width, and setting it here unconditionally
        // was the bug this guard exists to prevent.
        menuToggle.setAttribute('aria-expanded', willOpen);
        if (mobile.matches) {
            menu.setAttribute('aria-hidden', !willOpen);
        } else {
            menu.removeAttribute('aria-hidden');
        }

        if (willOpen) {
            // Menu is opening
            // Focus first link in menu
            const firstLink = menu.querySelector('a');
            if (firstLink) {
                // Small delay to allow CSS transition to start
                setTimeout(() => firstLink.focus(), 50);
            }

            // Enable focus trap
            menu.addEventListener('keydown', trapFocus);

            // Announce to screen readers
            if (menuStatus) {
                menuStatus.textContent = 'Navigation menu opened';
            }
        } else {
            // Menu is closing
            // Disable focus trap
            menu.removeEventListener('keydown', trapFocus);

            // Return focus to toggle button
            menuToggle.focus();

            // Announce to screen readers
            if (menuStatus) {
                menuStatus.textContent = 'Navigation menu closed';
            }
        }
    };

    // Click handler
    menuToggle.addEventListener('click', () => toggleMenu());

    // ESC key handler - close menu.
    //
    // On desktop aria-hidden is absent, so getAttribute returns null, this
    // check fails and ESC does nothing -- correct, as there is nothing to
    // close when the menu is permanently visible.
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && menu.getAttribute('aria-hidden') === 'false') {
            toggleMenu(false); // Close menu
        }
    });
})();

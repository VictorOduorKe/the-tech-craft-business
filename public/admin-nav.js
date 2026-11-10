/**
 * Admin Dashboard Responsive Off-Canvas Navigation & Active Item Auto-Scrolling
 * TheTechCraft Operations Portal
 */
(function () {
  'use strict';

  function initAdminNav() {
    const sidebar = document.getElementById('admin-sidebar');
    const toggleBtn = document.getElementById('sidebar-toggle-btn');
    const closeBtn = document.getElementById('sidebar-close-btn');
    const backdrop = document.getElementById('sidebar-backdrop');
    const mainWrapper = document.getElementById('dashboard-main-wrapper');

    if (!sidebar) return;

    const navContainer = sidebar.querySelector('.sidebar-nav');
    const MOBILE_BREAKPOINT = 900;

    function isMobile() {
      return window.innerWidth <= MOBILE_BREAKPOINT;
    }

    function isDrawerOpen() {
      return sidebar.classList.contains('dashboard-sidebar--open');
    }

    /**
     * Expands any nested/collapsible containers enclosing the active element
     */
    function expandActiveContainers(activeItem) {
      if (!activeItem) return;
      let parent = activeItem.parentElement;
      while (parent && parent !== navContainer) {
        if (parent.tagName === 'DETAILS') {
          parent.open = true;
        }
        if (parent.classList.contains('sidebar-group--collapsible') || parent.hasAttribute('data-collapsible')) {
          parent.classList.add('is-expanded');
          const toggle = parent.querySelector('[aria-expanded]');
          if (toggle) toggle.setAttribute('aria-expanded', 'true');
        }
        parent = parent.parentElement;
      }
    }

    /**
     * Smoothly scrolls the sidebar navigation container so the active item
     * is centered vertically within the visible scroll area.
     */
    function scrollToActiveItem(smooth = true) {
      if (!navContainer) return;
      const activeItem = navContainer.querySelector('.sidebar-link--active');
      if (!activeItem) return;

      expandActiveContainers(activeItem);

      // Measure current visible area
      const navRect = navContainer.getBoundingClientRect();
      const itemRect = activeItem.getBoundingClientRect();

      // Check if already well-positioned in view (with a 24px comfortable margin)
      const isVisible = (
        itemRect.top >= navRect.top + 24 &&
        itemRect.bottom <= navRect.bottom - 24
      );

      if (!isVisible) {
        const itemOffsetTop = activeItem.offsetTop;
        const itemHeight = activeItem.offsetHeight;
        const navHeight = navContainer.clientHeight;
        const targetScrollTop = Math.max(0, itemOffsetTop - (navHeight / 2) + (itemHeight / 2));

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const behavior = (smooth && !prefersReducedMotion) ? 'smooth' : 'auto';

        navContainer.scrollTo({
          top: targetScrollTop,
          behavior: behavior
        });
      }
    }

    /**
     * Open off-canvas sidebar drawer
     */
    function openSidebar() {
      sidebar.classList.add('dashboard-sidebar--open');
      document.body.classList.add('dashboard-body--nav-open');

      if (toggleBtn) {
        toggleBtn.setAttribute('aria-expanded', 'true');
      }
      if (backdrop) {
        backdrop.setAttribute('aria-hidden', 'false');
      }
      sidebar.removeAttribute('aria-hidden');

      if (mainWrapper && isMobile()) {
        mainWrapper.setAttribute('aria-hidden', 'true');
      }

      // Allow drawer transition to start, then scroll to active item
      requestAnimationFrame(() => {
        scrollToActiveItem(true);
      });

      // Focus management: move focus into the drawer
      setTimeout(() => {
        if (closeBtn && isMobile()) {
          closeBtn.focus();
        } else {
          const activeItem = sidebar.querySelector('.sidebar-link--active');
          if (activeItem) {
            activeItem.focus();
          } else {
            sidebar.focus();
          }
        }
      }, 50);
    }

    /**
     * Close off-canvas sidebar drawer
     */
    function closeSidebar(returnFocus = true) {
      sidebar.classList.remove('dashboard-sidebar--open');
      document.body.classList.remove('dashboard-body--nav-open');

      if (toggleBtn) {
        toggleBtn.setAttribute('aria-expanded', 'false');
      }
      if (backdrop) {
        backdrop.setAttribute('aria-hidden', 'true');
      }
      if (isMobile()) {
        sidebar.setAttribute('aria-hidden', 'true');
      } else {
        sidebar.removeAttribute('aria-hidden');
      }

      if (mainWrapper) {
        mainWrapper.removeAttribute('aria-hidden');
      }

      if (returnFocus && toggleBtn && isMobile()) {
        toggleBtn.focus();
      }
    }

    /**
     * Toggle sidebar open/close
     */
    function toggleSidebar() {
      if (isDrawerOpen()) {
        closeSidebar(true);
      } else {
        openSidebar();
      }
    }

    // Toggle button listener
    if (toggleBtn) {
      toggleBtn.addEventListener('click', function (e) {
        e.preventDefault();
        toggleSidebar();
      });
    }

    // Close button listener
    if (closeBtn) {
      closeBtn.addEventListener('click', function (e) {
        e.preventDefault();
        closeSidebar(true);
      });
    }

    // Backdrop click listener
    if (backdrop) {
      backdrop.addEventListener('click', function (e) {
        e.preventDefault();
        closeSidebar(true);
      });
    }

    // Close automatically when clicking any navigation link inside the drawer
    const navLinks = sidebar.querySelectorAll('.sidebar-link');
    navLinks.forEach((link) => {
      link.addEventListener('click', function () {
        if (isMobile()) {
          // Close drawer immediately but do not hijack focus, as the browser is navigating
          closeSidebar(false);
        }
      });
    });

    // Keyboard navigation & accessibility handlers
    document.addEventListener('keydown', function (e) {
      if (!isDrawerOpen()) return;

      // Escape key closes drawer
      if (e.key === 'Escape' || e.key === 'Esc') {
        e.preventDefault();
        closeSidebar(true);
        return;
      }

      // Focus trap within drawer when mobile modal is open
      if (e.key === 'Tab' && isMobile()) {
        const focusableSelector = 'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])';
        const focusableElements = Array.from(sidebar.querySelectorAll(focusableSelector)).filter(
          (el) => el.offsetWidth > 0 || el.offsetHeight > 0 || el === document.activeElement
        );

        if (focusableElements.length === 0) return;

        const firstElement = focusableElements[0];
        const lastElement = focusableElements[focusableElements.length - 1];

        if (e.shiftKey) {
          if (document.activeElement === firstElement || document.activeElement === sidebar) {
            e.preventDefault();
            lastElement.focus();
          }
        } else {
          if (document.activeElement === lastElement) {
            e.preventDefault();
            firstElement.focus();
          }
        }
      }
    });

    // Handle viewport resize (transition from mobile to desktop)
    window.addEventListener('resize', function () {
      if (!isMobile()) {
        if (isDrawerOpen()) {
          closeSidebar(false);
        }
        sidebar.removeAttribute('aria-hidden');
        if (mainWrapper) {
          mainWrapper.removeAttribute('aria-hidden');
        }
      } else {
        if (!isDrawerOpen()) {
          sidebar.setAttribute('aria-hidden', 'true');
        }
      }
    });

    // Handle back/forward cache restore (bfcache)
    window.addEventListener('pageshow', function (event) {
      if (isMobile() && isDrawerOpen()) {
        closeSidebar(false);
      }
      // On fresh or restored navigation, ensure active item is positioned
      requestAnimationFrame(() => {
        scrollToActiveItem(false);
      });
    });

    // Initial state check on DOM ready
    if (isMobile()) {
      sidebar.setAttribute('aria-hidden', 'true');
      if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
      if (backdrop) backdrop.setAttribute('aria-hidden', 'true');
    } else {
      sidebar.removeAttribute('aria-hidden');
      if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
    }

    // Center active navigation item on initial page render
    requestAnimationFrame(() => {
      scrollToActiveItem(false);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAdminNav);
  } else {
    initAdminNav();
  }
})();

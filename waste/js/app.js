document.addEventListener('DOMContentLoaded', () => {
  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const cards = Array.from(document.querySelectorAll('.card-grid .card'));

  document.querySelectorAll('img.card-img').forEach((img) => {
    img.addEventListener('error', () => {
      if (img.dataset.fallbackApplied) return;
      img.dataset.fallbackApplied = 'true';
      const placeholder = document.createElement('div');
      placeholder.className = 'card-img card-img-placeholder';
      placeholder.setAttribute('aria-hidden', 'true');
      placeholder.textContent = 'Image unavailable';
      img.replaceWith(placeholder);
    }, { once: true });
  });

  if (!prefersReducedMotion) {
    cards.forEach((card, index) => {
      card.style.opacity = '0';
      card.style.transform = 'translateY(8px)';
      card.style.transition = 'opacity .35s ease, transform .35s ease, box-shadow .18s ease, border-color .18s ease';

      requestAnimationFrame(() => {
        setTimeout(() => {
          card.style.opacity = '1';
          card.style.transform = '';
        }, 45 * index);
      });
    });
  }

  const navToggle = document.querySelector('[data-nav-toggle]');
  const siteNav = document.getElementById('site-nav');
  if (navToggle && siteNav) {
    navToggle.addEventListener('click', () => {
      const open = siteNav.classList.toggle('is-open');
      navToggle.setAttribute('aria-expanded', String(open));
    });
  }

  const navAccount = document.querySelector('.nav-account');
  if (navAccount) {
    document.addEventListener('click', (event) => {
      if (navAccount.open && !navAccount.contains(event.target)) {
        navAccount.open = false;
      }
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && navAccount.open) {
        navAccount.open = false;
      }
    });
  }

  document.querySelectorAll('[data-auto-submit]').forEach((control) => {
    control.addEventListener('change', () => {
      const form = control.closest('form');
      if (form) form.submit();
    });
  });

  const shareType = document.getElementById('share-type');
  const priceField = document.getElementById('price-field');
  const priceInput = document.getElementById('share-price');
  if (shareType && priceField) {
    const syncSharePrice = () => {
      const selling = shareType.value === 'Sell';
      priceField.hidden = !selling;
      if (priceInput) {
        priceInput.required = selling;
        if (!selling) priceInput.value = '';
      }
    };
    shareType.addEventListener('change', syncSharePrice);
    syncSharePrice();
  }

  document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    toggle.addEventListener('click', () => {
      const field = toggle.closest('.password-field');
      const input = field && field.querySelector('input');
      if (!input) return;

      const showing = input.type === 'password';
      input.type = showing ? 'text' : 'password';
      toggle.setAttribute('aria-pressed', String(showing));
      toggle.setAttribute('aria-label', showing ? 'Hide password' : 'Show password');
    });
  });

  const signupPassword = document.getElementById('signup-password');
  const passwordStrength = document.getElementById('signup-password-strength');
  if (signupPassword && passwordStrength) {
    const updatePasswordStrength = () => {
      const password = signupPassword.value;
      if (!password) {
        passwordStrength.textContent = 'Password strength: —';
        passwordStrength.dataset.strength = '';
        return;
      }

      const checks = [
        password.length >= 8,
        /[A-Z]/.test(password),
        /[a-z]/.test(password),
        /[^A-Za-z0-9\s]/.test(password),
      ];
      const passedChecks = checks.filter(Boolean).length;
      const strength = passedChecks === checks.length && password.length >= 12
        ? 'Strong'
        : passedChecks >= 3
          ? 'Medium'
          : 'Weak';

      passwordStrength.textContent = `Password strength: ${strength}`;
      passwordStrength.dataset.strength = strength.toLowerCase();
    };

    signupPassword.addEventListener('input', updatePasswordStrength);
    updatePasswordStrength();
  }

  const adminNavLinks = Array.from(document.querySelectorAll('.admin-nav-link[data-admin-tab]'));
  const adminPanels = Array.from(document.querySelectorAll('[data-admin-panel]'));
  if (adminNavLinks.length > 0 && adminPanels.length > 0) {
    const hashToTab = (hash) => {
      const clean = (hash || '').replace(/^#/, '');
      if (clean === 'edit-listing' || clean === 'listings-panel') return 'listings';
      if (clean === 'report-outcomes' || clean === 'activity') return 'reports';
      if (['overview', 'users', 'listings', 'requests', 'categories', 'reports', 'user-reports'].includes(clean)) {
        return clean;
      }
      const params = new URLSearchParams(window.location.search);
      if (params.has('edit')) return 'listings';
      if (params.has('user_status')) return 'users';
      return 'overview';
    };

    const activateAdminTab = (tabName, updateHash = false) => {
      const targetTab = adminPanels.some((p) => p.dataset.adminPanel === tabName) ? tabName : 'overview';
      adminPanels.forEach((panel) => {
        panel.hidden = panel.dataset.adminPanel !== targetTab;
      });
      adminNavLinks.forEach((link) => {
        const isCurrent = link.dataset.adminTab === targetTab;
        link.classList.toggle('is-active', isCurrent);
        if (isCurrent) {
          link.setAttribute('aria-current', 'page');
        } else {
          link.removeAttribute('aria-current');
        }
      });
      if (updateHash) {
        const nextHash = '#' + targetTab;
        if (window.location.hash !== nextHash) {
          history.replaceState(null, '', nextHash);
        }
      }
    };

    adminNavLinks.forEach((link) => {
      link.addEventListener('click', (event) => {
        event.preventDefault();
        const tab = link.dataset.adminTab || 'overview';
        activateAdminTab(tab, true);
        window.scrollTo({ top: 0, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
      });
    });

    document.querySelectorAll('[data-admin-tab-link]').forEach((link) => {
      link.addEventListener('click', (event) => {
        event.preventDefault();
        const tab = link.getAttribute('data-admin-tab-link') || 'overview';
        activateAdminTab(tab, true);
        window.scrollTo({ top: 0, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
      });
    });

    window.addEventListener('hashchange', () => {
      activateAdminTab(hashToTab(window.location.hash), false);
    });

    activateAdminTab(hashToTab(window.location.hash), false);
  }

  const actionMenus = Array.from(document.querySelectorAll('.admin-action-menu'));
  if (actionMenus.length > 0) {
    actionMenus.forEach((menu) => {
      menu.addEventListener('toggle', () => {
        if (!menu.open) return;
        actionMenus.forEach((other) => {
          if (other !== menu) other.open = false;
        });
      });
    });

    document.addEventListener('click', (event) => {
      actionMenus.forEach((menu) => {
        if (menu.open && !menu.contains(event.target)) {
          menu.open = false;
        }
      });
    });

    document.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape') return;
      actionMenus.forEach((menu) => {
        menu.open = false;
      });
    });
  }
});

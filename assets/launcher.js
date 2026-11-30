(() => {
  'use strict';

  function mountLauncher() {
    const launcher = document.querySelector('.cc-advent-launcher');
    if (!launcher) {
      return;
    }

    const originalParent = launcher.parentElement;
    const discovery = document.querySelector('#ccmd');
    const scrollTop = document.querySelector('.ct-back-to-top');
    const narrowScreen = window.matchMedia('(max-width: 767px)');
    const gap = 10;

    function updatePlacement() {
      const inDiscovery = discovery && !discovery.hidden && getComputedStyle(discovery).display !== 'none';
      const parent = inDiscovery ? discovery : originalParent;
      if (launcher.parentElement !== parent) {
        parent.append(launcher);
      }

      const edge = Boolean(inDiscovery || narrowScreen.matches);
      launcher.classList.toggle('cc-advent-launcher--edge', edge);
      let lift = 0;
      if (!edge && scrollTop && !scrollTop.hidden) {
        const arrowStyle = getComputedStyle(scrollTop);
        const arrow = scrollTop.getBoundingClientRect();
        const button = launcher.getBoundingClientRect();
        const baseBottom = window.innerHeight - parseFloat(getComputedStyle(launcher).bottom);
        const overlaps = arrow.left < button.right && arrow.right > button.left &&
          arrow.bottom + gap > baseBottom - button.height && arrow.top < baseBottom + gap;
        if (arrow.width > 0 && arrow.height > 0 && arrowStyle.visibility === 'visible' &&
            arrowStyle.pointerEvents !== 'none' && Number(arrowStyle.opacity) > 0 && overlaps) {
          lift = Math.ceil(Math.max(0, baseBottom - arrow.top + gap));
        }
      }
      launcher.style.setProperty('--cc-launcher-lift', lift ? '-' + lift + 'px' : '0px');
    }

    if (scrollTop) {
      new MutationObserver(updatePlacement).observe(scrollTop, { attributes: true });
      scrollTop.addEventListener('transitionend', updatePlacement);
    }
    if (discovery) {
      new MutationObserver(updatePlacement).observe(discovery, { attributes: true, attributeFilter: ['class', 'hidden', 'style'] });
    }
    window.addEventListener('resize', updatePlacement, { passive: true });
    updatePlacement();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountLauncher, { once: true });
  } else {
    mountLauncher();
  }
})();

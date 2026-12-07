(function (Drupal, once) {
  'use strict';
  Drupal.behaviors.lkbEqualOfferCards = {
    attach(context) {
      once('lkb-equal-offers', '.view-booking-offers.view-display-id-block_1 .view-content', context).forEach((grid) => {
        const selectors = ['.booking-offer__dates', 'h3', '.booking-offer__benefit', '.booking-offer__eligibility'];
        let frame;
        const equalize = () => {
          cancelAnimationFrame(frame);
          frame = requestAnimationFrame(() => {
            const groups = selectors.map((selector) => [...grid.querySelectorAll(selector)]);
            groups.flat().forEach((element) => { element.style.minHeight = ''; });
            const heights = groups.map((group) => Math.max(0, ...group.map((element) => element.getBoundingClientRect().height)));
            groups.forEach((group, index) => group.forEach((element) => { element.style.minHeight = `${Math.ceil(heights[index])}px`; }));
          });
        };
        let previousWidth = -1;
        new ResizeObserver(([entry]) => {
          if (entry.contentRect.width !== previousWidth) {
            previousWidth = entry.contentRect.width;
            equalize();
          }
        }).observe(grid);
        document.fonts.ready.then(equalize);
        equalize();
      });
    }
  };
})(Drupal, once);

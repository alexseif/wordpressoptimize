/**
 * Smooth Scroll for Anchor Links
 */
(function() {
	'use strict';
	
	// Smooth scroll for same-page anchor links (including /#anchor when on homepage)
	document.querySelectorAll('a[href^="#"], a[href^="/#"]').forEach(anchor => {
		anchor.addEventListener('click', function (e) {
			// Do not scroll if this element triggers Paddle checkout
			if (this.hasAttribute('data-paddle-checkout')) {
				return;
			}

			const rawHref = this.getAttribute('href') || '';
			let hash = rawHref;

			if (rawHref.startsWith('/#')) {
				if (window.location.pathname !== '/' && window.location.pathname !== '') {
					return;
				}
				hash = rawHref.slice(1);
			}

			// Skip if it's just "#"
			if (hash === '#' || hash === '') {
				return;
			}

			const target = document.querySelector(hash);

			if (target) {
				e.preventDefault();

				// Calculate offset for sticky header
				const headerOffset = 100;
				const elementPosition = target.getBoundingClientRect().top;
				const offsetPosition = elementPosition + window.pageYOffset - headerOffset;

				window.scrollTo({
					top: offsetPosition,
					behavior: 'smooth'
				});
			}
		});
	});
})();


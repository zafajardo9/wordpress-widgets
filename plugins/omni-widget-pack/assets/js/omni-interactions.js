(function () {
	const hoverOpened = new WeakSet();
	const categoryPanel = '.owp-navbar--categories .owp-navbar__desktop > .owp-navbar__wordpress-menu > li > .sub-menu';
	const categoryToggle = `${categoryPanel} > li > .owp-navbar__submenu-toggle`;
	let layoutFrame = 0;
	const navbarResize = 'ResizeObserver' in window ? new ResizeObserver(scheduleNavbarLayout) : null;
	const navbarEditor = new MutationObserver(scheduleNavbarLayout);
	const previewDocumentId = new URLSearchParams(window.location.search).get('elementor-preview');

	function scheduleNavbarLayout() {
		if (!layoutFrame) {
			layoutFrame = window.requestAnimationFrame(updateNavbarLayout);
		}
	}

	function updateNavbarLayout() {
		layoutFrame = 0;
		const editing = !document.body.classList.contains('elementor-editor-preview')
			&& (document.body.classList.contains('elementor-editor-active') || window.elementorFrontend?.isEditMode?.());
		const scrolled = window.scrollY > 8;
		const adminBar = document.getElementById('wpadminbar');
		const top = Math.max(0, adminBar?.getBoundingClientRect().bottom ?? 0);
		document.querySelectorAll('.owp-navbar__slot--sticky').forEach((slot) => {
			const frame = slot.firstElementChild;
			const header = editing && slot.closest('.elementor-location-header, [data-elementor-type="header"]');
			const widgetDocument = editing && slot.closest('[data-elementor-id]');
			// Keep the active document editable, but preview the site header on other pages.
			const canPin = !editing || (header && !slot.closest('.elementor-edit-area-active, .elementor-edit-mode')
				&& widgetDocument?.dataset.elementorId !== previewDocumentId);
			const bounds = slot.getBoundingClientRect();
			const pinned = canPin && bounds.width > 0 && (bounds.top < top || (scrolled && bounds.top === top));
			const wasPinned = slot.classList.contains('owp-navbar__slot--pinned');
			const isScrolled = pinned && scrolled;
			if (pinned && !wasPinned) {
				slot.style.setProperty('--owp-navbar-height', `${frame.offsetHeight}px`);
			}
			slot.classList.toggle('owp-navbar__slot--pinned', pinned);
			if (pinned) {
				// Measure again after releasing any Elementor containing block.
				const anchor = wasPinned ? bounds : slot.getBoundingClientRect();
				slot.style.setProperty('--owp-navbar-top', `${top}px`);
				slot.style.setProperty('--owp-navbar-left', `${anchor.left}px`);
				slot.style.setProperty('--owp-navbar-width', `${anchor.width}px`);
			}
			if (isScrolled !== slot.classList.contains('owp-navbar__slot--scrolled')) {
				const active = document.activeElement;
				const desktop = frame.querySelector('.owp-navbar__desktop');
				const trigger = frame.querySelector('.owp-navbar__open');
				slot.classList.toggle('owp-navbar__slot--scrolled', isScrolled);
				if (isScrolled && desktop && !desktop.getClientRects().length && trigger?.getClientRects().length) {
					closeSubmenus(desktop);
					if (desktop.contains(active)) {
						trigger.focus({ preventScroll: true });
					}
				} else if (trigger && active === trigger && !trigger.getClientRects().length) {
					frame.querySelector('.owp-navbar__brand')?.focus({ preventScroll: true });
				}
			}
		});
		document.querySelectorAll(categoryPanel).forEach(fitCategoryPanel);
		document.querySelectorAll('.owp-navbar__drawer[open]').forEach((drawer) => {
			if (!drawer.closest('.owp-navbar').querySelector('.owp-navbar__open').getClientRects().length) {
				drawer.close();
				drawer.closest('.owp-navbar').querySelector('.owp-navbar__brand')?.focus({ preventScroll: true });
			}
		});
	}

	function openSubmenu(toggle) {
		toggle.setAttribute('aria-expanded', 'true');
		const panel = toggle.parentElement.querySelector(':scope > .sub-menu');
		if (!panel?.matches(categoryPanel)) {
			return;
		}
		// Start on the current page's category, or the first one with links.
		const toggles = Array.from(panel.querySelectorAll(':scope > li > .owp-navbar__submenu-toggle'));
		if (toggles.length && !toggles.some((item) => item.getAttribute('aria-expanded') === 'true')) {
			const current = toggles.find((item) => item.parentElement.querySelector('[aria-current]'));
			(current || toggles[0]).setAttribute('aria-expanded', 'true');
		}
		fitCategoryPanel(panel);
	}

	// Category links are out of flow, so size the panel to its longest category.
	function fitCategoryPanel(panel) {
		const heights = Array.from(panel.querySelectorAll(':scope > li > .sub-menu'), (links) => links.offsetHeight);
		if (heights.some(Boolean)) {
			panel.style.setProperty('--owp-category-height', `${Math.max(...heights)}px`);
		}
	}

	window.addEventListener('scroll', scheduleNavbarLayout, { passive: true, capture: true });
	window.addEventListener('resize', scheduleNavbarLayout);
	window.addEventListener('pageshow', scheduleNavbarLayout);
	window.addEventListener('hashchange', syncCurrentLocation);
	window.addEventListener('pageshow', syncCurrentLocation);

	function syncCurrentLocation() {
		const current = new URL(window.location.href);
		document.querySelectorAll('.owp-navbar a:is(.owp-nav-link, .owp-action)[href*="#"]').forEach((link) => {
			if (link.getAttribute('aria-current') === 'location') {
				link.removeAttribute('aria-current');
			}
			const target = new URL(link.href);
			if (current.hash && current.hash === target.hash && current.origin === target.origin
				&& current.pathname.replace(/\/$/, '') === target.pathname.replace(/\/$/, '')
				&& current.search === target.search) {
				link.setAttribute('aria-current', 'location');
			}
		});
	}

	function enhanceMenus() {
		navbarResize?.disconnect();
		navbarEditor.disconnect();
		const observeEditorClass = { attributes: true, attributeFilter: ['class'] };
		navbarEditor.observe(document.body, observeEditorClass);
		document.querySelectorAll('.owp-navbar__frame').forEach((frame) => {
			navbarResize?.observe(frame);
			const slot = frame.closest('.owp-navbar__slot');
			if (slot?.classList.contains('owp-navbar__slot--sticky')) {
				navbarResize?.observe(slot);
				const widgetDocument = slot.closest('[data-elementor-id]');
				if (widgetDocument) {
					navbarEditor.observe(widgetDocument, observeEditorClass);
				}
				slot.classList.add('owp-navbar-sticky-ready');
			}
		});
		document.querySelectorAll('.owp-navbar').forEach((nav) => {
			nav.querySelectorAll('.owp-navbar__wordpress-menu:not(.owp-navbar__wordpress-menu--enhanced)').forEach((menu) => {
				menu.querySelectorAll('.owp-navbar__submenu-toggle').forEach((toggle, index) => {
					const submenu = toggle.parentElement.querySelector(':scope > .sub-menu');
					if (submenu) {
						submenu.id = submenu.id || `${menu.id}-submenu-${index}`;
						toggle.setAttribute('aria-controls', submenu.id);
						toggle.hidden = false;
						if (menu.closest('.owp-navbar__desktop')) {
							if (!toggle.matches(categoryToggle)) {
								addSubmenuHover(menu, toggle, submenu);
							}
						}
					}
				});
				menu.querySelectorAll(':scope > li > .sub-menu').forEach((panel) => {
					if (panel.matches(categoryPanel)) {
						addCategoryHover(panel);
					}
				});
				menu.classList.add('owp-navbar__wordpress-menu--enhanced');
			});
			const drawer = nav.querySelector('.owp-navbar__drawer');
			if (drawer && typeof drawer.showModal === 'function') {
				nav.classList.add('owp-navbar--enhanced');
				nav.querySelector('.owp-navbar__open').hidden = false;
			}
		});
		syncCurrentLocation();
		scheduleNavbarLayout();
	}

	function addSubmenuHover(menu, toggle, submenu) {
		const item = toggle.parentElement;
		let closeTimer;
		item.addEventListener('pointerenter', (event) => {
			if (event.pointerType !== 'mouse') {
				return;
			}
			window.clearTimeout(closeTimer);
			const focusedPanel = document.activeElement?.closest('.sub-menu');
			if (toggle.getAttribute('aria-expanded') !== 'true' && (!menu.contains(focusedPanel) || item.contains(focusedPanel))) {
				closeSubmenus(menu, item);
				hoverOpened.add(toggle);
				openSubmenu(toggle);
			}
		});
		item.addEventListener('pointerleave', (event) => {
			if (event.pointerType === 'mouse' && hoverOpened.has(toggle)) {
				closeTimer = window.setTimeout(() => {
					if (hoverOpened.has(toggle) && !submenu.contains(document.activeElement)) {
						closeSubmenus(item);
					}
				}, 220);
			}
		});
		item.addEventListener('focusout', (event) => {
			if (!item.contains(event.relatedTarget) && !item.matches(':hover')) {
				closeSubmenus(item);
			}
		});
	}

	function addCategoryHover(panel) {
		let switchTimer;
		panel.querySelectorAll(':scope > li').forEach((item) => {
			const toggle = item.querySelector(':scope > .owp-navbar__submenu-toggle');
			item.addEventListener('pointerenter', (event) => {
				window.clearTimeout(switchTimer);
				if (event.pointerType !== 'mouse') {
					return;
				}
				// A short delay lets the pointer cross other categories on its way to the links.
				switchTimer = window.setTimeout(() => {
					const focusedLinks = document.activeElement?.closest('.sub-menu');
					if (focusedLinks !== panel && panel.contains(focusedLinks) && !item.contains(focusedLinks)) {
						return;
					}
					closeSubmenus(panel, item);
					toggle?.setAttribute('aria-expanded', 'true');
				}, 120);
			});
			item.addEventListener('pointerleave', () => window.clearTimeout(switchTimer));
		});
	}

	function closeSubmenus(scope, except = null) {
		scope.querySelectorAll('.owp-navbar__submenu-toggle[aria-expanded="true"]').forEach((toggle) => {
			// Clicking the empty part of a category panel keeps its open category.
			const inPanel = toggle.matches(categoryToggle) && toggle.closest('.sub-menu') === except;
			if (!toggle.parentElement.contains(except) && !inPanel) {
				hoverOpened.delete(toggle);
				toggle.setAttribute('aria-expanded', 'false');
			}
		});
	}

	function reserveServiceWheelSpace(wheel) {
		const widget = wheel.closest('.elementor-widget-owp-service-wheel');
		widget?.style.setProperty('--owp-wheel-layout-height', `${wheel.getBoundingClientRect().height}px`);
	}

	const serviceWheelResize = 'ResizeObserver' in window ? new ResizeObserver((entries, observer) => {
		entries.forEach(({ target }) => {
			if (target.isConnected) {
				reserveServiceWheelSpace(target);
			} else {
				observer.unobserve(target);
			}
		});
	}) : null;

	function enhanceServiceWheels() {
		document.querySelectorAll('.owp-service-wheel:not(.owp-service-wheel--ready, .owp-service-wheel--wheel-only)').forEach((wheel) => {
			const choices = wheel.querySelector('.owp-service-wheel__choices');
			const panelArea = wheel.querySelector('.owp-service-wheel__panels');
			const pieces = Array.from(choices.querySelectorAll('.owp-service-wheel__piece'));
			const panels = pieces.map((piece) => panelArea.querySelector('#' + piece.getAttribute('aria-controls')));
			let selected = 0;
			let tabStop = 0;

			function show(index) {
				pieces.forEach((piece, position) => {
					piece.setAttribute('aria-selected', String(position === index));
					panels[position].hidden = position !== index;
				});
			}

			function setTabStop(index) {
				pieces[tabStop].tabIndex = -1;
				pieces[index].tabIndex = 0;
				tabStop = index;
			}

			function select(index) {
				selected = index;
				setTabStop(index);
				show(index);
			}

			choices.setAttribute('role', 'tablist');
			pieces.forEach((piece, index) => {
				piece.disabled = false;
				piece.setAttribute('role', 'tab');
				piece.tabIndex = index === tabStop ? 0 : -1;
				panels[index].setAttribute('role', 'tabpanel');
				panels[index].setAttribute('aria-labelledby', piece.id);
				panels[index].tabIndex = 0;
				piece.addEventListener('focus', () => setTabStop(index));
				piece.addEventListener('click', () => select(index));
			});
			choices.addEventListener('pointerover', (event) => {
				const option = event.target.closest('.owp-service-wheel__option');
				const index = option ? pieces.indexOf(option.querySelector('.owp-service-wheel__piece')) : -1;
				if (event.pointerType === 'mouse' && index !== -1 && !panelArea.contains(document.activeElement)) {
					show(index);
				}
			});
			choices.addEventListener('pointerout', (event) => {
				if (event.pointerType !== 'mouse' || !event.target.closest('.owp-service-wheel__option')) {
					return;
				}
				const related = event.relatedTarget instanceof Element ? event.relatedTarget : null;
				if ((related && related.closest('.owp-service-wheel__option')) || panelArea.contains(related)) {
					return;
				}
				show(selected);
			});
			choices.addEventListener('keydown', (event) => {
				const steps = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };
				let next;
				if (event.key === 'Home') {
					next = 0;
				} else if (event.key === 'End') {
					next = pieces.length - 1;
				} else if (Object.hasOwn(steps, event.key)) {
					next = (tabStop + steps[event.key] + pieces.length) % pieces.length;
				} else {
					return;
				}
				event.preventDefault();
				select(next);
				pieces[next].focus();
			});
			show(selected);
			wheel.classList.add('owp-service-wheel--ready');
			if (wheel.closest('.elementor-widget-owp-service-wheel')) {
				reserveServiceWheelSpace(wheel);
				serviceWheelResize?.observe(wheel);
			}
		});
	}

	document.addEventListener('click', (event) => {
		closeSubmenus(document, event.target);
		const placeholder = event.target.closest('.owp-nav-link[href="#"]');
		const submenuToggle = event.target.closest('.owp-navbar__submenu-toggle')
			|| placeholder?.parentElement.querySelector(':scope > .owp-navbar__submenu-toggle:not([hidden])');
		if (submenuToggle) {
			event.preventDefault();
			// One category always stays open, so its toggle never closes it.
			const open = hoverOpened.delete(submenuToggle) || submenuToggle.matches(categoryToggle)
				|| submenuToggle.getAttribute('aria-expanded') !== 'true';
			if (open) {
				openSubmenu(submenuToggle);
			} else {
				closeSubmenus(submenuToggle.parentElement);
			}
			return;
		}

		const desktopLink = event.target.closest('.owp-navbar__desktop a');
		if (desktopLink) {
			closeSubmenus(desktopLink.closest('.owp-navbar__desktop'));
		}

		const teamControl = event.target.closest('.owp-team__card, [data-owp-team-step]');
		if (teamControl) {
			const team = teamControl.closest('.owp-team');
			const track = team.querySelector('.owp-team__track');
			const cards = Array.from(track.querySelectorAll('.owp-team__card'));
			const current = cards.findIndex((card) => card.getAttribute('aria-pressed') === 'true');
			const step = Number(teamControl.dataset.owpTeamStep);
			const selected = step ? cards[(current + step + cards.length) % cards.length] : teamControl;

			cards.forEach((card) => {
				const active = card === selected;
				card.setAttribute('aria-pressed', String(active));
				document.getElementById(card.getAttribute('aria-controls')).hidden = !active;
			});

			const cardBounds = selected.getBoundingClientRect();
			const trackBounds = track.getBoundingClientRect();
			const offset = cardBounds.left < trackBounds.left
				? cardBounds.left - trackBounds.left
				: Math.max(0, cardBounds.right - trackBounds.right);
			if (offset) {
				const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
				track.scrollBy({ left: offset, behavior: reducedMotion ? 'auto' : 'smooth' });
			}
			return;
		}

		const trigger = event.target.closest('.owp-navbar__open');
		if (trigger) {
			const drawer = document.getElementById(trigger.getAttribute('aria-controls'));
			if (drawer && !drawer.open && trigger.getClientRects().length) {
				drawer.showModal();
				trigger.setAttribute('aria-expanded', 'true');
			}
			return;
		}

		const drawer = event.target.closest('.owp-navbar__drawer[open]');
		if (!drawer) {
			return;
		}

		const bounds = drawer.getBoundingClientRect();
		const clickedBackdrop = event.target === drawer && (
			event.clientX < bounds.left || event.clientX > bounds.right ||
			event.clientY < bounds.top || event.clientY > bounds.bottom
		);
		if (clickedBackdrop || event.target.closest('a')) {
			drawer.close();
		}
	});

	document.addEventListener('close', (event) => {
		if (event.target.matches('.owp-navbar__drawer')) {
			closeSubmenus(event.target);
			event.target.closest('.owp-navbar').querySelector('.owp-navbar__open').setAttribute('aria-expanded', 'false');
		}
	}, true);

	document.addEventListener('keydown', (event) => {
		if (event.key !== 'Escape' || event.defaultPrevented) {
			return;
		}
		const menu = event.target.closest('.owp-navbar__wordpress-menu');
		for (let item = menu && event.target.closest('li'); item; item = item.parentElement.closest('li')) {
			const toggle = item.querySelector(':scope > .owp-navbar__submenu-toggle[aria-expanded="true"]');
			if (toggle && !toggle.matches(categoryToggle)) {
				closeSubmenus(item);
				toggle.focus();
				event.preventDefault();
				return;
			}
		}
		document.querySelectorAll('.owp-navbar__desktop').forEach((nav) => closeSubmenus(nav));
	});

	// Group open items on browsers that support details but ignore the name attribute.
	if (!('name' in document.createElement('details'))) {
		document.addEventListener('toggle', (event) => {
			const details = event.target;
			if (details.matches('.owp-accordion[data-owp-single] > details[open]')) {
				for (const sibling of details.parentElement.children) {
					if (sibling !== details && sibling.tagName === 'DETAILS') {
						sibling.open = false;
					}
				}
			}
		}, true);
	}

	// Number Counter: the server prints the final value, so crawlers and no-JS visitors
	// always get it. The count-up only starts once the counter is on screen.
	const enhancedCounters = new WeakSet();
	let counterObserver = null;

	function formatCounter(value, decimals, separator) {
		const thousands = separator === 'space' ? ' ' : (separator === 'none' ? '' : separator);
		const parts = Math.abs(value).toFixed(decimals).split('.');
		parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thousands);
		return (value < 0 ? '-' : '') + parts.join(separator === '.' ? ',' : '.');
	}

	function runCounter(counter) {
		const output = counter.querySelector('.owp-counter__value');
		if (!output || counter.dataset.counting) {
			return;
		}
		const start = parseFloat(counter.dataset.start) || 0;
		const end = parseFloat(counter.dataset.end) || 0;
		const decimals = parseInt(counter.dataset.decimals, 10) || 0;
		const separator = counter.dataset.separator || ',';
		const duration = Math.max(0, parseInt(counter.dataset.duration, 10) || 0);
		const delay = Math.max(0, parseInt(counter.dataset.delay, 10) || 0);
		const finalText = formatCounter(end, decimals, separator);
		if (start === end || duration === 0) {
			output.textContent = finalText;
			return;
		}
		counter.dataset.counting = '1';
		// Reserve the final width so the layout does not shift while counting.
		output.textContent = finalText;
		counter.style.minWidth = `${counter.getBoundingClientRect().width}px`;
		output.textContent = formatCounter(start, decimals, separator);
		window.setTimeout(() => {
			let begin = 0;
			const step = (now) => {
				begin = begin || now;
				const progress = Math.min(1, (now - begin) / duration);
				const eased = 1 - Math.pow(1 - progress, 3);
				output.textContent = formatCounter(start + (end - start) * eased, decimals, separator);
				if (progress < 1) {
					window.requestAnimationFrame(step);
				} else {
					output.textContent = finalText;
					counter.style.minWidth = '';
					delete counter.dataset.counting;
				}
			};
			window.requestAnimationFrame(step);
		}, delay);
	}

	function enhanceCounters() {
		if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
			return;
		}
		counterObserver = counterObserver || new IntersectionObserver((entries) => {
			entries.forEach((entry) => {
				const counter = entry.target;
				if (entry.isIntersecting && !counter.dataset.counted) {
					counter.dataset.counted = '1';
					runCounter(counter);
					if (!counter.hasAttribute('data-repeat')) {
						counterObserver.unobserve(counter);
					}
				} else if (!entry.isIntersecting && counter.hasAttribute('data-repeat')) {
					delete counter.dataset.counted;
				}
			});
		}, { threshold: 0.4 });
		document.querySelectorAll('.owp-counter').forEach((counter) => {
			if (!enhancedCounters.has(counter)) {
				enhancedCounters.add(counter);
				counterObserver.observe(counter);
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', enhanceMenus);
		document.addEventListener('DOMContentLoaded', enhanceServiceWheels);
		document.addEventListener('DOMContentLoaded', enhanceCounters);
	} else {
		enhanceMenus();
		enhanceServiceWheels();
		enhanceCounters();
	}

	if (window.jQuery) {
		window.jQuery(window).on('elementor/frontend/init', () => {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/owp-navbar.default', enhanceMenus);
			window.elementorFrontend.hooks.addAction('frontend/element_ready/owp-service-wheel.default', enhanceServiceWheels);
			window.elementorFrontend.hooks.addAction('frontend/element_ready/owp-counter.default', enhanceCounters);
		});
	}
})();

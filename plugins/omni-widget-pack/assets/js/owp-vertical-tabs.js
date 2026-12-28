/* global elementorFrontend, jQuery */
(function ($) {
	'use strict';

	const rootSelector = '[data-owp-vertical-tabs]';
	const panelSelector = 'a[data-owp-panel]';
	const widgetTypes = ['owp-vertical-tabs.default', 'owp-vertical-tabs-container.default'];
	const instances = new WeakMap();
	const editorInstances = new WeakSet();

	function decodeHash(hash) {
		try {
			return decodeURIComponent(hash.slice(1));
		} catch (error) {
			return '';
		}
	}

	function init(root) {
		if (instances.has(root)) return instances.get(root);

		const navigation = root.querySelector(':scope > .e-n-tabs-heading');
		const tabs = Array.from(navigation.querySelectorAll(panelSelector));
		const panels = new Map(Array.from(root.querySelectorAll(':scope > .e-n-tabs-content > .owp-vertical-tabs__panel'), panel => [panel.id, panel]));
		const tablist = navigation.getAttribute('role') === 'tablist';

		// The server may have selected a deep link. Back to the base URL restores the saved default.
		const initial = navigation.querySelector(':scope > [data-owp-default]')
			|| navigation.querySelector(':scope > [aria-selected="true"], :scope > [aria-current]') || tabs[0];
		const page = initial && !initial.matches(panelSelector) ? initial : null;

		function activate(active) {
			// A current page link has no panel. Keep the first panel visible alongside it.
			const visible = active === page ? tabs[0] : active;
			if (page) {
				if (active === page) page.setAttribute('aria-current', 'page');
				else page.removeAttribute('aria-current');
			}
			root.style.setProperty('--owp-tabs-slide', Math.max(0, tabs.indexOf(visible)));
			tabs.forEach(tab => {
				const selected = tab === active;
				if (tablist) {
					tab.setAttribute('aria-selected', String(selected));
					tab.tabIndex = selected ? 0 : -1;
				} else if (selected) {
					tab.setAttribute('aria-current', 'true');
				} else {
					tab.removeAttribute('aria-current');
				}
				panels.get(tab.dataset.owpPanel).hidden = tab !== visible;
			});
		}

		function open(id, scroll) {
			const tab = tabs.find(item => item.dataset.owpPanel === id);
			if (!tab) return false;
			activate(tab);
			if (scroll) root.scrollIntoView({ block: 'start' });
			return true;
		}

		if (tablist) {
			navigation.addEventListener('keydown', event => {
				const current = tabs.indexOf(event.target);
				if (current < 0) return;
				const offsets = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 };
				if (event.key === ' ') {
					event.preventDefault();
					tabs[current].click();
				} else if (event.key === 'Home' || event.key === 'End' || Object.hasOwn(offsets, event.key)) {
					event.preventDefault();
					const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1
						: (current + offsets[event.key] + tabs.length) % tabs.length;
					tabs[next].focus();
					tabs[next].click();
				}
			});
		}

		const paths = new Map();
		tabs.forEach(tab => {
			if (tab.getAttribute('href').startsWith('#')) return;
			const url = new URL(tab.href);
			if (url.origin === location.origin) paths.set(url.pathname.replace(/\/$/, ''), tab);
		});

		function sync(scroll) {
			if (location.hash && open(decodeHash(location.hash), scroll)) return;
			const match = paths.get(location.pathname.replace(/\/$/, ''));
			activate(match || initial);
			if (match && scroll && !location.hash) root.scrollIntoView({ block: 'start' });
		}

		// Panel id for a clean tab URL on this page, from a menu or any other link.
		const panelFor = pathname => paths.get(pathname.replace(/\/$/, ''))?.dataset.owpPanel;
		const instance = { open, sync, panelFor };
		instances.set(root, instance);
		sync(false);
		return instance;
	}

	function applyLocation(scroll) {
		document.querySelectorAll(rootSelector).forEach(root => init(root).sync(scroll));
	}

	document.addEventListener('click', event => {
		const link = event.target.closest('a[href]');
		if (!link || event.defaultPrevented || event.button !== 0 || event.altKey || event.ctrlKey
			|| event.metaKey || event.shiftKey || (link.target && link.target !== '_self') || link.hasAttribute('download')) return;

		const url = new URL(link.href, location.href);
		if (url.origin !== location.origin) return;
		if (link.matches(panelSelector) && !url.hash) {
			const owner = link.closest(rootSelector);
			if (!owner || !init(owner).open(link.dataset.owpPanel, false)) return;
			event.preventDefault();
			url.search = location.search;
			if (url.href !== location.href) history.pushState(null, '', url.href);
			return;
		}
		// A menu link to a clean tab URL of this page switches the tab in place.
		if (!url.hash && url.search === location.search && url.pathname !== location.pathname) {
			for (const root of document.querySelectorAll(rootSelector)) {
				const instance = init(root);
				const id = instance.panelFor(url.pathname);
				if (id && instance.open(id, true)) {
					event.preventDefault();
					history.pushState(null, '', url.href);
					return;
				}
			}
			return;
		}
		if (url.pathname !== location.pathname || url.search !== location.search || !url.hash) return;
		const id = decodeHash(url.hash);
		const root = document.getElementById(id)?.closest(rootSelector);
		if (!root || !init(root).open(id, !link.matches(panelSelector))) return;

		event.preventDefault();
		if (decodeHash(location.hash) !== id) history.pushState(null, '', url.hash);
	}, true);

	window.addEventListener('hashchange', () => applyLocation(true));
	window.addEventListener('popstate', () => applyLocation(false));
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', () => applyLocation(true), { once: true });
	} else {
		applyLocation(true);
	}

	// The Elementor editor uses its native nested-tabs markup and editing behavior.
	let attached = false;
	function attachEditorPreview() {
		if (attached || !window.elementorFrontend?.elementsHandler) return;
		attached = true;
		const manager = elementorFrontend.elementsHandler;
		let editorHandler;
		async function initWidget($element) {
			const root = $element[0].querySelector(':scope > .e-n-tabs, :scope > .elementor-widget-container > .e-n-tabs');
			if (!root) return;
			if (root.matches(rootSelector)) {
				init(root);
				return;
			}
			if (!elementorFrontend.isEditMode() || editorInstances.has(root)) return;
			editorInstances.add(root);
			const intro = $element[0].querySelector(':scope > .owp-vertical-tabs__intro, :scope > .elementor-widget-container > .owp-vertical-tabs__intro');
			if (intro) root.prepend(intro);
			previewDeck(root, $element.data('id'));
			editorHandler ||= Promise.resolve(manager.getHandler('nested-tabs.default'));
			const Handler = await editorHandler;
			if (!Handler || !root.isConnected) return;
			manager.addHandler(Handler, { $element, elementName: 'nested-tabs.default' });
			const settings = window.elementor?.getContainer($element.data('id'))?.settings;
			const marked = settings?.get('tabs')?.models?.findIndex(tab => tab.get('owp_default_active') === 'yes');
			const index = marked >= 0 ? marked : Number(settings?.get('owp_active_item')) - 1;
			const title = root.querySelectorAll(':scope > .e-n-tabs-heading > .e-n-tab-title')[index];
			if (title && title.getAttribute('aria-selected') !== 'true') title.click();
		}
		widgetTypes.forEach(type => elementorFrontend.hooks.addAction('frontend/element_ready/' + type, initWidget));
		if (elementorFrontend.isEditMode()) {
			$(function () {
				$(widgetTypes.map(type => '[data-widget_type="' + type + '"]').join(',')).each(function () {
					initWidget($(this));
				});
			});
		}
	}
	function previewDeck(root, id) {
		const owner = window.elementor?.getContainer(id);
		const content = root.querySelector(':scope > .e-n-tabs-content');
		if (!owner || !content || !root.closest('.owp-vertical-tabs--deck')) return;
		const tabs = owner.settings.get('tabs');
		const stage = document.createElement('div');
		stage.className = 'owp-vertical-tabs__stage';
		stage.setAttribute('aria-hidden', 'true');
		const track = document.createElement('div');
		track.className = 'owp-vertical-tabs__track';
		stage.append(track);
		content.prepend(stage);
		function sync() {
			const titles = Array.from(root.querySelectorAll(':scope > .e-n-tabs-heading > .e-n-tab-title'));
			const index = Math.max(0, titles.findIndex(title => title.getAttribute('aria-selected') === 'true'));
			const photo = tabs?.at(index)?.get('owp_deck_image')?.url;
			if (track.dataset.photo === (photo || '')) return;
			track.dataset.photo = photo || '';
			const layer = document.createElement('div');
			layer.className = 'owp-vertical-tabs__image';
			if (photo) {
				const image = document.createElement('img');
				image.alt = '';
				image.src = photo;
				layer.append(image);
			}
			track.replaceChildren(layer);
		}
		new MutationObserver(sync).observe(root.querySelector(':scope > .e-n-tabs-heading'), {
			subtree: true, childList: true, attributes: true, attributeFilter: ['aria-selected']
		});
		sync();
	}
	if ($) $(window).on('elementor/frontend/init', attachEditorPreview);
	attachEditorPreview();
}(window.jQuery));

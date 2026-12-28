(() => {
	// Delegate so Elementor can replace the preview without rebinding handlers.
	function select(tab) {
		const root = tab.closest('.owp-cfaq');
		root.querySelectorAll('[role="tab"]').forEach(button => {
			button.setAttribute('aria-selected', String(button === tab));
			button.tabIndex = button === tab ? 0 : -1;
		});
		root.querySelectorAll('[role="tabpanel"]').forEach(panel => {
			panel.hidden = panel.id !== tab.getAttribute('aria-controls');
		});
	}

	document.addEventListener('click', event => {
		const tab = event.target.closest('.owp-cfaq__tab');
		if (tab) select(tab);
	});

	document.addEventListener('keydown', event => {
		const tab = event.target.closest('.owp-cfaq__tab');
		if (!tab) return;
		const tabs = Array.from(tab.parentElement.children);
		const index = tabs.indexOf(tab);
		const next = {
			ArrowUp: (index + tabs.length - 1) % tabs.length,
			ArrowDown: (index + 1) % tabs.length,
			Home: 0,
			End: tabs.length - 1,
		}[event.key];
		if (next === undefined) return;
		event.preventDefault();
		select(tabs[next]);
		tabs[next].focus();
	});
})();

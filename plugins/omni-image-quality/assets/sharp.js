/* When an image is drawn larger than its markup claims, ask for a file that fits. */
(function () {
	'use strict';

	// Tabs, carousels and the Elementor preview can resize without a window resize.
	var observer = window.ResizeObserver && new ResizeObserver(function (entries) {
		entries.forEach(function (entry) { check(entry.target); });
	});

	function track(img) {
		if (observer && img.srcset) observer.observe(img);
		check(img);
	}

	function check(img) {
		// With srcset, naturalWidth is the width the markup claims, not the file's width.
		if (!img.srcset || !img.complete || !img.naturalWidth || !img.naturalHeight) return;
		var width = img.clientWidth;
		var height = img.clientHeight;
		if (!width || !height) return;
		var byHeight = height * img.naturalWidth / img.naturalHeight;
		var fit = getComputedStyle(img).objectFit;
		if (fit === 'cover') width = Math.max(width, byHeight);
		else if (fit === 'contain' || fit === 'scale-down') width = Math.min(width, byHeight);
		// Supply CSS pixels. The browser applies device pixel ratio when choosing a candidate.
		var sizes = Math.ceil(width) + 'px';
		if (width > img.naturalWidth + 1 && img.sizes !== sizes) img.sizes = sizes;
	}

	function checkAll() {
		Array.prototype.forEach.call(document.images, track);
	}

	// Load events do not bubble, so listen while they travel down. This also covers sliders and popups.
	document.addEventListener('load', function (event) {
		if (event.target instanceof HTMLImageElement) track(event.target);
	}, true);

	var timer;
	window.addEventListener('resize', function () {
		clearTimeout(timer);
		timer = setTimeout(checkAll, 250);
	});
	window.addEventListener('load', checkAll);
	checkAll();
}());

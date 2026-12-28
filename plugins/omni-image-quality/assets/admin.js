(function () {
	'use strict';

	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var get = function (id) { return document.getElementById('oiq-' + id); };
	var start = get('start');
	if (!start) return;
	var stop = get('stop');
	var status = get('status');
	var progress = get('progress');
	var total = Number(start.dataset.total);
	var running = false;

	function request(data) {
		var body = new URLSearchParams(Object.assign({ action: 'oiq_optimize', _ajax_nonce: oiq.nonce }, data));
		return fetch(oiq.url, { method: 'POST', credentials: 'same-origin', body: body }).then(function (response) {
			if (response.status === 403) throw Object.assign(new Error(), { expired: true });
			if (!response.ok) throw new Error();
			return response.json();
		}).then(function (result) {
			if (!result || !result.success) throw new Error();
			return result.data;
		});
	}

	function show(done) {
		progress.value = done;
		/* translators: 1: optimized images, 2: all images. */
		get('count').textContent = sprintf(__('%1$d of %2$d images optimized', 'omni-image-quality'), done, total);
	}

	function report(image) {
		var item = document.createElement('li');
		item.textContent = (image.title || '#' + image.id) + ': ' + image.error;
		get('errors').append(item);
	}

	async function run() {
		var all = get('all').checked;
		var done = all ? 0 : Number(start.dataset.done);
		var after = 0;
		var failures = 0;
		var before = 0;
		var saved = 0;
		running = true;
		start.disabled = true;
		stop.hidden = false;
		get('errors').textContent = '';
		status.textContent = __('Working…', 'omni-image-quality');
		show(done);

		while (running) {
			var data = { after: after };
			if (all) data.all = 1;
			// The first failure is retried: the plugin then keeps the old sizes, which needs less memory.
			if (failures > 1) data.skip = 1;
			var image;
			try {
				image = await request(data);
			} catch (error) {
				failures++;
				if (error.expired || failures > 3) {
					status.textContent = __('Stopped. Check your connection, reload this page and continue.', 'omni-image-quality');
					break;
				}
				continue;
			}
			failures = 0;
			if (image.finished) {
				total = image.total;
				done = image.done;
				show(done);
				status.textContent = before
					/* translators: %d: percentage saved. */
					? sprintf(__('Finished. Images are %d%% smaller. Clear your page cache if you use one.', 'omni-image-quality'), Math.round(100 * saved / before))
					: __('Finished. Nothing left to optimize.', 'omni-image-quality');
				break;
			}
			after = image.id;
			if (image.error) {
				report(image);
			} else {
				before += image.before;
				saved += image.before - image.after;
				show(++done);
			}
		}

		if (!running) status.textContent = __('Stopped. Click Optimize images to continue.', 'omni-image-quality');
		running = false;
		start.dataset.done = done;
		start.disabled = false;
		stop.hidden = true;
	}

	start.addEventListener('click', run);
	stop.addEventListener('click', function () { running = false; });
}());

/* Convert chosen images into separate WebP items. */
(function () {
	'use strict';

	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var choose = document.getElementById('oiq-choose');
	var button = document.getElementById('oiq-convert');
	var status = document.getElementById('oiq-convert-status');
	var table = document.getElementById('oiq-list');
	var body = table.tBodies[0];
	var rows = new Map();
	var frame;

	function add(image) {
		if (rows.has(image.id)) return;
		var row = body.insertRow();
		var name = document.createElement('th');
		name.scope = 'row';
		if (image.thumb) {
			var picture = document.createElement('img');
			picture.src = image.thumb;
			picture.alt = '';
			name.append(picture);
		}
		name.append(image.title || '#' + image.id);
		row.append(name);
		var entry = { id: image.id, title: image.title, done: false, before: row.insertCell(), after: row.insertCell(), result: row.insertCell() };
		entry.result.textContent = __('Ready', 'omni-image-quality');
		rows.set(image.id, entry);
		table.hidden = false;
		button.disabled = false;
	}

	async function convert(entry) {
		entry.result.textContent = __('Converting…', 'omni-image-quality');
		var data;
		try {
			var response = await fetch(oiq.url, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ action: 'oiq_convert', _ajax_nonce: oiq.convertNonce, id: entry.id }) });
			var json = await response.json();
			data = json.success ? json.data : { status: 'failed', message: json.data && json.data.message };
		} catch (error) {
			data = { status: 'failed' };
		}
		entry.done = data.status !== 'failed';
		entry.before.textContent = data.before || '';
		entry.after.textContent = data.after || '';
		var labels = {
			converted: __('Converted', 'omni-image-quality'),
			exists: __('Already converted', 'omni-image-quality'),
			skipped: __('Skipped', 'omni-image-quality'),
			failed: __('Failed', 'omni-image-quality')
		};
		entry.result.textContent = labels[data.status] + (data.message ? ': ' + data.message : '');
		if (data.status === 'failed' && !data.message) entry.result.textContent += ': ' + __('The server stopped or your session ended. Reload the page and try again.', 'omni-image-quality');
		if (data.link) {
			var link = document.createElement('a');
			link.href = data.link;
			link.textContent = __('View', 'omni-image-quality');
			entry.result.append(' ', link);
		}
		return data.status;
	}

	choose.addEventListener('click', function () {
		if (!frame) {
			frame = wp.media({
				title: __('Choose images to convert', 'omni-image-quality'),
				button: { text: __('Add to list', 'omni-image-quality') },
				library: { type: ['image/jpeg', 'image/png'] },
				multiple: 'add'
			});
			frame.on('select', function () {
				frame.state().get('selection').each(function (item) {
					var sizes = item.get('sizes') || {};
					add({ id: item.id, title: item.get('title'), thumb: (sizes.thumbnail || {}).url || item.get('url') });
				});
			});
		}
		frame.open();
	});

	button.addEventListener('click', async function () {
		var waiting = Array.from(rows.values()).filter(function (entry) { return !entry.done; });
		var count = { converted: 0, exists: 0, skipped: 0, failed: 0 };
		button.disabled = choose.disabled = true;
		for (var i = 0; i < waiting.length; i++) {
			/* translators: 1: current image, 2: number of images. */
			status.textContent = sprintf(__('Converting %1$d of %2$d…', 'omni-image-quality'), i + 1, waiting.length);
			count[await convert(waiting[i])]++;
		}
		/* translators: 1-4: number of images. */
		status.textContent = sprintf(__('Finished: %1$d converted, %2$d already converted, %3$d skipped, %4$d failed.', 'omni-image-quality'), count.converted, count.exists, count.skipped, count.failed);
		choose.disabled = false;
		// Failed images stay in the list, so the button retries only those.
		button.disabled = !count.failed;
	});

	oiq.images.forEach(add);
}());

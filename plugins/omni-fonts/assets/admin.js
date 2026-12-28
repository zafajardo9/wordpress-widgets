(() => {
	const choose = document.getElementById('omf-select');
	if (!choose) return;
	const id = document.getElementById('omf-id');
	const family = document.getElementById('omf-family');
	const file = document.getElementById('omf-file');
	const add = document.getElementById('omf-add');
	let picker;
	choose.addEventListener('click', () => {
		if (!picker) {
			picker = wp.media({ title: choose.textContent, multiple: false });
			picker.on('select', () => {
				const item = picker.state().get('selection').first().toJSON();
				const valid = /\.(woff2?|otf|ttf)$/i.test(item.filename);
				id.value = valid ? item.id : '';
				add.disabled = !valid;
				file.textContent = valid ? item.filename : choose.dataset.error;
				if (valid) {
					family.value = item.filename.replace(/\.[^.]+$/, '').replace(/[-_](regular|bold|italic|bolditalic)$/i, '').replace(/[_-]+/g, ' ');
					family.select();
				}
			});
		}
		picker.open();
	});
})();

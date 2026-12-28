(() => {
	const { __, sprintf } = wp.i18n;
	let loading;

	function loadParsers() {
		if (!loading) {
			loading = new Promise((resolve, reject) => {
				const script = document.createElement('script');
				script.src = owpFaqImport.parser;
				script.onload = () => resolve(window.owpFaqParsers);
				script.onerror = () => {
					loading = null;
					reject(new Error(__('Could not load the spreadsheet reader. Please retry.', 'omni-widget-pack')));
				};
				document.head.append(script);
			});
		}
		return loading;
	}

	async function readRows(file) {
		if (file.size > 5 * 1024 * 1024 || !/\.(xlsx|csv|tsv)$/i.test(file.name)) {
			throw new Error(__('Choose an XLSX, CSV or TSV file up to 5 MB.', 'omni-widget-pack'));
		}
		const parser = await loadParsers();
		if (/\.xlsx$/i.test(file.name)) {
			try {
				return await parser.xlsx(file);
			} catch {
				throw new Error(__('Cannot read this workbook. Export the FAQ sheet as UTF-8 CSV and retry.', 'omni-widget-pack'));
			}
		}
		const result = parser.csv.parse(await file.text(), {
			delimiter: /\.tsv$/i.test(file.name) ? '\t' : '',
			delimitersToGuess: [',', ';', '\t'],
		});
		if (result.errors.length) throw new Error(__('Check the CSV delimiters and quoted cells.', 'omni-widget-pack'));
		return result.data;
	}

	const key = name => name.trim().replace(/[A-Z]/g, letter => letter.toLowerCase());

	function questions(rows) {
		const clean = value => String(value ?? '').trim();
		const start = rows.findIndex(row => row.some(clean));
		const headers = (rows[start] || []).map(cell => key(clean(cell)));
		const columns = ['category', 'question', 'answer'];
		if (columns.some(name => !headers.includes(name) || headers.indexOf(name) !== headers.lastIndexOf(name))) {
			throw new Error(__('Include one header each for Category, Question and Answer.', 'omni-widget-pack'));
		}
		const items = [];
		for (let i = start + 1; i < rows.length; i++) {
			const [category, question, answer] = columns.map(name => clean(rows[i][headers.indexOf(name)]));
			if (!category && !question && !answer) continue;
			if (!category || !question || !answer) {
				throw new Error(sprintf(__('Row %d needs a category, question and answer.', 'omni-widget-pack'), i + 1));
			}
			items.push({ category, question, answer });
		}
		if (!items.length) throw new Error(__('No questions found.', 'omni-widget-pack'));
		return items;
	}

	function importRows(container, items, replace) {
		const tabs = container.settings.get('faq_tabs').toJSON();
		const existing = new Map(tabs.map(tab => [key(tab.category), tab]));
		const additions = new Map();
		for (const { category } of items) {
			const id = key(category);
			if (!additions.has(id) && (replace || !existing.has(id))) {
				const previous = existing.get(id);
				additions.set(id, { category, label: previous?.label || '', image: previous?.image || { url: '', id: '' } });
			}
		}

		// Use Elementor commands so each inserted model has its own editable
		// repeater container and undo restores the entire previous spreadsheet.
		const history = $e.internal('document/history/start-log', {
			type: 'change', title: __('Import FAQs', 'omni-widget-pack'),
		});
		try {
			for (const [name, rows] of [['faq_tabs', [...additions.values()]], ['faq_items', items]]) {
				if (replace) {
					for (let index = container.settings.get(name).length - 1; index >= 0; index--) {
						$e.run('document/repeater/remove', { container, name, index });
					}
				}
				rows.forEach((model, index) => {
					$e.run('document/repeater/insert', {
						container, name, model, renderAfterInsert: name === 'faq_items' && index === rows.length - 1,
					});
				});
			}
		} finally {
			$e.internal('document/history/end-log', { id: history });
		}
	}

	document.addEventListener('click', event => {
		const button = event.target.closest('.owp-faq-import button');
		if (button) button.parentElement.querySelector('input').click();
	});

	document.addEventListener('change', async event => {
		const input = event.target;
		if (!input.matches('.owp-faq-import input[type=file]') || !input.files.length) return;
		const file = input.files[0];
		input.value = '';
		const box = input.closest('.owp-faq-import');
		const status = box.querySelector('[role=status]');
		const replace = box.querySelector('select').value === 'replace';
		const button = box.querySelector('button');
		button.disabled = true;
		status.textContent = __('Reading spreadsheet…', 'omni-widget-pack');
		try {
			const view = elementor.getPanelView().getCurrentPageView().getOption('editedElementView');
			const items = questions(await readRows(file));
			if (!box.isConnected || view !== elementor.getPanelView().getCurrentPageView().getOption('editedElementView')) return;
			if (replace && !window.confirm(sprintf(__('Replace all FAQ rows with %d questions? Matching categories keep their images and display names.', 'omni-widget-pack'), items.length))) {
				status.textContent = '';
				return;
			}
			importRows(view.getContainer(), items, replace);
			status.textContent = sprintf(__('Imported %d questions. Review below and save the page.', 'omni-widget-pack'), items.length);
		} catch (error) {
			status.textContent = error.message;
		} finally {
			button.disabled = false;
		}
	});
})();

(function () {
	const editor = window.elementor;

	const withDescendants = Base => class extends Base {
		getModel() {
			if (!this.modelClass) {
				const NestedModel = super.getModel();
				this.modelClass = class extends NestedModel {
					getDefaultChildren() {
						// Elementor assigns IDs to direct children only.
						function assignChildIds(element) {
							element.elements?.forEach(child => {
								child.id = window.elementorCommon.helpers.getUniqueId();
								assignChildIds(child);
							});
						}

						const children = JSON.parse(JSON.stringify(super.getDefaultChildren()));
						children.forEach(assignChildIds);
						return children;
					}
				};
			}
			return this.modelClass;
		}
	};

	function registerContainers() {
		const NestedElement = editor.modules.elements.types.NestedElementBase;
		class OmniContainer extends NestedElement {
			getType() {
				return 'owp-container';
			}
		}

		const ContainerWithDescendants = withDescendants(NestedElement);

		class HeroContainer extends ContainerWithDescendants {
			getType() {
				return 'owp-hero-container';
			}
		}

		class FormSection extends ContainerWithDescendants {
			getType() {
				return 'owp-form-section';
			}
		}

		class CurvedSection extends NestedElement {
			getType() {
				return 'owp-curved-section';
			}
		}

		editor.elementsManager.registerElementType(new OmniContainer());
		editor.elementsManager.registerElementType(new HeroContainer());
		editor.elementsManager.registerElementType(new FormSection());
		editor.elementsManager.registerElementType(new CurvedSection());
	}

	if (typeof editor.modules.elements.types.NestedElementBase === 'function') {
		registerContainers();
	} else {
		window.elementorCommon.elements.$window.one('elementor/nested-element-type-loaded', registerContainers);
	}

	// Elementor's Add Item command creates one empty, locked tab. Supply
	// its editable regions before creation so undo and redo include both.
	function registerTabRegions() {
		const Dependency = window.$e?.modules?.hookData?.Dependency;
		if (!Dependency) return;
		class TabRegions extends Dependency {
			getId() {
				return 'owp-vertical-tabs-container-regions';
			}

			getCommand() {
				return 'document/elements/create';
			}

			getConditions({ container, model }) {
				return container?.model?.get('widgetType') === 'owp-vertical-tabs-container'
					&& model?.elType === 'container' && model.isLocked && !model.elements
					&& window.$e.commands.currentTrace.includes('document/repeater/insert');
			}

			apply({ container, model }) {
				const template = container.model.config.defaults.elements[0];
				model.settings = { ...model.settings, content_width: 'full' };
				model.elements = template.elements.map(region => ({
					...region,
					id: window.elementorCommon.helpers.getUniqueId(),
					settings: { ...region.settings },
					elements: [],
				}));
				return true;
			}
		}
		new TabRegions().register();
	}

	// Keep the choice on the item so it follows drag-and-drop reordering.
	const watchedTabs = new WeakSet();
	function watchDefaultTab(panel, model) {
		const tabs = model.get('settings')?.get('tabs');
		if (!tabs?.on || watchedTabs.has(tabs)) return;
		watchedTabs.add(tabs);
		const key = 'owp_default_active';
		tabs.on('change:' + key, selected => {
			if (selected.get(key) !== 'yes') return;
			tabs.each(tab => {
				if (tab !== selected && tab.get(key) === 'yes') tab.set(key, '');
			});
		});
		tabs.on('add', added => {
			// Duplicating the default tab should keep the original selected.
			if (added.get(key) === 'yes' && tabs.some(tab => tab !== added && tab.get(key) === 'yes')) {
				added.set(key, '');
			}
		});
	}

	for (const type of ['owp-vertical-tabs', 'owp-vertical-tabs-container']) {
		editor.hooks.addAction('panel/open_editor/widget/' + type, watchDefaultTab);
	}

	let registeringTabs = false;
	async function registerVerticalTabs() {
		const manager = editor.elementsManager;
		if (registeringTabs || !manager) return;
		registeringTabs = true;
		try {
			for (let attempt = 0; attempt < 200; attempt++) {
				const nativeType = manager.getElementTypeClass('nested-tabs');
				if (nativeType?.getType() === 'nested-tabs') {
					class VerticalTabs extends nativeType.constructor {
						getType() {
							return 'owp-vertical-tabs';
						}
					}
					class VerticalTabsContainer extends withDescendants(VerticalTabs) {
						getType() {
							return 'owp-vertical-tabs-container';
						}
					}
					manager.registerElementType(new VerticalTabs());
					manager.registerElementType(new VerticalTabsContainer());
					registerTabRegions();
					window.elementorCommon.elements.$window.off('elementor/nested-element-type-loaded', registerVerticalTabs);
					return;
				}
				await new Promise(resolve => setTimeout(resolve, 50));
			}
		} finally {
			registeringTabs = false;
		}
	}

	window.elementorCommon.elements.$window.on('elementor/nested-element-type-loaded', registerVerticalTabs);
	registerVerticalTabs();
})();

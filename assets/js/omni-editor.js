(function () {
	const editor = window.elementor;

	function registerContainers() {
		const NestedElement = editor.modules.elements.types.NestedElementBase;
		class OmniContainer extends NestedElement {
			getType() {
				return 'owp-container';
			}
		}

		class ContainerWithDescendants extends NestedElement {
			getModel() {
				if (!this.modelClass) {
					const NestedModel = super.getModel();
					this.modelClass = class extends NestedModel {
						getDefaultChildren() {
							// Elementor assigns IDs to direct children only.
							function assignChildIds(element) {
								element.elements.forEach(child => {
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
		}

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
})();

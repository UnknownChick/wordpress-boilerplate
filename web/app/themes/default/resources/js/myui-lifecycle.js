import {
	Accordion,
	Drawer,
	Dropdown,
	Modal,
	Pagination,
	Sidebar,
	Tabs,
	Toast,
	Tooltip,
} from 'myui';

const components = [
	['.accordion', Accordion],
	['.drawer', Drawer],
	['.dropdown', Dropdown],
	['dialog.modal', Modal],
	['.pagination', Pagination],
	['.sidebar', Sidebar],
	['.tabs', Tabs],
	['[data-toast-trigger]', Toast],
	['[data-tooltip]', Tooltip],
];

/** Remove My UI listeners and overlays before replacing injected markup. */
export function destroyMyUI(root) {
	for (const [selector, Component] of components) {
		const elements = [
			...(root.matches?.(selector) ? [root] : []),
			...root.querySelectorAll(selector),
		];
		for (const element of elements) {
			const instance = Component.getInstance(element);
			if (instance instanceof Component) instance.destroy();
		}
	}
}

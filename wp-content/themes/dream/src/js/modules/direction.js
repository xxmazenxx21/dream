/**
 * Current document direction. Prefer CSS logical properties over branching on
 * this - it exists for the rare case where JS genuinely needs to know.
 *
 * @returns {'rtl'|'ltr'} Document direction.
 */
export function direction() {
	return document.documentElement.getAttribute( 'dir' ) === 'rtl' ? 'rtl' : 'ltr';
}

/**
 * Shared open state for the right-side mini-cart sheet.
 * Synced from CartManager via Alpine ($store.cartDrawer.open) so the sticky
 * header can stay visible while the drawer is open.
 */
export default {
    open: false,
}

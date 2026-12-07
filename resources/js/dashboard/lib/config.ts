/** The dashboard is served by the same Laravel app as the storefront and the API, so everything is same-origin. */
export const STOREFRONT_URL = window.location.origin

export const API_URL = `${STOREFRONT_URL}/api/v1`

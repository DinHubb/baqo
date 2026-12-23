import { useLocalStorage } from '@vueuse/core';

/** Link id of the last application sent from this browser, for the "order status" menu item. */
export function useLastOrder() {
    return useLocalStorage('baqo-last-order', '', { initOnMounted: true });
}

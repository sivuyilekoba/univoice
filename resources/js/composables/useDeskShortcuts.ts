import { ref } from 'vue';
import type { Ref } from 'vue';

const open = ref(false);

/**
 * Shared open state for the desk keyboard-shortcuts dialog so the layout
 * trigger, the mobile drawer and the `?` shortcut all control one dialog.
 */
export function useDeskShortcuts(): {
    open: Ref<boolean>;
    show: () => void;
    hide: () => void;
} {
    return {
        open,
        show: () => {
            open.value = true;
        },
        hide: () => {
            open.value = false;
        },
    };
}

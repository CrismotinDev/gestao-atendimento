import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import type { FlashToast } from '@/types/ui';

export const flashToast = ref<FlashToast & { visible: boolean }>({
    type: 'info',
    message: '',
    visible: false,
});

let dismissTimer: ReturnType<typeof setTimeout> | undefined;

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;

        if (!data) {
            return;
        }

        flashToast.value = { ...data, visible: true };
        if (dismissTimer) clearTimeout(dismissTimer);
        dismissTimer = setTimeout(() => {
            flashToast.value.visible = false;
        }, 4000);
    });
}

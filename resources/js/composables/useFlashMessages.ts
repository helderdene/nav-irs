import { router, usePage } from '@inertiajs/vue3';
import { onMounted, onUnmounted } from 'vue';
import { toast } from 'vue-sonner';

export function useFlashMessages(): void {
    const showFlash = () => {
        const flash = usePage().props.flash;
        if (flash?.success) toast.success(flash.success);
        if (flash?.error) toast.error(flash.error);
        if (flash?.warning) toast.warning(flash.warning);
    };

    let removeListener: (() => void) | undefined;

    onMounted(() => {
        showFlash();
        removeListener = router.on('finish', showFlash);
    });

    onUnmounted(() => {
        removeListener?.();
    });
}

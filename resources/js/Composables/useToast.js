import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

const toast = ref({
    visivel: false,
    tipo: 'success',
    mensagem: '',
});
let toastTimeout = null;

export function useToast() {
    function mostrarFeedback(mensagem, tipo = 'success') {
        toast.value = {
            visivel: true,
            tipo,
            mensagem,
        };

        if (toastTimeout) {
            clearTimeout(toastTimeout);
        }

        toastTimeout = setTimeout(() => {
            toast.value.visivel = false;
        }, 4000);
    }

    return {
        toast,
        mostrarFeedback,
    };
}
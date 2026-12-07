<script setup>
import Button from './Button.vue';

defineProps({
    open: Boolean,
    title: { type: String, default: 'Confirmation' },
    message: String,
    confirmLabel: { type: String, default: 'Confirmer' },
    danger: { type: Boolean, default: true },
});
defineEmits(['confirm', 'cancel']);
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-slate-900/50" @click="$emit('cancel')"></div>
        <div class="relative w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
            <h3 class="text-lg font-semibold text-slate-900">{{ title }}</h3>
            <p class="mt-2 text-sm text-slate-600">{{ message }}</p>
            <div class="mt-6 flex justify-end gap-2">
                <Button variant="secondary" @click="$emit('cancel')">Annuler</Button>
                <Button :variant="danger ? 'danger' : 'primary'" @click="$emit('confirm')">{{ confirmLabel }}</Button>
            </div>
        </div>
    </div>
</template>
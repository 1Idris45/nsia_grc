<script setup>
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Check, Info, X } from 'lucide-vue-next';

const page = usePage();
const success = computed(() => page.props.flash?.success);
const error = computed(() => page.props.flash?.error);
const visible = ref(true);
let timer = null;

watch(() => [success.value, error.value], () => {
    visible.value = true;
    clearTimeout(timer);
    timer = setTimeout(() => (visible.value = false), 6000);
}, { immediate: true });
</script>

<template>
    <div v-if="visible && (success || error)" class="mb-6">
        <div v-if="success" class="flex items-start gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <Check class="mt-0.5 h-5 w-5 shrink-0" />
            <p class="flex-1">{{ success }}</p>
            <button @click="visible = false" aria-label="Fermer"><X class="h-4 w-4" /></button>
        </div>
        <div v-if="error" class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <Info class="mt-0.5 h-5 w-5 shrink-0" />
            <p class="flex-1">{{ error }}</p>
            <button @click="visible = false" aria-label="Fermer"><X class="h-4 w-4" /></button>
        </div>
    </div>
</template>
<script setup>
import { computed } from 'vue';

const props = defineProps({
    label: String,
    value: [String, Number],
    hint: String,
    icon: Object,
    tone: { type: String, default: 'brand' },
});

const TONES = {
    brand: 'bg-brand-50 text-brand-600',
    amber: 'bg-amber-50 text-amber-600',
    green: 'bg-green-50 text-green-600',
    red: 'bg-red-50 text-red-600',
    slate: 'bg-slate-100 text-slate-600',
};
const toneClass = computed(() => TONES[props.tone] ?? TONES.brand);
</script>

<template>
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-sm font-medium text-slate-500">{{ label }}</p>
                <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ value }}</p>
                <p v-if="hint" class="mt-1 text-xs text-slate-500">{{ hint }}</p>
            </div>
            <span v-if="icon" :class="['flex h-11 w-11 shrink-0 items-center justify-center rounded-xl', toneClass]">
                <component :is="icon" class="h-5 w-5" />
            </span>
        </div>
    </div>
</template>
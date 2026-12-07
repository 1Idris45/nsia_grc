<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    variant: { type: String, default: 'primary' },
    size: { type: String, default: 'md' },
    href: String,
    type: { type: String, default: 'button' },
    disabled: Boolean,
});

const base = 'inline-flex items-center justify-center gap-2 rounded-lg font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50';
const variants = {
    primary: 'bg-brand-600 text-white shadow-sm hover:bg-brand-700',
    accent: 'bg-accent-500 text-brand-900 shadow-sm hover:bg-accent-600',
    secondary: 'bg-white text-slate-700 ring-1 ring-inset ring-slate-300 hover:bg-slate-50',
    danger: 'bg-red-600 text-white shadow-sm hover:bg-red-700',
    ghost: 'text-brand-600 hover:bg-brand-50',
};
const sizes = { md: 'px-4 py-2.5 text-sm', sm: 'px-3 py-1.5 text-xs' };

const classes = computed(() => [base, variants[props.variant] ?? variants.primary, sizes[props.size] ?? sizes.md]);
</script>

<template>
    <Link v-if="href" :href="href" :class="classes"><slot /></Link>
    <button v-else :type="type" :disabled="disabled" :class="classes"><slot /></button>
</template>
<script setup>
import { computed } from 'vue';

const props = defineProps({ statut: { type: String, default: '' } });

const STYLES = {
    'Nouvelle': 'bg-blue-50 text-blue-700 ring-blue-600/20',
    'En cours': 'bg-amber-50 text-amber-700 ring-amber-600/20',
    'En attente': 'bg-orange-50 text-orange-700 ring-orange-600/20',
    'Résolue': 'bg-green-50 text-green-700 ring-green-600/20',
    'Rejetée': 'bg-red-50 text-red-700 ring-red-600/20',
    'Clôturée': 'bg-slate-100 text-slate-700 ring-slate-500/20',
};
const classes = computed(() => STYLES[props.statut] ?? 'bg-slate-100 text-slate-700 ring-slate-500/20');
</script>

<template>
    <span :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset', classes]">
        <slot>{{ statut }}</slot>
    </span>
</template>
<script setup>
defineProps({
    title: String,
    padded: { type: Boolean, default: true },
});
</script>

<template>
    <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <header v-if="title || $slots.header" class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <h2 class="text-base font-semibold text-slate-900">{{ title }}</h2>
            <slot name="header" />
        </header>
        <div :class="padded ? 'p-5' : ''"><slot /></div>
    </section>
</template>
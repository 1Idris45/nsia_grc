<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    LayoutDashboard, FileText, FilePlus, Bell, Briefcase, Users, Building2, Tags,
    ClipboardList, Archive, ClipboardCheck, LogOut, Menu, X, ShieldCheck,
} from 'lucide-vue-next';

const page = usePage();
const user = computed(() => page.props.auth.user);
const role = computed(() => user.value?.role);
const libelleRole = computed(() => page.props.auth.libelle_role);
const compteurs = computed(() => page.props.compteurs || {});
const open = ref(false);

const MENUS = {
    client: [
        { label: 'Tableau de bord', href: '/dashboard', icon: LayoutDashboard, exact: true },
        { label: 'Mes réclamations', href: '/mes-reclamations', icon: FileText },
        { label: 'Nouvelle réclamation', href: '/reclamations/creer', icon: FilePlus },
        { label: 'Notifications', href: '/mes-notifications', icon: Bell },
    ],
    agent: [
        { label: 'Tableau de bord', href: '/dashboard', icon: LayoutDashboard, exact: true },
        { label: 'À traiter', href: '/agent/reclamations', icon: ClipboardList, exact: true, badge: 'a_traiter' },
        { label: 'Traitées', href: '/agent/reclamations/traitees', icon: Archive },
    ],
    admin: [
        { label: 'Tableau de bord', href: '/dashboard', icon: LayoutDashboard, exact: true },
        { label: 'Demandes de modification', href: '/admin/demandes', icon: ClipboardCheck, badge: 'demandes' },
        { label: 'Agents', href: '/admin/agents', icon: Briefcase },
        { label: 'Clients', href: '/admin/clients', icon: Users },
        { label: 'Services', href: '/admin/services', icon: Building2 },
        { label: 'Types de réclamation', href: '/admin/types', icon: Tags },
    ],
};

const items = computed(() => MENUS[role.value] ?? []);
const currentPath = computed(() => page.url.split('?')[0]);
const isActive = (item) => (item.exact ? currentPath.value === item.href : currentPath.value.startsWith(item.href));
const initiales = computed(() => `${user.value?.prenom_util?.[0] ?? ''}${user.value?.nom_util?.[0] ?? ''}`.toUpperCase());

const linkClass = (active) => [
    'group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition',
    active ? 'bg-white/10 text-white ring-1 ring-white/10' : 'text-brand-100 hover:bg-white/5 hover:text-white',
];
const iconClass = (active) => ['h-5 w-5 shrink-0', active ? 'text-accent-400' : 'text-brand-300 group-hover:text-white'];

watch(() => page.url, () => (open.value = false));

function logout() {
    router.post('/logout');
}
</script>

<template>
    <div class="min-h-screen">
        <!-- Fond sombre du menu sur mobile -->
        <div v-if="open" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" @click="open = false"></div>

        <!-- Barre latérale -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-brand-900 text-white transition-transform duration-200 lg:translate-x-0',
                open ? 'translate-x-0' : '-translate-x-full',
            ]"
        >
            <div class="flex h-16 items-center justify-between border-b border-white/10 px-5">
                <Link href="/dashboard" class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-accent-500 text-brand-900">
                        <ShieldCheck class="h-5 w-5" />
                    </span>
                    <span class="leading-tight">
                        <span class="block text-sm font-bold tracking-wide">NSIA GRC</span>
                        <span class="block text-[11px] text-brand-200">Gestion des réclamations</span>
                    </span>
                </Link>
                <button class="lg:hidden" @click="open = false" aria-label="Fermer le menu"><X class="h-5 w-5" /></button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Navigation principale">
                <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-brand-300">Navigation</p>
                <Link v-for="item in items" :key="item.href" :href="item.href" :class="linkClass(isActive(item))">
                    <component :is="item.icon" :class="iconClass(isActive(item))" />
                    <span class="flex-1">{{ item.label }}</span>
                    <span
                        v-if="item.badge && compteurs[item.badge]"
                        class="rounded-full bg-accent-500 px-2 py-0.5 text-xs font-bold text-brand-900"
                    >{{ compteurs[item.badge] }}</span>
                </Link>
            </nav>

            <div class="border-t border-white/10 p-3">
                <Link href="/profil" :class="linkClass(isActive({ href: '/profil' }))">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-semibold">{{ initiales }}</span>
                    <span class="min-w-0 leading-tight">
                        <span class="block truncate text-sm font-medium text-white">{{ user?.prenom_util }} {{ user?.nom_util }}</span>
                        <span class="block truncate text-xs font-normal text-brand-200">{{ libelleRole }}</span>
                    </span>
                </Link>
                <button
                    @click="logout"
                    class="mt-1 flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-brand-100 transition hover:bg-white/5 hover:text-white"
                >
                    <LogOut class="h-5 w-5 text-brand-300" />
                    Déconnexion
                </button>
            </div>
        </aside>

        <!-- Contenu -->
        <div class="lg:pl-64">
            <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-slate-200 bg-white px-4 lg:hidden">
                <button @click="open = true" aria-label="Ouvrir le menu"><Menu class="h-6 w-6 text-slate-700" /></button>
                <span class="text-sm font-bold text-brand-900">NSIA GRC</span>
            </header>

            <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <slot />
            </main>
        </div>
    </div>
</template>
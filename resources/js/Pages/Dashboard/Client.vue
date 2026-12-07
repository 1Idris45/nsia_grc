<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { FileText, Clock, FileCheck, Hourglass } from 'lucide-vue-next';
import AppLayout from '../../Layouts/AppLayout.vue';
import PageHeader from '../../Components/UI/PageHeader.vue';
import Button from '../../Components/UI/Button.vue';
import StatCard from '../../Components/UI/StatCard.vue';
import Card from '../../Components/UI/Card.vue';
import StatusBadge from '../../Components/UI/StatusBadge.vue';
import EmptyState from '../../Components/UI/EmptyState.vue';
import DoughnutChart from '../../Components/DoughnutChart.vue';
import { formatDate } from '../../utils/format.js';

const page = usePage();
const user = page.props.auth.user;

defineProps({
    kpis: Object,
    par_statut: Array,
    dernieres: Array,
    notifications: Array,
});
</script>

<template>
    <AppLayout>
        <PageHeader :title="`Bonjour, ${user.prenom_util}`" subtitle="Suivi de vos réclamations">
            <Button href="/reclamations/creer">Nouvelle réclamation</Button>
        </PageHeader>

        <EmptyState
            v-if="kpis.total === 0"
            title="Vous n'avez pas encore de réclamation"
            text="Déposez votre première réclamation : vous pourrez suivre son traitement ici."
        >
            <Button href="/reclamations/creer">Déposer une réclamation</Button>
        </EmptyState>

        <template v-else>
            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label="Mes réclamations" :value="kpis.total" :icon="FileText" tone="brand" />
                <StatCard label="En cours de traitement" :value="kpis.en_cours" :icon="Clock" tone="amber" />
                <StatCard label="Traitées" :value="kpis.traitees" :icon="FileCheck" tone="green" />
                <StatCard
                    label="Délai moyen de traitement"
                    :value="kpis.delai_moyen_jours != null ? `${kpis.delai_moyen_jours} j.` : '—'"
                    hint="Sur mes réclamations traitées"
                    :icon="Hourglass"
                    tone="slate"
                />
            </div>

            <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
                <Card title="Mes réclamations par statut" class="lg:col-span-1">
                    <DoughnutChart :labels="par_statut.map(s => s.lib_stat)" :valeurs="par_statut.map(s => s.total)" />
                </Card>

                <Card title="Dernières réclamations" :padded="false" class="lg:col-span-2">
                    <template #header>
                        <Link href="/mes-reclamations" class="text-sm font-medium text-brand-600 hover:text-brand-700">Tout voir</Link>
                    </template>
                    <ul class="divide-y divide-slate-100">
                        <li v-for="r in dernieres" :key="r.cod_reclam">
                            <Link :href="`/mes-reclamations/${r.cod_reclam}`" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 hover:bg-slate-50">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-900">{{ r.obj_reclam }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ r.date_traitement ? `Traitée le ${formatDate(r.date_traitement)}` : `Échéance le ${formatDate(r.date_echeance)}` }}
                                    </p>
                                </div>
                                <StatusBadge :statut="r.statut" />
                            </Link>
                        </li>
                    </ul>
                </Card>
            </div>

            <Card title="Dernières notifications" :padded="false">
                <template #header>
                    <Link href="/mes-notifications" class="text-sm font-medium text-brand-600 hover:text-brand-700">Tout voir</Link>
                </template>
                <p v-if="!notifications.length" class="px-5 py-6 text-sm text-slate-400">Aucune notification pour l'instant.</p>
                <ul v-else class="divide-y divide-slate-100">
                    <li v-for="n in notifications" :key="n.cod_notif">
                        <Link :href="`/mes-reclamations/${n.cod_reclam}`" class="block px-5 py-4 hover:bg-slate-50">
                            <p class="text-sm text-slate-800">{{ n.message }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ n.objet }} · {{ formatDate(n.date) }}</p>
                        </Link>
                    </li>
                </ul>
            </Card>
        </template>
    </AppLayout>
</template>
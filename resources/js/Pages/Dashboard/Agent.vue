<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { ClipboardList, Clock, FileCheck, Hourglass, Percent } from 'lucide-vue-next';
import AppLayout from '../../Layouts/AppLayout.vue';
import PageHeader from '../../Components/UI/PageHeader.vue';
import Button from '../../Components/UI/Button.vue';
import StatCard from '../../Components/UI/StatCard.vue';
import Card from '../../Components/UI/Card.vue';
import StatusBadge from '../../Components/UI/StatusBadge.vue';
import DoughnutChart from '../../Components/DoughnutChart.vue';
import BarChart from '../../Components/BarChart.vue';
import LineChart from '../../Components/LineChart.vue';
import { formatDate } from '../../utils/format.js';

const page = usePage();
const user = page.props.auth.user;

defineProps({
    perimetre: String,
    general: Boolean,
    kpis: Object,
    par_statut: Array,
    evolution: Object,
    urgentes: Array,
    par_service: Array,
    charge_agents: Array,
});
</script>

<template>
    <AppLayout>
        <PageHeader :title="`Bonjour, ${user.prenom_util}`" :subtitle="`Périmètre : ${perimetre}`">
            <Button href="/agent/reclamations">Réclamations à traiter</Button>
        </PageHeader>

        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <StatCard label="À traiter" :value="kpis.a_traiter" :hint="`dont ${kpis.nouvelles} nouvelle(s)`" :icon="ClipboardList" tone="brand" />
            <StatCard label="Hors délai" :value="kpis.hors_delai" hint="Échéance dépassée" :icon="Clock" tone="red" />
            <StatCard label="Traitées ce mois" :value="kpis.traitees_ce_mois" :icon="FileCheck" tone="green" />
            <StatCard
                label="Délai moyen"
                :value="kpis.delai_moyen_jours != null ? `${kpis.delai_moyen_jours} j.` : '—'"
                :icon="Hourglass"
                tone="slate"
            />
            <StatCard
                label="Respect du délai"
                :value="kpis.respect_delai != null ? `${kpis.respect_delai} %` : '—'"
                hint="Traitées dans les temps"
                :icon="Percent"
                tone="amber"
            />
        </div>

        <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
            <Card title="Dossiers les plus urgents" :padded="false" class="lg:col-span-2">
                <template #header>
                    <Link href="/agent/reclamations" class="text-sm font-medium text-brand-600 hover:text-brand-700">Tout voir</Link>
                </template>
                <p v-if="!urgentes.length" class="px-5 py-6 text-sm text-slate-400">Aucun dossier en attente de traitement.</p>
                <ul v-else class="divide-y divide-slate-100">
                    <li v-for="r in urgentes" :key="r.cod_reclam" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-slate-900">{{ r.obj_reclam }}</p>
                            <p class="text-xs text-slate-500">
                                {{ r.client }} · échéance le {{ formatDate(r.date_echeance) }}<template v-if="general && r.service"> · {{ r.service }}</template>
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span v-if="r.jours_retard > 0" class="rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-700 ring-1 ring-inset ring-red-600/20">
                                {{ r.jours_retard }} j. de retard
                            </span>
                            <StatusBadge :statut="r.statut" />
                        </div>
                    </li>
                </ul>
            </Card>

            <Card title="Répartition par statut">
                <DoughnutChart v-if="par_statut.length" :labels="par_statut.map(s => s.lib_stat)" :valeurs="par_statut.map(s => s.total)" />
                <p v-else class="text-sm text-slate-400">Aucune donnée pour l'instant.</p>
            </Card>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <Card title="Réclamations reçues (6 derniers mois)">
                <LineChart :labels="evolution.labels" :valeurs="evolution.valeurs" />
            </Card>

            <Card v-if="general" title="Réclamations par service">
                <BarChart v-if="par_service.length" :labels="par_service.map(s => s.lib_serv)" :valeurs="par_service.map(s => s.total)" />
                <p v-else class="text-sm text-slate-400">Aucune donnée pour l'instant.</p>
            </Card>

            <Card v-if="general" title="Dossiers en cours par agent" class="lg:col-span-2">
                <BarChart
                    v-if="charge_agents.length"
                    :labels="charge_agents.map(a => `${a.prenom_util} ${a.nom_util}`)"
                    :valeurs="charge_agents.map(a => a.total)"
                    couleur="#2a9d8f"
                />
                <p v-else class="text-sm text-slate-400">Aucun dossier affecté à un agent pour l'instant.</p>
            </Card>
        </div>
    </AppLayout>
</template>
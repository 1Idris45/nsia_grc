<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { ClipboardList, Clock, ClipboardCheck, Users, Briefcase, FileText, Hourglass, Percent } from 'lucide-vue-next';
import AppLayout from '../../Layouts/AppLayout.vue';
import PageHeader from '../../Components/UI/PageHeader.vue';
import StatCard from '../../Components/UI/StatCard.vue';
import Card from '../../Components/UI/Card.vue';
import StatusBadge from '../../Components/UI/StatusBadge.vue';
import DoughnutChart from '../../Components/DoughnutChart.vue';
import BarChart from '../../Components/BarChart.vue';
import LineChart from '../../Components/LineChart.vue';
import { formatDate } from '../../utils/format.js';

const page = usePage();
const user = page.props.auth.user;

const props = defineProps({
    periode: String,
    periodes: Object,
    etat: Object,
    kpis: Object,
    par_statut: Array,
    par_service: Array,
    par_type: Array,
    evolution: Object,
    charge_agents: Array,
    hors_delai_liste: Array,
    derniers_clients: Array,
});

function choisirPeriode(valeur) {
    router.get('/dashboard', { periode: valeur }, { preserveScroll: true, preserveState: true });
}

const optionClass = (actif) => [
    'rounded-md px-3 py-1.5 transition',
    actif ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-900',
];
</script>

<template>
    <AppLayout>
        <PageHeader :title="`Bonjour, ${user.prenom_util}`" subtitle="Vue d'ensemble de l'activité" />

        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">État actuel</h2>
        <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <StatCard label="À traiter" :value="etat.a_traiter" :icon="ClipboardList" tone="brand" />
            <StatCard label="Hors délai" :value="etat.hors_delai" :icon="Clock" tone="red" />
            <Link href="/admin/demandes" class="block">
                <StatCard label="Demandes en attente" :value="etat.demandes" hint="Modifications à autoriser" :icon="ClipboardCheck" tone="amber" />
            </Link>
            <Link href="/admin/clients" class="block">
                <StatCard label="Clients" :value="etat.clients" :icon="Users" tone="slate" />
            </Link>
            <Link href="/admin/agents" class="block">
                <StatCard label="Agents" :value="etat.agents" :icon="Briefcase" tone="green" />
            </Link>
        </div>

        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Analyse sur la période</h2>
            <div class="inline-flex rounded-lg bg-slate-100 p-1 text-sm font-medium">
                <button v-for="(libelle, valeur) in periodes" :key="valeur" :class="optionClass(periode === valeur)" @click="choisirPeriode(valeur)">
                    {{ libelle }}
                </button>
            </div>
        </div>

        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <StatCard label="Réclamations reçues" :value="kpis.total" :icon="FileText" tone="brand" />
            <StatCard
                label="Délai moyen de traitement"
                :value="kpis.delai_moyen_jours != null ? `${kpis.delai_moyen_jours} j.` : '—'"
                :icon="Hourglass"
                tone="slate"
            />
            <StatCard
                label="Respect du délai"
                :value="kpis.respect_delai != null ? `${kpis.respect_delai} %` : '—'"
                hint="Réclamations traitées dans les temps"
                :icon="Percent"
                tone="amber"
            />
        </div>

        <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <Card title="Répartition par statut">
                <DoughnutChart v-if="par_statut.length" :labels="par_statut.map(s => s.lib_stat)" :valeurs="par_statut.map(s => s.total)" />
                <p v-else class="text-sm text-slate-400">Aucune donnée sur cette période.</p>
            </Card>
            <Card title="Évolution mensuelle">
                <LineChart :labels="evolution.labels" :valeurs="evolution.valeurs" />
            </Card>
            <Card title="Par service">
                <BarChart v-if="par_service.length" :labels="par_service.map(s => s.lib_serv)" :valeurs="par_service.map(s => s.total)" />
                <p v-else class="text-sm text-slate-400">Aucune donnée sur cette période.</p>
            </Card>
            <Card title="Par type de réclamation">
                <BarChart v-if="par_type.length" :labels="par_type.map(t => t.lib_typ_rec)" :valeurs="par_type.map(t => t.total)" couleur="#f2a900" />
                <p v-else class="text-sm text-slate-400">Aucune donnée sur cette période.</p>
            </Card>
            <Card title="Dossiers en cours par agent" class="lg:col-span-2">
                <BarChart
                    v-if="charge_agents.length"
                    :labels="charge_agents.map(a => `${a.prenom_util} ${a.nom_util}`)"
                    :valeurs="charge_agents.map(a => a.total)"
                    couleur="#2a9d8f"
                />
                <p v-else class="text-sm text-slate-400">Aucun dossier affecté à un agent pour l'instant.</p>
            </Card>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <Card title="Réclamations hors délai" :padded="false">
                <p v-if="!hors_delai_liste.length" class="px-5 py-6 text-sm text-slate-400">Aucune réclamation hors délai.</p>
                <ul v-else class="divide-y divide-slate-100">
                    <li v-for="r in hors_delai_liste" :key="r.cod_reclam" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-slate-900">{{ r.obj_reclam }}</p>
                            <p class="text-xs text-slate-500">{{ r.client }}<template v-if="r.service"> · {{ r.service }}</template></p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-700 ring-1 ring-inset ring-red-600/20">{{ r.jours_retard }} j. de retard</span>
                            <StatusBadge :statut="r.statut" />
                        </div>
                    </li>
                </ul>
            </Card>

            <Card title="Dernières inscriptions de clients" :padded="false">
                <template #header>
                    <Link href="/admin/clients" class="text-sm font-medium text-brand-600 hover:text-brand-700">Tout voir</Link>
                </template>
                <p v-if="!derniers_clients.length" class="px-5 py-6 text-sm text-slate-400">Aucun client inscrit.</p>
                <ul v-else class="divide-y divide-slate-100">
                    <li v-for="c in derniers_clients" :key="c.id">
                        <Link :href="`/admin/clients/${c.id}`" class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-slate-50">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-900">{{ c.nom }}</p>
                                <p class="truncate text-xs text-slate-500">{{ c.email }}</p>
                            </div>
                            <span class="text-xs text-slate-500">{{ formatDate(c.date) }}</span>
                        </Link>
                    </li>
                </ul>
            </Card>
        </div>
    </AppLayout>
</template>
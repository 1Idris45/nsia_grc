<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Search, Lock } from 'lucide-vue-next';
import AppLayout from '../../Layouts/AppLayout.vue';
import PageHeader from '../../Components/UI/PageHeader.vue';
import Button from '../../Components/UI/Button.vue';
import StatusBadge from '../../Components/UI/StatusBadge.vue';
import EmptyState from '../../Components/UI/EmptyState.vue';
import FlashMessage from '../../Components/UI/FlashMessage.vue';
import FormField from '../../Components/UI/FormField.vue';
import { formatDate, estHorsDelai } from '../../utils/format.js';

const props = defineProps({
    reclamations: Array,
    statuts: Array,
    services: Array,
    filtres: Object,
    mode: String,
    totaux: Object,
});

const FINAUX = ['Résolue', 'Rejetée', 'Clôturée'];
const traitees = computed(() => props.mode === 'traitees');
const baseUrl = computed(() => (traitees.value ? '/agent/reclamations/traitees' : '/agent/reclamations'));
const statutsFiltre = computed(() => props.statuts.filter((s) => FINAUX.includes(s.lib_stat) === traitees.value));

const recherche = ref(props.filtres.recherche || '');
const statutSelectionne = ref(props.filtres.statut || '');
const serviceSelectionne = ref(props.filtres.service || '');

function appliquerFiltres() {
    router.get(baseUrl.value, {
        recherche: recherche.value || undefined,
        statut: statutSelectionne.value || undefined,
        service: serviceSelectionne.value || undefined,
    }, { preserveState: true, replace: true });
}

function changerStatut(reclamation, nouveauStatutId) {
    useForm({ id_stat: nouveauStatutId }).patch(`/agent/reclamations/${reclamation.cod_reclam}/statut`, {
        preserveScroll: true,
    });
}

// Demande d'autorisation (réclamations traitées)
const cible = ref(null);
const form = useForm({ id_stat_souhaite: '', motif: '' });
const statutsDemande = computed(() => props.statuts.filter((s) => s.id !== cible.value?.id_stat));
const derniereDemande = (r) => r.demandes_modification?.[0];

function ouvrirDemande(reclamation) {
    form.reset();
    form.clearErrors();
    cible.value = reclamation;
}
function fermerDemande() {
    cible.value = null;
}
function envoyerDemande() {
    form.post(`/agent/reclamations/${cible.value.cod_reclam}/demande-modification`, {
        preserveScroll: true,
        onSuccess: fermerDemande,
    });
}

const tabClass = (actif) => [
    'inline-flex items-center gap-2 rounded-md px-4 py-2 transition',
    actif ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-900',
];
const champ = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500';
</script>

<template>
    <AppLayout>
        <PageHeader
            :title="traitees ? 'Réclamations traitées' : 'Réclamations à traiter'"
            :subtitle="traitees
                ? 'Résolues, rejetées ou clôturées : leur modification nécessite l\'accord de l\'administrateur.'
                : 'Classées par échéance : les plus urgentes en premier.'"
        />

        <FlashMessage />

        <div class="mb-5 inline-flex rounded-lg bg-slate-100 p-1 text-sm font-medium">
            <Link href="/agent/reclamations" :class="tabClass(!traitees)">
                À traiter
                <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs">{{ totaux.a_traiter }}</span>
            </Link>
            <Link href="/agent/reclamations/traitees" :class="tabClass(traitees)">
                Traitées
                <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs">{{ totaux.traitees }}</span>
            </Link>
        </div>

        <div class="mb-6 flex flex-wrap gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="relative min-w-[220px] flex-1">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input v-model="recherche" @input="appliquerFiltres" type="text" placeholder="Rechercher par objet..." :class="[champ, 'pl-9']" />
            </div>
            <select v-model="statutSelectionne" @change="appliquerFiltres" :class="[champ, 'w-auto']">
                <option value="">Tous les statuts</option>
                <option v-for="s in statutsFiltre" :key="s.id" :value="s.id">{{ s.lib_stat }}</option>
            </select>
            <select v-if="services.length" v-model="serviceSelectionne" @change="appliquerFiltres" :class="[champ, 'w-auto']">
                <option value="">Tous les services</option>
                <option v-for="s in services" :key="s.id" :value="s.id">{{ s.lib_serv }}</option>
            </select>
        </div>

        <EmptyState
            v-if="!reclamations.length"
            :title="traitees ? 'Aucune réclamation traitée' : 'Aucune réclamation à traiter'"
            text="Aucune réclamation ne correspond à votre sélection."
        />

        <div v-else class="space-y-4">
            <article v-for="r in reclamations" :key="r.cod_reclam" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="font-semibold text-slate-900">{{ r.obj_reclam }}</h3>
                        <p class="mt-0.5 text-sm text-slate-600">
                            {{ r.client?.utilisateur?.prenom_util }} {{ r.client?.utilisateur?.nom_util }}
                            · {{ r.type_reclamation?.lib_typ_rec }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Soumise le {{ formatDate(r.dat_reclam) }} · Échéance le {{ formatDate(r.date_echeance) }}
                            · Service : {{ r.service?.lib_serv ?? 'Non affecté' }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span v-if="estHorsDelai(r)" class="rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-700 ring-1 ring-inset ring-red-600/20">Hors délai</span>
                        <StatusBadge :statut="r.statut?.lib_stat" />
                    </div>
                </div>

                <p class="mt-3 line-clamp-2 text-sm text-slate-700">{{ r.des_reclam }}</p>

                <!-- À traiter : changement de statut -->
                <div v-if="!traitees" class="mt-4 flex items-center gap-2 border-t border-slate-100 pt-3">
                    <label class="text-sm text-slate-500">Statut :</label>
                    <select :value="r.id_stat" @change="changerStatut(r, $event.target.value)" :class="[champ, 'w-auto']">
                        <option v-for="s in statuts" :key="s.id" :value="s.id">{{ s.lib_stat }}</option>
                    </select>
                </div>

                <!-- Traitée : verrouillée, demande d'autorisation -->
                <div v-else class="mt-4 border-t border-slate-100 pt-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="flex items-center gap-2 text-sm text-slate-500">
                            <Lock class="h-4 w-4" />
                            Traitée le {{ formatDate(r.date_traitement) }} · modification soumise à l'accord de l'administrateur
                        </p>
                        <span
                            v-if="derniereDemande(r)?.statut_dem === 'en_attente'"
                            class="rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20"
                        >Demande en attente d'autorisation</span>
                        <Button v-else size="sm" variant="secondary" @click="ouvrirDemande(r)">Demander une modification</Button>
                    </div>
                    <p v-if="derniereDemande(r)?.statut_dem === 'refusee'" class="mt-2 text-sm text-red-700">
                        Dernière demande refusée : {{ derniereDemande(r).commentaire_admin }}
                    </p>
                </div>
            </article>
        </div>

        <!-- Fenêtre de demande d'autorisation -->
        <div v-if="cible" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-900/50" @click="fermerDemande"></div>
            <form @submit.prevent="envoyerDemande" class="relative w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-semibold text-slate-900">Demande de modification du statut</h3>
                <p class="mt-1 text-sm text-slate-500">
                    « {{ cible.obj_reclam }} » est actuellement <strong>{{ cible.statut?.lib_stat }}</strong>.
                    La modification sera appliquée si l'administrateur l'autorise.
                </p>
                <div class="mt-4 space-y-4">
                    <FormField label="Statut souhaité" :error="form.errors.id_stat_souhaite">
                        <select v-model="form.id_stat_souhaite" :class="champ" required>
                            <option value="" disabled>Choisir un statut</option>
                            <option v-for="s in statutsDemande" :key="s.id" :value="s.id">{{ s.lib_stat }}</option>
                        </select>
                    </FormField>
                    <FormField label="Motif de la demande" :error="form.errors.motif" hint="Expliquez pourquoi le statut doit être modifié (10 caractères minimum).">
                        <textarea v-model="form.motif" rows="4" :class="champ" required></textarea>
                    </FormField>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <Button variant="secondary" @click="fermerDemande">Annuler</Button>
                    <Button type="submit" :disabled="form.processing">Envoyer la demande</Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '../../../Layouts/AppLayout.vue';
import PageHeader from '../../../Components/UI/PageHeader.vue';
import Button from '../../../Components/UI/Button.vue';
import StatusBadge from '../../../Components/UI/StatusBadge.vue';
import EmptyState from '../../../Components/UI/EmptyState.vue';
import FlashMessage from '../../../Components/UI/FlashMessage.vue';
import FormField from '../../../Components/UI/FormField.vue';
import ConfirmModal from '../../../Components/UI/ConfirmModal.vue';
import { formatDate, formatDateTime } from '../../../utils/format.js';

defineProps({
    enAttente: Array,
    historique: Array,
});

const aApprouver = ref(null);
const aRefuser = ref(null);
const formRefus = useForm({ decision: 'refuser', commentaire_admin: '' });

function approuver() {
    useForm({ decision: 'approuver' }).post(`/admin/demandes/${aApprouver.value.id_dem}/decision`, {
        preserveScroll: true,
        onFinish: () => (aApprouver.value = null),
    });
}

function ouvrirRefus(demande) {
    formRefus.reset('commentaire_admin');
    formRefus.clearErrors();
    aRefuser.value = demande;
}

function refuser() {
    formRefus.post(`/admin/demandes/${aRefuser.value.id_dem}/decision`, {
        preserveScroll: true,
        onSuccess: () => (aRefuser.value = null),
    });
}

const nom = (u) => (u ? `${u.prenom_util} ${u.nom_util}` : '—');
const champ = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500';
</script>

<template>
    <AppLayout>
        <PageHeader
            title="Demandes de modification"
            subtitle="Autorisations demandées par les agents pour modifier une réclamation déjà traitée."
        />

        <FlashMessage />

        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">En attente ({{ enAttente.length }})</h2>

        <EmptyState v-if="!enAttente.length" title="Aucune demande en attente" text="Les nouvelles demandes des agents apparaîtront ici." />

        <div v-else class="mb-10 space-y-4">
            <article v-for="d in enAttente" :key="d.id_dem" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="font-semibold text-slate-900">{{ d.reclamation?.obj_reclam }}</h3>
                        <p class="mt-0.5 text-sm text-slate-600">
                            Client : {{ nom(d.reclamation?.client?.utilisateur) }} · Agent demandeur : {{ nom(d.agent?.utilisateur) }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500">Demande du {{ formatDate(d.created_at) }}</p>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-slate-500">
                        <StatusBadge :statut="d.reclamation?.statut?.lib_stat" />
                        <span>→</span>
                        <StatusBadge :statut="d.statut_souhaite?.lib_stat" />
                    </div>
                </div>
                <p class="mt-3 rounded-lg bg-slate-50 p-3 text-sm text-slate-700"><span class="font-medium">Motif :</span> {{ d.motif }}</p>
                <div class="mt-4 flex justify-end gap-2">
                    <Button variant="secondary" @click="ouvrirRefus(d)">Refuser</Button>
                    <Button @click="aApprouver = d">Approuver</Button>
                </div>
            </article>
        </div>

        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Dernières décisions</h2>

        <p v-if="!historique.length" class="text-sm text-slate-400">Aucune décision pour l'instant.</p>
        <div v-else class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <ul class="divide-y divide-slate-100">
                <li v-for="d in historique" :key="d.id_dem" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-900">{{ d.reclamation?.obj_reclam }}</p>
                        <p class="text-xs text-slate-500">
                            {{ nom(d.agent?.utilisateur) }} · décision de {{ nom(d.admin) }} le {{ formatDateTime(d.date_decision) }}
                        </p>
                        <p v-if="d.commentaire_admin" class="mt-1 text-xs text-slate-600">Commentaire : {{ d.commentaire_admin }}</p>
                    </div>
                    <span
                        :class="[
                            'rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset',
                            d.statut_dem === 'approuvee' ? 'bg-green-50 text-green-700 ring-green-600/20' : 'bg-red-50 text-red-700 ring-red-600/20',
                        ]"
                    >{{ d.statut_dem === 'approuvee' ? 'Approuvée' : 'Refusée' }}</span>
                </li>
            </ul>
        </div>

        <ConfirmModal
            :open="!!aApprouver"
            title="Approuver la demande"
            :message="`Le statut de « ${aApprouver?.reclamation?.obj_reclam} » sera modifié et le client sera notifié.`"
            confirm-label="Approuver"
            :danger="false"
            @confirm="approuver"
            @cancel="aApprouver = null"
        />

        <div v-if="aRefuser" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-900/50" @click="aRefuser = null"></div>
            <form @submit.prevent="refuser" class="relative w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-semibold text-slate-900">Refuser la demande</h3>
                <p class="mt-1 text-sm text-slate-500">L'agent verra votre commentaire.</p>
                <div class="mt-4">
                    <FormField label="Motif du refus" :error="formRefus.errors.commentaire_admin">
                        <textarea v-model="formRefus.commentaire_admin" rows="4" :class="champ" required></textarea>
                    </FormField>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <Button variant="secondary" @click="aRefuser = null">Annuler</Button>
                    <Button type="submit" variant="danger" :disabled="formRefus.processing">Refuser</Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
export function formatDate(value) {
    if (!value) return '—';
    return new Date(value).toLocaleDateString('fr-FR', {
        day: '2-digit', month: '2-digit', year: 'numeric',
    });
}

export function formatDateTime(value) {
    if (!value) return '—';
    return new Date(value).toLocaleString('fr-FR', {
        day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit',
    });
}

export function estHorsDelai(reclamation) {
    if (reclamation.date_traitement) return false;
    return new Date(reclamation.date_echeance) < new Date();
}
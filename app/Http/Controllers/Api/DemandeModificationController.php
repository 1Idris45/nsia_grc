<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DemandeModification;
use App\Models\Historique;
use App\Models\Reclamation;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DemandeModificationController extends Controller
{
    /**
     * Agent : demande l'autorisation de modifier une réclamation déjà traitée.
     */
    public function store(Request $request, Reclamation $reclamation): RedirectResponse
    {
        $agent = $request->user()->agent;

        if ($agent->type_agent === 'specifique' && $reclamation->id_serv !== $agent->id_serv) {
            abort(403, 'Cette réclamation ne concerne pas votre service.');
        }

        $reclamation->loadMissing('statut');

        if (!$reclamation->estTraitee()) {
            return back()->with('error', "Cette réclamation n'est pas encore traitée : son statut peut être modifié directement.");
        }

        if ($reclamation->demandesModification()->where('statut_dem', 'en_attente')->exists()) {
            return back()->with('error', "Une demande est déjà en attente d'autorisation pour cette réclamation.");
        }

        $validated = $request->validate([
            'id_stat_souhaite' => 'required|exists:statuts_reclamation,id',
            'motif' => 'required|string|min:10|max:1000',
        ]);

        if ((int) $validated['id_stat_souhaite'] === (int) $reclamation->id_stat) {
            return back()->withErrors(['id_stat_souhaite' => 'Le statut souhaité doit être différent du statut actuel.']);
        }

        $demande = DemandeModification::create([
            'cod_reclam' => $reclamation->cod_reclam,
            'id_agt' => $agent->id,
            'id_stat_souhaite' => $validated['id_stat_souhaite'],
            'motif' => $validated['motif'],
        ]);
        $demande->load('statutSouhaite');

        Historique::create([
            'cod_reclam' => $reclamation->cod_reclam,
            'id_util' => $request->user()->id,
            'act_ehistor' => 'Demande de modification de statut',
            'dat_act_histor' => "Demande d'autorisation pour passer de \"{$reclamation->statut->lib_stat}\" à \"{$demande->statutSouhaite->lib_stat}\". Motif : {$validated['motif']}",
            'heure_act_histor' => now(),
        ]);

        return back()->with('success', "Votre demande a été transmise à l'administrateur.");
    }

    /**
     * Administrateur : liste des demandes en attente et historique des décisions.
     */
    public function index(): Response
    {
        $relations = ['reclamation.client.utilisateur', 'reclamation.statut', 'agent.utilisateur', 'statutSouhaite', 'admin'];

        return Inertia::render('Admin/Demandes/Index', [
            'enAttente' => DemandeModification::with($relations)
                ->where('statut_dem', 'en_attente')
                ->oldest('id_dem')
                ->get(),
            'historique' => DemandeModification::with($relations)
                ->where('statut_dem', '!=', 'en_attente')
                ->latest('date_decision')
                ->limit(20)
                ->get(),
        ]);
    }

    /**
     * Administrateur : approuve ou refuse une demande.
     */
    public function decider(Request $request, DemandeModification $demande, NotificationService $notifications): RedirectResponse
    {
        if ($demande->statut_dem !== 'en_attente') {
            return back()->with('error', 'Cette demande a déjà été traitée.');
        }

        $validated = $request->validate([
            'decision' => 'required|in:approuver,refuser',
            'commentaire_admin' => 'required_if:decision,refuser|nullable|string|max:1000',
        ]);

        $approuve = $validated['decision'] === 'approuver';
        $reclamation = Reclamation::with('statut')->findOrFail($demande->cod_reclam);
        $demande->load('statutSouhaite');

        DB::transaction(function () use ($request, $demande, $reclamation, $validated, $approuve) {
            if ($approuve) {
                $ancien = $reclamation->statut->lib_stat;
                $nouveau = $demande->statutSouhaite->lib_stat;
                $final = in_array($nouveau, Reclamation::STATUTS_FINAUX, true);

                $reclamation->update([
                    'id_stat' => $demande->id_stat_souhaite,
                    'date_traitement' => $final ? ($reclamation->date_traitement ?? now()) : null,
                ]);

                Historique::create([
                    'cod_reclam' => $reclamation->cod_reclam,
                    'id_util' => $request->user()->id,
                    'act_ehistor' => 'Modification de statut autorisée',
                    'dat_act_histor' => "Statut passé de \"{$ancien}\" à \"{$nouveau}\" après autorisation de l'administrateur.",
                    'heure_act_histor' => now(),
                ]);
            } else {
                Historique::create([
                    'cod_reclam' => $reclamation->cod_reclam,
                    'id_util' => $request->user()->id,
                    'act_ehistor' => 'Demande de modification refusée',
                    'dat_act_histor' => 'Motif du refus : ' . $validated['commentaire_admin'],
                    'heure_act_histor' => now(),
                ]);
            }

            $demande->update([
                'statut_dem' => $approuve ? 'approuvee' : 'refusee',
                'id_admin' => $request->user()->id,
                'commentaire_admin' => $validated['commentaire_admin'] ?? null,
                'date_decision' => now(),
            ]);
        });

        if ($approuve) {
            $notifications->notifierChangementStatut($reclamation->fresh());
        }

        return back()->with('success', $approuve
            ? 'Demande approuvée : le statut a été modifié.'
            : 'Demande refusée.');
    }
}
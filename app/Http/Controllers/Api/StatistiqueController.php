<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\DemandeModification;
use App\Models\NotificationReclamation;
use App\Models\Reclamation;
use App\Models\Agent;
use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StatistiqueController extends Controller
{
    public function dashboard(Request $request): Response
    {
        /** @var Utilisateur $user */
        $user = $request->user();

        return match ($user->role) {
            'client' => $this->dashboardClient($user),
            'agent' => $this->dashboardAgent($user),
            'admin' => $this->dashboardAdmin($request),
            default => abort(403),
        };
    }

    // ------------------------------------------------------------------ CLIENT

    private function dashboardClient(Utilisateur $user): Response
    {
        $clientId = $user->client->id;
        $mes = fn (): Builder => Reclamation::query()->where('reclamations.id_clit', $clientId);

        return Inertia::render('Dashboard/Client', [
            'kpis' => [
                'total' => $mes()->count(),
                'en_cours' => $mes()->aTraiter()->count(),
                'traitees' => $mes()->traitees()->count(),
                'delai_moyen_jours' => $this->delaiMoyen($mes()),
            ],
            'par_statut' => $this->parStatut($mes()),
            'dernieres' => $mes()->with('statut')
                ->latest('dat_reclam')->latest('cod_reclam')->limit(5)->get()
                ->map(fn (Reclamation $r) => [
                    'cod_reclam' => $r->cod_reclam,
                    'obj_reclam' => $r->obj_reclam,
                    'statut' => $r->statut?->lib_stat,
                    'date_echeance' => $r->date_echeance?->toDateString(),
                    'date_traitement' => $r->date_traitement?->toDateString(),
                ])->values(),
            'notifications' => NotificationReclamation::whereHas('reclamation', fn (Builder $q) => $q->where('id_clit', $clientId))
                ->with('reclamation:cod_reclam,obj_reclam')
                ->latest('dat_notif')->latest('cod_notif')->limit(3)->get()
                ->map(fn (NotificationReclamation $n) => [
                    'cod_notif' => $n->cod_notif,
                    'message' => $n->mess_notif,
                    'date' => $n->dat_notif?->toDateString(),
                    'cod_reclam' => $n->reclamation?->cod_reclam,
                    'objet' => $n->reclamation?->obj_reclam,
                ])->values(),
        ]);
    }

    // ------------------------------------------------------------------- AGENT

    private function dashboardAgent(Utilisateur $user): Response
    {
        $agent = $user->agent;
        $general = $agent->type_agent === 'general';
        $aujourdhui = now()->toDateString();

        $perimetre = function () use ($agent): Builder {
            $query = Reclamation::query();
            if ($agent->type_agent === 'specifique') {
                $query->where('reclamations.id_serv', $agent->id_serv);
            }
            return $query;
        };

        $payload = [
            'perimetre' => $general ? 'Tous les services' : ($agent->service?->lib_serv ?? 'Votre service'),
            'general' => $general,
            'kpis' => [
                'a_traiter' => $perimetre()->aTraiter()->count(),
                'nouvelles' => $perimetre()->whereHas('statut', fn (Builder $q) => $q->where('lib_stat', 'Nouvelle'))->count(),
                'hors_delai' => $perimetre()->aTraiter()->where('reclamations.date_echeance', '<', $aujourdhui)->count(),
                'traitees_ce_mois' => $perimetre()->whereNotNull('reclamations.date_traitement')
                    ->whereBetween('reclamations.date_traitement', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                    ->count(),
                'delai_moyen_jours' => $this->delaiMoyen($perimetre()),
                'respect_delai' => $this->respectDelai($perimetre()),
            ],
            'par_statut' => $this->parStatut($perimetre()),
            'evolution' => $this->evolution($perimetre(), 6),
            'urgentes' => $this->listeUrgente($perimetre(), 5),
            'par_service' => [],
            'charge_agents' => [],
        ];

        if ($general) {
            $payload['par_service'] = $this->parService($perimetre());
            $payload['charge_agents'] = $this->chargeAgents($perimetre());
        }

        return Inertia::render('Dashboard/Agent', $payload);
    }

    // ------------------------------------------------------------------- ADMIN

    private function dashboardAdmin(Request $request): Response
    {
        $periodes = ['30j' => '30 jours', '6m' => '6 mois', '12m' => '12 mois', 'tout' => 'Tout'];
        $periode = $request->input('periode');
        if (!is_string($periode) || !isset($periodes[$periode])) {
            $periode = '6m';
        }

        $depuis = match ($periode) {
            '30j' => now()->subDays(30)->toDateString(),
            '6m' => now()->startOfMonth()->subMonths(5)->toDateString(),
            '12m' => now()->startOfMonth()->subMonths(11)->toDateString(),
            default => null,
        };

        $analyse = fn (): Builder => Reclamation::query()
            ->when($depuis, fn (Builder $q) => $q->where('reclamations.dat_reclam', '>=', $depuis));
        $global = fn (): Builder => Reclamation::query();
        $aujourdhui = now()->toDateString();

        return Inertia::render('Dashboard/Admin', [
            'periode' => $periode,
            'periodes' => $periodes,
            'etat' => [
                'a_traiter' => $global()->aTraiter()->count(),
                'hors_delai' => $global()->aTraiter()->where('reclamations.date_echeance', '<', $aujourdhui)->count(),
                'demandes' => DemandeModification::where('statut_dem', 'en_attente')->count(),
                'clients' => Client::count(),
                'agents' => Agent::count(),
            ],
            'kpis' => [
                'total' => $analyse()->count(),
                'delai_moyen_jours' => $this->delaiMoyen($analyse()),
                'respect_delai' => $this->respectDelai($analyse()),
            ],
            'par_statut' => $this->parStatut($analyse()),
            'par_service' => $this->parService($analyse()),
            'par_type' => $this->parType($analyse()),
            'evolution' => $this->evolution($global(), in_array($periode, ['12m', 'tout'], true) ? 12 : 6),
            'charge_agents' => $this->chargeAgents($global()),
            'hors_delai_liste' => $this->listeUrgente($global(), 5, true),
            'derniers_clients' => Client::with('utilisateur')->latest()->limit(5)->get()
                ->map(fn (Client $c) => [
                    'id' => $c->id,
                    'nom' => trim(($c->utilisateur?->prenom_util ?? '') . ' ' . ($c->utilisateur?->nom_util ?? '')),
                    'email' => $c->utilisateur?->email_util,
                    'date' => $c->created_at?->toDateString(),
                ])->values(),
        ]);
    }

    // ------------------------------------------------------------ OUTILS COMMUNS

    private function parStatut(Builder $query): Collection
    {
        return $query->join('statuts_reclamation', 'reclamations.id_stat', '=', 'statuts_reclamation.id')
            ->select('statuts_reclamation.id', 'statuts_reclamation.lib_stat', DB::raw('count(*) as total'))
            ->groupBy('statuts_reclamation.id', 'statuts_reclamation.lib_stat')
            ->orderBy('statuts_reclamation.id')
            ->get();
    }

    private function parService(Builder $query): Collection
    {
        return $query->join('services', 'reclamations.id_serv', '=', 'services.id')
            ->select('services.lib_serv', DB::raw('count(*) as total'))
            ->groupBy('services.lib_serv')
            ->orderByDesc('total')
            ->get();
    }

    private function parType(Builder $query): Collection
    {
        return $query->join('types_reclamation', 'reclamations.id_typ_rec', '=', 'types_reclamation.id')
            ->select('types_reclamation.lib_typ_rec', DB::raw('count(*) as total'))
            ->groupBy('types_reclamation.lib_typ_rec')
            ->orderByDesc('total')
            ->get();
    }

    /** Réclamations en cours de traitement par agent (les 8 plus chargés). */
    private function chargeAgents(Builder $query): Collection
    {
        return $query->aTraiter()
            ->whereNotNull('reclamations.id_agt')
            ->join('agents', 'reclamations.id_agt', '=', 'agents.id')
            ->join('utilisateurs', 'agents.id_util', '=', 'utilisateurs.id')
            ->select('utilisateurs.nom_util', 'utilisateurs.prenom_util', DB::raw('count(*) as total'))
            ->groupBy('utilisateurs.id', 'utilisateurs.nom_util', 'utilisateurs.prenom_util')
            ->orderByDesc('total')
            ->limit(8)
            ->get();
    }

    /** Délai moyen (en jours) sur les réclamations déjà traitées. */
    private function delaiMoyen(Builder $query): ?float
    {
        $moyenne = $query->whereNotNull('reclamations.date_traitement')
            ->select(DB::raw('AVG(reclamations.date_traitement - reclamations.dat_reclam) as moyenne'))
            ->value('moyenne');

        return $moyenne !== null ? round((float) $moyenne, 1) : null;
    }

    /** Part (en %) des réclamations traitées dans le délai de référence. */
    private function respectDelai(Builder $query): ?int
    {
        $traitees = (clone $query)->whereNotNull('reclamations.date_traitement')->count();
        if ($traitees === 0) {
            return null;
        }

        $dansLeDelai = (clone $query)->whereNotNull('reclamations.date_traitement')
            ->whereColumn('reclamations.date_traitement', '<=', 'reclamations.date_echeance')
            ->count();

        return (int) round($dansLeDelai / $traitees * 100);
    }

    /** Nombre de réclamations soumises par mois sur les N derniers mois. */
    private function evolution(Builder $query, int $mois): array
    {
        $debut = now()->startOfMonth()->subMonths($mois - 1);

        $resultats = $query->where('reclamations.dat_reclam', '>=', $debut->toDateString())
            ->select(DB::raw("to_char(reclamations.dat_reclam, 'YYYY-MM') as mois"), DB::raw('count(*) as total'))
            ->groupBy('mois')
            ->orderBy('mois')
            ->get()
            ->keyBy('mois');

        $labels = [];
        $valeurs = [];
        for ($i = $mois - 1; $i >= 0; $i--) {
            $date = now()->startOfMonth()->subMonths($i);
            $labels[] = $date->translatedFormat('M Y');
            $valeurs[] = (int) ($resultats->get($date->format('Y-m'))->total ?? 0);
        }

        return ['labels' => $labels, 'valeurs' => $valeurs];
    }

    /**
     * Réclamations non traitées, les plus proches (ou dépassées) de leur échéance.
     * Avec $horsDelaiSeulement, seules les réclamations déjà en retard sont listées.
     */
    private function listeUrgente(Builder $query, int $limite, bool $horsDelaiSeulement = false): Collection
    {
        $aujourdhui = now()->startOfDay();

        return $query->aTraiter()
            ->when($horsDelaiSeulement, fn (Builder $q) => $q->where('reclamations.date_echeance', '<', $aujourdhui->toDateString()))
            ->with(['statut', 'client.utilisateur', 'service'])
            ->orderBy('reclamations.date_echeance')
            ->limit($limite)
            ->get()
            ->map(fn (Reclamation $r) => [
                'cod_reclam' => $r->cod_reclam,
                'obj_reclam' => $r->obj_reclam,
                'client' => trim(($r->client?->utilisateur?->prenom_util ?? '') . ' ' . ($r->client?->utilisateur?->nom_util ?? '')),
                'service' => $r->service?->lib_serv,
                'statut' => $r->statut?->lib_stat,
                'date_echeance' => $r->date_echeance?->toDateString(),
                'jours_retard' => $r->date_echeance && $r->date_echeance->lt($aujourdhui)
                    ? (int) abs($r->date_echeance->diffInDays($aujourdhui))
                    : 0,
            ])->values();
    }
}
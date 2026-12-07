<?php

namespace App\Http\Middleware;

use App\Models\DemandeModification;
use App\Models\Reclamation;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        /** @var Utilisateur|null $user */
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user?->load(['client', 'agent.service']),
                'libelle_role' => $this->libelleRole($user),
            ],
            'compteurs' => fn () => $this->compteurs($user),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }

    private function libelleRole(?Utilisateur $user): ?string
    {
        if (!$user) {
            return null;
        }

        return match ($user->role) {
            'client' => 'Client',
            'admin' => 'Administrateur',
            'agent' => $user->agent?->type_agent === 'general'
                ? 'Agent Général'
                : 'Agent Spécifique' . ($user->agent?->service ? ' — ' . $user->agent->service->lib_serv : ''),
            default => ucfirst((string) $user->role),
        };
    }

    /**
     * Compteurs affichés dans la barre latérale (calculés à la demande).
     *
     * @return array<string, int>
     */
    private function compteurs(?Utilisateur $user): array
    {
        if (!$user) {
            return [];
        }

        if ($user->role === 'admin') {
            return ['demandes' => DemandeModification::where('statut_dem', 'en_attente')->count()];
        }

        if ($user->role === 'agent' && $user->agent) {
            $query = Reclamation::aTraiter();

            if ($user->agent->type_agent === 'specifique') {
                $query->where('id_serv', $user->agent->id_serv);
            }

            return ['a_traiter' => $query->count()];
        }

        return [];
    }
}
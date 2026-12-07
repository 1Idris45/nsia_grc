<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DemandeModification extends Model
{
    use HasFactory;

    protected $table = 'demandes_modification';
    protected $primaryKey = 'id_dem';

    protected $fillable = [
        'cod_reclam', 'id_agt', 'id_stat_souhaite', 'motif',
        'statut_dem', 'id_admin', 'commentaire_admin', 'date_decision',
    ];

    protected function casts(): array
    {
        return ['date_decision' => 'datetime'];
    }

    public function reclamation()
    {
        return $this->belongsTo(Reclamation::class, 'cod_reclam', 'cod_reclam');
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class, 'id_agt');
    }

    public function statutSouhaite()
    {
        return $this->belongsTo(StatutReclamation::class, 'id_stat_souhaite');
    }

    public function admin()
    {
        return $this->belongsTo(Utilisateur::class, 'id_admin');
    }
}
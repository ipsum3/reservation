<?php


namespace Ipsum\Reservation\app\Location;


use Carbon\CarbonInterface;
use Exception;
use Ipsum\Reservation\app\Models\Lieu\Lieu;
use Ipsum\Reservation\app\Models\Prestation\Tarification;

class Prestation extends \Ipsum\Reservation\app\Models\Prestation\Prestation
{

    protected int $quantite = 1;

    protected ?float $tarif = null;

    /**
     * @var mixed
     */
    //protected $value = null;


    /*
     * Functions
     */


    /**
     * @param int $nb_jours
     * @param Categorie $categorie
     * @param Lieu $lieu_debut
     * @return $this
     * @throws Exception
     */
    public function calculer(int $nb_jours, Categorie $categorie, Lieu $lieu_debut, Lieu $lieu_fin, CarbonInterface $debut_at, CarbonInterface $fin_at): self
    {
        if($this->tarification->class){
            if (class_exists($this->tarification->class)) {
                $prestation = call_user_func([$this->tarification->class, 'calculer'], $this, $nb_jours, $categorie, $lieu_debut, $lieu_fin, $debut_at, $fin_at);
                if (property_exists($prestation, 'tarif')) {
                    $prestation->tarif = $prestation->attributes['tarif'];
                }
                return $prestation;
            } else {
                throw new Exception("Classe introuvable pour la tarification: ".$this->tarification->nom);
            }
        }

        if ($this->quantite > $this->quantite_max) {
            throw new Exception("La quantité est supérieur à la quantité max de la prestation.");
        }

        $duree_pour_calcul = $nb_jours;
        if ($this->jour_fact_max !== null and $nb_jours >= $this->jour_fact_max) {
            $duree_pour_calcul = $this->jour_fact_max;
        }

        $montant = $this->montant;

        $prestation_categorie = $this->categories()->find($categorie->id);
        if ($prestation_categorie) {
            $montant += $prestation_categorie->pivot->montant;
        }



        // Si une prestation à une condition sur jour, heure_max, heure_min, lieux,
        // vérifier la validité des conditions sur le début et sur la fin
        // pour voir s'il ne faut pas le facturer 2 fois la prestation

        $montant_depart = 0;
        $has_condition_depart = false;
        if ($this->jour_depart !== null or $this->heure_min_depart !== null or $this->heure_max_depart !== null or ($this->condition !== 'retour' and $this->lieux->contains($lieu_debut->id))) {
            if (
                ($this->jour_depart === null or $this->jour_depart == $debut_at->dayOfWeekWithFerie($lieu_debut)) and
                ($this->heure_min_depart === null or $this->heure_min_depart < $debut_at->toTimeString('minute')) and
                ($this->heure_max_depart === null or $this->heure_max_depart > $debut_at->toTimeString('minute')) and
                ($this->lieux->count() === 0 or ($this->condition !== 'retour' and $this->lieux->contains($lieu_debut->id)))
            ) {

                $has_condition_depart = true;
                $prestation_lieu_depart = $this->condition !== 'retour' ? $this->lieux->find($lieu_debut->id) : null;
                $montant_depart = $montant + ($prestation_lieu_depart ? $prestation_lieu_depart->pivot->montant : 0);
            }
        }

        $montant_retour = 0;
        $has_condition_retour = false;
        if ($this->jour_retour !== null or $this->heure_min_retour !== null or $this->heure_max_retour !== null or ($this->condition !== 'depart' and $this->lieux->contains($lieu_fin->id))) {
            if (
                ($this->jour_retour === null or $this->jour_retour == $debut_at->dayOfWeekWithFerie($lieu_fin)) and
                ($this->heure_min_retour === null or $this->heure_min_retour < $debut_at->toTimeString('minute')) and
                ($this->heure_max_retour === null or $this->heure_max_retour > $debut_at->toTimeString('minute')) and
                ($this->lieux->count() === 0 or ($this->condition !== 'depart' and $this->lieux->contains($lieu_fin->id)))
            ) {

                $has_condition_retour = true;
                $prestation_lieu_retour = $this->condition !== 'depart' ? $this->lieux->find($lieu_fin->id) : null;
                $montant_retour = $montant + ($prestation_lieu_retour ? $prestation_lieu_retour->pivot->montant : 0);
            }
        }

        if ($has_condition_depart and $has_condition_retour) {
            if($this->is_cumulable) {
                $montant = $montant_depart + $montant_retour;
            } else {
                // Si pas cumulable, on prend le plus cher
                $montant = $montant_depart > $montant_retour ? $montant_depart : $montant_retour;
            }
        } elseif ($has_condition_depart or $has_condition_retour) {
            $montant = $montant_depart + $montant_retour;
        }




        /*if ($this->jour_depart !== null and $this->heure_min_depart !== null and $this->heure_max_depart !== null) {
            // Si une prestation de type frais à une condition sur jour, heure_max, heure_min, lieux,
            // vérifier la validité des conditions sur le début et sur la fin
            // pour voir s'il ne faut pas le facturer 2 fois la prestation

            $value = 0;
            $non_cumulable = 0;

            if (
                ($this->jour_depart !== null and $this->heure_min_depart !== null and $this->heure_max_depart !== null)
                ($this->jour_depart !== null or $this->jour_depart == $debut_at->dayOfWeekWithFerie($lieu_debut)) and
                ($this->heure_min_depart !== null or $this->heure_min_depart < $debut_at->toTimeString()) and
                ($this->heure_max_depart !== null or $this->heure_max_depart > $debut_at->toTimeString()) and
                ($this->condition !== 'retour' and (!$this->lieux->count() or $this->lieux->contains($lieu_debut->id)))
            ) {
                $prestation_lieu_debut = $this->lieux->find($lieu_debut->id);
                if ($prestation_lieu_debut) {
                    $value += $montant + $prestation_lieu_debut->pivot->montant;
                } else {
                    $value += $montant;
                }

                if(!$this->is_cumulable) {
                    $non_cumulable = 1;
                }

            }

            if (
                !$non_cumulable and
                ($this->jour_retour === null or $this->jour_retour == $fin_at->dayOfWeekWithFerie($lieu_fin)) and
                ($this->heure_min_retour === null or $this->heure_min_retour < $fin_at->toTimeString()) and
                ($this->heure_max_retour === null or $this->heure_max_retour > $fin_at->toTimeString()) and
                ($this->condition !== 'depart' and (!$this->lieux->count() or $this->lieux->contains($lieu_fin->id)))
            ) {

                $prestation_lieu_fin = $this->lieux->find($lieu_fin->id);
                if ($prestation_lieu_fin) {
                    $value += $montant + $prestation_lieu_fin->pivot->montant;
                } else {
                    $value += $montant;
                }

            }

            $montant = $value;

        } else {

            $prestation_lieu = $this->lieux()->find($lieu_debut->id);
            if ($prestation_lieu) {
                $montant += $prestation_lieu->pivot->montant;
            }

        }*/

        $quantite_calcul = $this->quantite;
        if($this->quantite_gratuite !== null ){
            if($quantite_calcul >= $this->quantite_gratuite){
                $quantite_calcul = $quantite_calcul - $this->quantite_gratuite;
            }else{
                $quantite_calcul = 0;
            }
        }


        switch ($this->tarification->id) {
            case Tarification::FORFAIT_ID:
                $tarif = $montant * $quantite_calcul;
                break;

            case Tarification::JOUR_ID:
                $tarif = $montant * $duree_pour_calcul;
                if ($this->montant_max !== null && $tarif > $this->montant_max) {
                    $tarif = $this->montant_max;
                }
                $tarif *= $quantite_calcul;
                break;

            case Tarification::AGENCE_ID:
                $tarif = null;
                break;

            case Tarification::CARBURANT_ID:
                if ($categorie->motorisation->montant) {
                    $montant = ($categorie->reservoir_capacite * $categorie->motorisation->montant) + $montant;
                }
                $tarif = $montant * $quantite_calcul;
                break;

            default:
                throw new Exception("Le type de tarification n'existe pas.");
        }

        if ($this->gratuit_apres !== null and $duree_pour_calcul >= $this->gratuit_apres) {
            $tarif = 0;
        }

        $this->tarif = $tarif;

        return $this;
    }

    public function getQuantite(): ?int
    {
        return $this->quantite;
    }

    public function setQuantite(int $quantite): self
    {
        $this->quantite = $quantite;
        return $this;
    }

    public function getTarif(): ?float
    {
        return $this->tarif;
    }

    public static function tarifLibelle($tarif, ?int $tarification_id, ?Prestation $prestation = null): string
    {
        if ($tarification_id == Tarification::AGENCE_ID) {
            $libelle = 'en agence';
        } elseif (empty($tarif)) {
            if ($prestation && $prestation->quantite_gratuite) {
                if ($prestation->quantite_gratuite == 1) {
                    $libelle = '1er gratuit';
                } else {
                    $libelle = $prestation->quantite_gratuite.' gratuits';
                }
            }else{
                $libelle = 'gratuit';
            }
        } else {
            $libelle = number_format($tarif, ((int) $tarif == $tarif ? 0 : 2), ',', ' ').' €';
        }

        return $libelle;
    }

    public function getTarifLibelle(): string
    {
        return self::tarifLibelle($this->tarif, $this->tarification->id, $this);
    }
}
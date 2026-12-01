<?php

namespace Ipsum\Reservation\app\Models\Prestation;


use Carbon\CarbonInterface;
use Ipsum\Admin\app\Casts\AsCustomFieldsObject;
use Illuminate\Database\Eloquent\Builder;
use Ipsum\Admin\Concerns\Sortable;
use Ipsum\Core\app\Models\BaseModel;
use Ipsum\Core\Concerns\Translatable;
use Ipsum\Reservation\app\Models\Categorie\Categorie;
use Ipsum\Reservation\app\Models\Lieu\Lieu;
use Ipsum\Reservation\app\Models\Reservation\Facture;
use Ipsum\Reservation\app\Models\Reservation\Reservation;

/**
 * Ipsum\Reservation\app\Models\Prestation\Prestation
 *
 * @property int $id
 * @property string|null $reference_externe
 * @property int $type_id
 * @property int $tarification_id
 * @property int|null $taxe_id
 * @property string|null $class
 * @property string $nom
 * @property string|null $description
 * @property string|null $montant
 * @property string|null $montant_max
 * @property int|null $quantite_max
 * @property int|null $gratuit_apres
 * @property int|null $quantite_gratuite
 * @property int|null $jour_fact_max
 * @property int|null $age_max
 * @property int|null $age_min
 * @property string|null $heure_max_depart
 * @property string|null $heure_max_retour
 * @property string|null $heure_min_depart
 * @property string|null $heure_min_retour
 * @property int|null $jour_depart
 * @property int|null $jour_retour
 * @property string|null $condition
 * @property int $is_cumulable
 * @property int|null $duree_min
 * @property int|null $duree_max
 * @property int|null $categorie_type_id
 * @property AsCustomFieldsObject|null $custom_fields
 * @property int|null $order
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Ipsum\Reservation\app\Models\Prestation\Blocage> $blocages
 * @property-read int|null $blocages_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Categorie> $categories
 * @property-read int|null $categories_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Facture> $factures
 * @property-read int|null $factures_count
 * @property-read bool $is_obligatoire
 * @property-read bool $is_optionnelle
 * @property-read bool $is_tarification_agence
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Lieu> $lieux
 * @property-read int|null $lieux_count
 * @property-read \Ipsum\Reservation\app\Models\Prestation\Tarification|null $tarification
 * @property-read \Ipsum\Reservation\app\Models\Prestation\Taxe|null $taxe
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Ipsum\Core\app\Models\Translate> $translates
 * @property-read int|null $translates_count
 * @property-read \Ipsum\Reservation\app\Models\Prestation\Type|null $type
 * @method static Builder|Prestation condition(\Ipsum\Reservation\app\Models\Categorie\Categorie $categorie, \Ipsum\Reservation\app\Models\Lieu\Lieu $lieu_debut, \Ipsum\Reservation\app\Models\Lieu\Lieu $lieu_fin, \Carbon\CarbonInterface $debut_at, \Carbon\CarbonInterface $fin_at, ?int $age = null)
 * @method static Builder|Prestation filtreSortable($objet)
 * @method static Builder|Prestation newModelQuery()
 * @method static Builder|Prestation newQuery()
 * @method static Builder|Prestation obligatoire()
 * @method static Builder|Prestation optionnelle()
 * @method static Builder|Prestation prestation()
 * @method static Builder|Prestation query()
 * @method static Builder|Prestation withoutBlocage(\Carbon\CarbonInterface $debut_at, \Carbon\CarbonInterface $fin_at)
 * @mixin \Eloquent
 */
class Prestation extends BaseModel
{
    use Sortable, Translatable;

    public $timestamps = false;

    public static $LISTE_CONDITION = array('depart' => 'Condition par lieu sur le départ uniquement', 'retour' => 'Condition par lieu sur le retour uniquement', 'lieu_different' => 'Uniquement si le lieu départ et le lieu de retour sont différents');

    protected $guarded = ['id'];

    protected $translatable_attributes = ['nom', 'description'];
    protected $translatable_attributes_adds = 'ipsum.reservation.prestation.translatable_attributes_adds';


    protected $casts = [
        'custom_fields' => AsCustomFieldsObject::class,
    ];


    protected static function booted()
    {
        static::deleting(function (self $prestation) {
            $prestation->blocages()->delete();
            $prestation->categories()->detach();
            $prestation->lieux()->detach();
            $prestation->factures()->detach();
        });
    }


    /*
     * Relations
     */
    public function tarification()
    {
        return $this->belongsTo(Tarification::class);
    }

    public function blocages()
    {
        return $this->hasMany(Blocage::class);
    }

    public function type()
    {
        return $this->belongsTo(Type::class);
    }

    public function categories()
    {
        return $this->morphedByMany(Categorie::class, 'prestable')->withPivot('montant');
    }

    public function lieux()
    {
        return $this->morphedByMany(Lieu::class, 'prestable')->withPivot('montant');
    }

    public function factures()
    {
        return $this->morphedByMany(Facture::class, 'prestable')->withPivot(['montant', 'quantite']);
    }

    public function taxe()
    {
        return $this->belongsTo(Taxe::class);
    }



    /*
     * Scopes
     */

    public function scopePrestation(Builder $query)
    {
        $query->whereIn('type_id', Type::PRESTATION_IDS);
    }

    public function scopeWithoutBlocage(Builder $query, CarbonInterface $debut_at, CarbonInterface $fin_at)
    {
        $query->whereDoesntHave('blocages', function ($query) use ($debut_at, $fin_at) {
            $query->betweenDates($debut_at, $fin_at);
        });
    }

    public function scopeOptionnelle(Builder $query)
    {
        $query->where('type_id', '!=', Type::FRAIS_ID);
    }

    public function scopeObligatoire(Builder $query)
    {
        $query->where('type_id', Type::FRAIS_ID);
    }

    public function scopeCondition(Builder $query, Categorie $categorie, Lieu $lieu_debut, Lieu $lieu_fin, CarbonInterface $debut_at, CarbonInterface $fin_at, ?int $age = null)
    {
        // Catégories
        $query->where(function (Builder $query) use ($categorie) {
            $query->whereHas('categories', function (Builder $query) use ($categorie) {
                $query->where('id', $categorie->id);
            })->orWhereDoesntHave('categories');
        })
            /*// Lieux
            ->where(function (Builder $query) use ($lieu_debut, $lieu_fin) {
                $query->whereHas('lieux', function (Builder $query) use ($lieu_debut, $lieu_fin) {
                    $query->where(function (Builder $query) use ($lieu_debut) {
                        $query->where('id', $lieu_debut->id)->where(function (Builder $query) {
                            $query->where('condition', '!=', 'retour')->orWhereNull('condition');
                        });
                    })->orWhere(function (Builder $query) use ($lieu_fin) {
                        $query->where('id', $lieu_fin->id)->where(function (Builder $query) {
                            $query->where('condition', '!=', 'depart')->orWhereNull('condition');
                        });
                    });
                })->orWhereDoesntHave('lieux');
            })*/

            // Type de véhicule
            /*->where(function (Builder $query) use ($categorie) {
                $query->where('categorie_type_id', $categorie->type_id)->orWhereNull('categorie_type_id');
            })*/;

        // Conditions sur le départ et le retour
        $query->where(function (Builder $query) use ($debut_at, $lieu_debut, $fin_at, $lieu_fin) {
            $query->where(function (Builder $query) {
                $query->whereNull('jour_depart')
                    ->whereNull('heure_max_depart')
                    ->whereNull('heure_min_depart')
                    ->whereNull('jour_retour')
                    ->whereNull('heure_max_retour')
                    ->whereNull('heure_min_retour')
                    ->doesntHave('lieux');
            });
            $query->orWhere(function (Builder $query) use ($debut_at, $lieu_debut) {
                $query->where(function (Builder $query) {
                    // On exclue le cas ou il n'y a pas de conditions sur le départ
                    $query->whereNotNull('jour_depart')
                        ->orWhereNotNull('heure_min_depart')
                        ->orWhereNotNull('heure_max_depart')
                        ->orWhere(function (Builder $query) {
                            $query->has('lieux')->where(function (Builder $query) {
                                $query->where('condition', '!=', 'retour')->orWhereNull('condition');
                            });
                        });
                })->where(function (Builder $query) use ($debut_at, $lieu_debut) {
                    $query->where(function (Builder $query) use ($debut_at, $lieu_debut) {
                        $query->where('jour_depart', $debut_at->dayOfWeekWithFerie($lieu_debut))->orWhereNull('jour_depart');
                    });
                    $query->where(function (Builder $query) use ($debut_at) {
                        $query->where('heure_max_depart', '>', $debut_at->toTimeString('minute'))->orWhereNull('heure_max_depart');
                    });
                    $query->where(function (Builder $query) use ($debut_at) {
                        $query->where('heure_min_depart', '<', $debut_at->toTimeString('minute'))->orWhereNull('heure_min_depart');
                    });
                    $query->where(function (Builder $query) use ($lieu_debut) {
                        $query->where(function (Builder $query) use ($lieu_debut) {
                            $query->whereHas('lieux', function (Builder $query) use ($lieu_debut) {
                                $query->where('id', $lieu_debut->id);
                            })->where(function (Builder $query) {
                                $query->where('condition', '!=', 'retour')->orWhereNull('condition');
                            });
                        })->orWhere(function (Builder $query) use ($lieu_debut) {
                            $query->doesntHave('lieux');
                        });
                    });

                });
            })->orWhere(function (Builder $query) use ($fin_at, $lieu_fin) {
                $query->where(function (Builder $query) {
                    // On exclue le cas ou il n'y a pas de conditions sur le retour
                    $query->whereNotNull('jour_retour')
                        ->orWhereNotNull('heure_max_retour')
                        ->orWhereNotNull('heure_min_depart')
                        ->orWhere(function (Builder $query) {
                            $query->has('lieux')->where(function (Builder $query) {
                                $query->where('condition', '!=', 'depart')->orWhereNull('condition');
                            });
                        });
                })->where(function (Builder $query) use ($fin_at, $lieu_fin) {
                    $query->where(function (Builder $query) use ($fin_at, $lieu_fin) {
                        $query->where('jour_retour', $fin_at->dayOfWeekWithFerie($lieu_fin))->orWhereNull('jour_retour');
                    });
                    $query->where(function (Builder $query) use ($fin_at) {
                        $query->where('heure_max_retour', '>', $fin_at->toTimeString('minute'))->orWhereNull('heure_max_retour');
                    });
                    $query->where(function (Builder $query) use ($fin_at) {
                        $query->where('heure_min_retour', '<', $fin_at->toTimeString('minute'))->orWhereNull('heure_min_retour');
                    });
                    $query->where(function (Builder $query) use ($lieu_fin) {
                        $query->where(function (Builder $query) use ($lieu_fin) {
                            $query->whereHas('lieux', function (Builder $query) use ($lieu_fin) {
                                $query->where('id', $lieu_fin->id);
                            })->where(function (Builder $query) {
                                $query->where('condition', '!=', 'depart')->orWhereNull('condition');
                            });
                        })->orWhere(function (Builder $query) use ($lieu_fin) {
                            $query->doesntHave('lieux');
                        });
                    });
                });
            });
        });


        /*        $query->where(function (Builder $query) use ($debut_at, $fin_at) {
                    $query->where(function (Builder $query) use ($debut_at, $fin_at) {
                        $query->whereNotNull('heure_max_depart')->whereNotNull('heure_max_retour')
                            ->where(function (Builder $query) use ($debut_at, $fin_at) {
                                $query->where('heure_max_depart', '>', $debut_at->toTimeString())->orWhere('heure_max_retour', '>', $fin_at->toTimeString());
                            });
                    })->orWhere(function (Builder $query) use ($debut_at, $fin_at) {
                        $query->where(function (Builder $query) {
                            $query->whereNull('heure_max_depart')->orWhereNull('heure_max_retour');
                        });
                        $query->where(function (Builder $query) use ($debut_at) {
                            $query->where('heure_max_depart', '>', $debut_at->toTimeString())->orWhereNull('heure_max_depart');
                        });
                        $query->where(function (Builder $query) use ($fin_at) {
                            $query->where('heure_max_retour', '>', $fin_at->toTimeString())->orWhereNull('heure_max_retour');
                        });
                    });
                });


                $query->where(function (Builder $query) use ($debut_at, $fin_at) {
                    $query->where(function (Builder $query) use ($debut_at, $fin_at) {
                        $query->whereNotNull('heure_min_depart')->whereNotNull('heure_min_retour')
                            ->where(function (Builder $query) use ($debut_at, $fin_at) {
                                $query->where('heure_min_depart', '<', $debut_at->toTimeString())->orWhere('heure_min_retour', '<', $fin_at->toTimeString());
                            });
                    })->orWhere(function (Builder $query) use ($debut_at, $fin_at) {
                        $query->where(function (Builder $query) {
                            $query->whereNull('heure_min_depart')->orWhereNull('heure_min_retour');
                        });
                        $query->where(function (Builder $query) use ($debut_at) {
                            $query->where('heure_min_depart', '<', $debut_at->toTimeString())->orWhereNull('heure_min_depart');
                        });
                        $query->where(function (Builder $query) use ($fin_at) {
                            $query->where('heure_min_retour', '<', $fin_at->toTimeString())->orWhereNull('heure_min_retour');
                        });
                    });
                });


                // Jour de la semaine
                $query->where(function (Builder $query) use ($debut_at, $fin_at, $lieu_debut, $lieu_fin) {
                    $query->where(function (Builder $query) use ($debut_at, $fin_at, $lieu_debut, $lieu_fin) {
                        $query->whereNotNull('jour_depart')->whereNotNull('jour_retour')
                            ->where(function (Builder $query) use ($debut_at, $fin_at, $lieu_debut, $lieu_fin) {
                                $query->where('jour_depart', $debut_at->dayOfWeekWithFerie($lieu_debut))->orWhere('jour_retour', $fin_at->dayOfWeekWithFerie($lieu_fin));
                            });
                    })->orWhere(function (Builder $query) use ($debut_at, $fin_at, $lieu_debut, $lieu_fin) {
                        $query->where(function (Builder $query) {
                            $query->whereNull('jour_depart')->orWhereNull('jour_retour');
                        });
                        $query->where(function (Builder $query) use ($debut_at, $lieu_debut) {
                            $query->where('jour_depart', $debut_at->dayOfWeekWithFerie($lieu_debut))->orWhereNull('jour_depart');
                        })
                            ->where(function (Builder $query) use ($fin_at, $lieu_fin) {
                                $query->where('jour_retour', $fin_at->dayOfWeekWithFerie($lieu_fin))->orWhereNull('jour_retour');
                            });
                    });
                });*/


        // Durée de réservation
        $query->where(function (Builder $query) use ($debut_at, $fin_at) {
            $query->where('duree_min', '<=', Reservation::calculDuree($debut_at, $fin_at))->orWhereNull('duree_min');
        })
            ->where(function (Builder $query) use ($debut_at, $fin_at) {
                $query->where('duree_max', '>=', Reservation::calculDuree($debut_at, $fin_at))->orWhereNull('duree_max');
            });

        // Age
        if ($age !== null) {
            $query->where(function (Builder $query) use ($age) {
                $query->where('age_max', '>', $age)->orWhereNull('age_max');
            });
            $query->where(function (Builder $query) use ($age) {
                $query->where('age_min', '<', $age)->orWhereNull('age_min');
            });
        } else {
            // Pourquoi cette condition ?
            $query->whereNull('age_max')->whereNull('age_min');
        }

        //Lieu différent
        if ($lieu_debut->id === $lieu_fin->id) {
            $query->where(function (Builder $query) {
                $query->where('condition', '!=','lieu_different')->orWhereNull('condition');
            });
        }
    }





    /*
     * Functions
     */



    /*
     * Accessors & Mutators
     */

    public function getIsTarificationAgenceAttribute(): bool
    {
        return $this->tarification_id === Tarification::AGENCE_ID;
    }

    public function getIsOptionnelleAttribute(): bool
    {
        return !in_array($this->type_id, [Type::FRAIS_ID]);
    }

    public function getIsObligatoireAttribute(): bool
    {
        return !$this->is_optionnelle;
    }

    public function getHeureMaxDepartAttribute(): string|null
    {
        return (isset($this->attributes['heure_max_depart']) and $this->attributes['heure_max_depart'] !== null) ? substr($this->attributes['heure_max_depart'], 0, -3) : null;
    }

    public function getHeureMinDepartAttribute(): string|null
    {
        return (isset($this->attributes['heure_min_depart']) and $this->attributes['heure_min_depart'] !== null)  ? substr($this->attributes['heure_min_depart'], 0, -3) : null;
    }

    public function getHeureMaxRetourAttribute(): string|null
    {
        return (isset($this->attributes['heure_max_retour']) and $this->attributes['heure_max_retour'] !== null) ? substr($this->attributes['heure_max_retour'], 0, -3) : null;
    }

    public function getHeureMinRetourAttribute(): string|null
    {
        return (isset($this->attributes['heure_min_retour']) and $this->attributes['heure_min_retour'] !== null)  ? substr($this->attributes['heure_min_retour'], 0, -3) : null;
    }


}

@extends('IpsumAdmin::layouts.app')
@section('title', 'Prestations')

@section('content')

    <h1 class="main-title">Prestations</h1>

    {{ Aire::open()->route($prestation->exists ? 'admin.prestation.update' : 'admin.prestation.store', $prestation->exists ? [$prestation, request()->route('locale')] : '')->bind($prestation)->formRequest(\Ipsum\Reservation\app\Http\Requests\StorePrestation::class) }}
    <div class="box">
        <div class="box-header">
            <h2 class="box-title">{{ $prestation->exists ? 'Modification' : 'Ajout' }}</h2>
            <div class="btn-toolbar">
                @if ($prestation->exists and count(config('ipsum.translate.locales')) > 1)
                    <ul class="nav nav-tabs mr-5" role="tablist">
                        @foreach(config('ipsum.translate.locales') as $locale)
                            <li class="nav-item">
                                <a class="nav-link {{ (request()->route('locale') == $locale['nom'] or (request()->route('locale') === null and config('ipsum.translate.default_locale') == $locale['nom'])) ? 'active' : '' }}" href="{{ route('admin.prestation.edit', [$prestation, $locale['nom']]) }}" aria-selected="true">{{ $locale['intitule'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <button class="btn btn-primary" type="submit"><i class="fas fa-save"></i> Enregistrer</button>&nbsp;
                <button class="btn btn-outline-secondary" type="reset" data-toggle="tooltip" title="Annuler les modifications en cours"><i class="fas fa-undo"></i></button>&nbsp;
                @if ($prestation->exists)
                    <a class="btn btn-outline-secondary" href="{{ route('admin.prestation.create') }}" data-toggle="tooltip" title="Ajouter">
                        <i class="fas fa-plus"></i>
                    </a>&nbsp;
                    <a class="btn btn-outline-danger" href="{{ route('admin.prestation.destroy', $prestation) }}" data-toggle="tooltip" title="Supprimer">
                        <i class="fas fa-trash-alt"></i>
                    </a>
                @endif
            </div>
        </div>
        <div class="box-body">

            @if ($prestation->exists and
                ($prestation->age_max !== null or $prestation->age_min !== null or
                $prestation->duree_min !== null or $prestation->duree_max !== null or
                $prestation->categories->count() or
                $prestation->jour_depart !== null or $prestation->heure_min_depart !== null or $prestation->heure_max_depart !== null or
                $prestation->jour_retour !== null or $prestation->heure_min_retour !== null or $prestation->heure_max_retour !== null or
                $prestation->lieux->count()
                ))
                <div class="alert alert-info">
                    <h3>Condition pour ajouter la prestation à une réservation</h3>
                    @if ($prestation->age_max or $prestation->age_min)
                        Âge (non inclus) :
                        @if ($prestation->age_max and $prestation->age_min)
                            entre {{ $prestation->age_min }} ans et {{ $prestation->age_max }} ans
                        @elseif($prestation->age_min)
                            supérieur à {{ $prestation->age_min }} ans
                        @else
                            inférieur  à {{ $prestation->age_max }} ans
                        @endif
                        <br>
                    @endif
                    @if ($prestation->duree_min or $prestation->duree_max)
                        Durée de réservation (inclus) :
                        @if ($prestation->duree_min and $prestation->duree_max)
                            entre {{ $prestation->duree_min }} jour{{ $prestation->duree_min === 1 ? '' : 's' }} et {{ $prestation->duree_max  }} jours
                        @elseif($prestation->duree_max)
                            jusqu'à {{ $prestation->duree_max }} jours
                        @else
                            à partir de {{ $prestation->duree_min }} jour{{ $prestation->duree_min === 1 ? '' : 's' }}
                        @endif
                        <br>
                    @endif
                    @if ($prestation->categories->count())
                        Uniquement sur les catégories : {{ $prestation->categories->implode('nom', ', ') }}<br>
                    @endif
                    -----------<br>
                    @if ($prestation->jour_depart !== null or $prestation->heure_min_depart !== null or $prestation->heure_max_depart !== null or ($prestation->condition !== 'retour' and $prestation->lieux->count()))
                        @php $has_ou = true @endphp
                        Départ :
                        @if ($prestation->jour_depart !== null)
                            {{ \Ipsum\Reservation\app\Models\Lieu\Horaire::JOURS[$prestation->jour_depart] }}
                        @endif
                        @if ($prestation->heure_min_depart or $prestation->heure_max_depart)
                            @if ($prestation->heure_min_depart and $prestation->heure_max_depart)
                                entre {{ $prestation->heure_min_depart }} et {{ $prestation->heure_max_depart }} (non inclus)
                            @elseif($prestation->heure_min_depart)
                                après {{ $prestation->heure_min_depart }}
                            @else
                                avant {{ $prestation->heure_max_depart }}
                            @endif
                        @endif
                        @if ($prestation->lieux->count() and $prestation->condition !== 'retour')
                            sur {{ $prestation->lieux->count() > 1 ? 'les lieux' : 'le lieu' }} {{ $prestation->lieux->implode('nom', ', ') }}
                        @endif
                        <br>
                    @endif
                    @if ($prestation->jour_retour !== null or $prestation->heure_min_retour !== null or $prestation->heure_max_retour !== null or ($prestation->condition !== 'depart' and $prestation->lieux->count()))
                        @if ($has_ou ?? false)
                            OU
                        @endif
                        Retour :
                        @if ($prestation->jour_retour !== null)
                            {{ \Ipsum\Reservation\app\Models\Lieu\Horaire::JOURS[$prestation->jour_retour] }}
                        @endif
                        @if ($prestation->heure_min_retour or $prestation->heure_max_retour)
                            @if ($prestation->heure_min_retour and $prestation->heure_max_retour)
                                entre {{ $prestation->heure_min_retour }} et {{ $prestation->heure_max_retour }} (non inclus)
                            @elseif($prestation->heure_min_retour)
                                après {{ $prestation->heure_min_retour }}
                            @else
                                avant {{ $prestation->heure_max_retour }}
                            @endif
                        @endif
                            @if ($prestation->lieux->count() and $prestation->condition !== 'depart')
                                sur {{ $prestation->lieux->count() > 1 ? 'les lieux' : 'le lieu' }} {{ $prestation->lieux->implode('nom', ', ') }}<br>
                            @endif
                        <br>
                    @endif
                </div>

            @endif


            <div class="form-row">
                {{ Aire::input('nom', 'Nom*')->required()->groupAddClass('col-md-6') }}
                {{ Aire::select(collect(['' => '---- Types -----'])->union($types), 'type_id', 'Type*')->groupAddClass('col-md-6') }}
                {{ Aire::select(collect(['' => '---- Tarifications -----'])->union($tarifications), 'tarification_id', 'Tarification*')->groupAddClass('col-md-6') }}
                {{ Aire::textArea('description', 'Description')->groupAddClass('col-md-6') }}
                {{ Aire::number('montant', 'Montant')->step(.01)->groupAddClass('col-md-6') }}
                {{ Aire::number('montant_max', 'Montant maximum')->groupAddClass('col-md-6') }}
                {{ Aire::number('gratuit_apres', 'Gratuit après x jours')->groupAddClass('col-md-6') }}
                {{ Aire::number('quantite_max', 'Quantité max*')->required()->defaultValue(1)->groupAddClass('col-md-6') }}
                {{ Aire::number('quantite_gratuite', 'Gratuit pour x quantité')->groupAddClass('col-md-6') }}
                {{ Aire::number('jour_fact_max', 'Nombre de jour maximum facturé')->groupAddClass('col-md-6') }}
            </div>
        </div>
    </div>

    @if (config('ipsum.reservation.prestation.custom_fields'))
        <div class="box">
            <div class="box-header">
                <h2 class="box-title">
                    Informations complémentaires
                </h2>
            </div>
            <div class="box-body">
                @foreach(config('ipsum.reservation.prestation.custom_fields') as $field)
                    @php
                        $field_name = 'custom_fields['.$field['name'].']';
                        $field_value = old('custom_fields.'.$field['name'], $prestation->custom_fields->{$field['name']} ?? ($field['type'] == "repeater" ? [] : '') );
                    @endphp
                    <x-admin::custom :field="$field" :name="$field_name" :value="$field_value"/>
                @endforeach
            </div>
        </div>
    @endif

    <div class="row">
        <div class="col-sm-6">
            <div class="box">
                <div class="box-header">
                    <h2 class="box-title">Conditions globales</h2>
                </div>
                <div class="box-body">
                    <div class="form-row">
                        {{ Aire::number('age_max', 'Âge inférieur à')->groupAddClass('col-md-6') }}
                        {{ Aire::number('age_min', 'Âge supérieur à')->groupAddClass('col-md-6') }}
                    </div>
                    <div class="form-row">
                        {{ Aire::number('duree_min', 'Durée minimum de réservation')->groupAddClass('col-md-6') }}
                        {{ Aire::number('duree_max', 'Durée maximum de réservation')->groupAddClass('col-md-6') }}
                    </div>
                    <div class="row">
                        @if ($categorie_types->count() > 1)
                            {{ Aire::select(collect(['' => '---- Types de catégorie -----'])->union($categorie_types), 'categorie_type_id', 'Type de catégorie')->groupAddClass('col-md-6') }}
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6">
            <div class="card box">
                <div class="card-header box-header">
                    <h3 class="card-title box-title">Conditions sur le départ et le retour</h3>
                </div>
                <div class="card-body box-body">

                    {{-- Section Départ --}}
                    <h5 class="text-primary border-bottom pb-2 mb-3">
                        Conditions au départ
                    </h5>
                    <div class="form-row">
                        <div class="form-group col-md-4" data-aire-component="group" data-aire-for="jour_depart">
                            <label for="jour_depart" class="cursor-pointer">Jour de départ</label>
                            <select name="jour_depart" class="form-control" id="jour_depart">
                                <option value="">----- Jours -----</option>
                                @foreach(\Ipsum\Reservation\app\Models\Lieu\Horaire::JOURS as $key => $jour)
                                    <option value="{{ $key }}" @selected(old('jour_depart', $prestation->jour_depart) === $key) >{{ $jour }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            {{ Aire::time('heure_min_depart', 'Heure de départ supérieur à') }}
                        </div>
                        <div class="col-md-4">
                            {{ Aire::time('heure_max_depart', 'Heure de départ inférieur à') }}
                        </div>
                    </div>

                    <hr class="my-4">

                    {{-- Section Retour --}}
                    <h5 class="text-primary border-bottom pb-2 mb-3">
                        <span class="badge badge-light">OU</span> conditions au retour
                    </h5>
                    <div class="form-row">
                        <div class="form-group col-md-4" data-aire-component="group" data-aire-for="jour_retour">
                            <label for="jour_retour" class="cursor-pointer">Jour du retour</label>
                            <select name="jour_retour" class="form-control" id="jour_retour">
                                <option value="">----- Jours -----</option>
                                @foreach(\Ipsum\Reservation\app\Models\Lieu\Horaire::JOURS as $key => $jour)
                                    <option value="{{ $key }}" @selected(old('jour_retour', $prestation->jour_retour) === $key) >{{ $jour }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            {{ Aire::time('heure_min_retour', 'Heure de retour supérieur à') }}
                        </div>
                        <div class="col-md-4">
                            {{ Aire::time('heure_max_retour', 'Heure de retour inférieur à') }}
                        </div>
                    </div>

                    <hr class="my-4">

                    {{-- Section Règles spécifiques --}}
                    <h5 class="text-primary border-bottom pb-2 mb-3">
                        Règles de tarification & restrictions
                    </h5>
                    <div class="form-row align-items-center">
                        <div class="col-md-6">
                            {{ Aire::select(collect(['' => '---- Conditions -----'])->union(\Ipsum\Reservation\app\Models\Prestation\Prestation::$LISTE_CONDITION), 'condition', 'Condition')->groupAddClass('col-md-12') }}
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-0 mt-3">
                                <input type="hidden" name="is_cumulable" value="0">
                                {{ Aire::checkbox('is_cumulable', 'Cumulable sur le départ et le retour') }}
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>


    <div class="row">
        <div class="col-sm-6">
            <div class="box">
                <div class="box-header">
                    <h2 class="box-title">Conditions par catégories</h2>
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="switch-categorie" {{ $prestation->categories->count() ? 'checked' : '' }} data-collapse="#collapse-categories" aria-expanded="{{ $prestation->categories->count() ? 'true' : 'false' }}" aria-controls="collapse-categories">
                        <label class="custom-control-label" for="switch-categorie">Activer</label>
                    </div>
                </div>
                <div class="box-body collapse {{ $prestation->categories->count() ? 'show' : 'true' }}" id="collapse-categories">
                    @foreach($categories as $categorie)
                        <div class="form-group row">
                            <label class="col-sm-3 col-form-label" for="categorie-{{ $categorie->id }}">
                                Catégorie {{ $categorie->nom }}
                            </label>
                            <div class="col-sm-1">
                                <input class="form-check-input" type="checkbox" name="categories[{{ $categorie->id }}][has]" value="{{ $categorie->id }}" id="categorie-{{ $categorie->id }}" {{ old('categories.'.$categorie->id.'.has', $prestation->categories->contains($categorie)) ? 'checked' : '' }}>
                            </div>
                            <div class="col-sm-8">
                                <input type="number" class="form-control" name="categories[{{ $categorie->id }}][montant]" step=".001" value="{{ old('categories.'.$categorie->id.'.montant', $prestation->categories->contains($categorie) ? $prestation->categories->find($categorie)->pivot->montant : null) }}">
                                <span id="emailHelp" class="form-text text-muted">Montant à ajouter en &nbsp;&euro;</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="col-sm-6">
            <div class="box">
                <div class="box-header">
                    <h2 class="box-title">Conditions par lieux</h2>
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="switch-lieu" {{ $prestation->lieux->count() ? 'checked' : '' }} data-collapse="#collapse-lieux" aria-expanded="{{ $prestation->lieux->count() ? 'true' : 'false' }}" aria-controls="collapse-lieux">
                        <label class="custom-control-label" for="switch-lieu">Activer</label>
                    </div>
                </div>
                <div class="box-body collapse {{ $prestation->lieux->count() ? 'show' : 'true' }}" id="collapse-lieux">
                    @foreach($lieux as $lieu)
                        <div class="form-group row">
                            <label class="col-sm-3 col-form-label" for="lieu-{{ $lieu->id }}">
                                {{ $lieu->nom }}
                            </label>
                            <div class="col-sm-1">
                                <input class="form-check-input" type="checkbox" name="lieux[{{ $lieu->id }}][has]" value="{{ $lieu->id }}" id="lieu-{{ $lieu->id }}" {{ old('lieux.'.$lieu->id.'.has', $prestation->lieux->contains($lieu)) ? 'checked' : '' }}>
                            </div>
                            <div class="col-sm-8">
                                <input type="number" class="form-control" name="lieux[{{ $lieu->id }}][montant]" step=".001" value="{{ old('lieux.'.$lieu->id.'.montant', $prestation->lieux->contains($lieu) ? $prestation->lieux->find($lieu)->pivot->montant : null) }}">
                                <span id="emailHelp" class="form-text text-muted">Montant à ajouter en &nbsp;&euro;</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    <script src="{{ asset('ipsum/admin/dist/tinymce.js') }}"></script>

    {{ Aire::close() }}
    
@endsection

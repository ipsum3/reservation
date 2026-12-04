<?php

return [

    'categorie' => [
        'custom_fields' => [
            /*[
                'name' => 'tarif_a_partir',
                'label' => 'A partir de (€)',
                'description' => '',
                'defaut' => '',
                'type' => 'number',
                'rules' => 'nullable|numeric'
            ]*/
        ],
        'translatable_attributes_adds' => [],
        'lieux_exclus' => true,
    ],
    'lieu' => [
        'custom_fields' => [
            /*[
                'name' => 'email_debut',
                'label' => 'Email prise de véhicule',
                'description' => '',
                'defaut' => '',
                'type' => 'html-simple',
                'rules' => 'nullable'
            ],
            [
                'name' => 'email_fin',
                'label' => 'Email retour de véhicule',
                'description' => '',
                'defaut' => '',
                'type' => 'html-simple',
                'rules' => 'nullable'
            ]*/
        ],
        'translatable_attributes_adds' => []
    ],
    'prestation' => [
        'custom_fields' => [],
        'translatable_attributes_adds' => []
    ],
    'saison' => [
        'custom_fields' => []
    ],
    'client' => [
        'custom_fields' => [ ]
    ],
    'confirmation' => [
        'logo' => null, // env('APP_URL').'/theme/logos/logo-header.jpg'
        'couleur' => '#bbb',
        'view' => 'IpsumReservation::reservation.emails.confirmation',
    ],
    'contrat' => [
        'logo' => null, // 'theme/logos/logo-header.jpg'
        'couleur' => '#bbb',
        'cgl_nom' => 'Conditions générales de location',
        'view' => 'IpsumReservation::reservation.documents.contrat',
        'disable' => false,
    ],
    'devis' => [
        'logo' => null, // 'theme/logos/logo-header.jpg'
        'couleur' => '#bbb',
        'view' => 'IpsumReservation::reservation.documents.devis',
    ],
    'etat_des_lieux' => [
        'logo' => null, // 'theme/logos/logo-header.jpg'
        'couleur' => '#bbb',
        'view' => 'IpsumReservation::reservation.documents.etat_des_lieux',
        'enable' => false,
    ],
    'jours-feries' => [
        // https://www.data.gouv.fr/fr/datasets/5b3cc551c751df4822526c1c/
        //'url' => 'https://etalab.github.io/jours-feries-france-data/json/martinique.json'
        //'url' => 'https://calendrier.api.gouv.fr/jours-feries/metropole.json'
        'url' => 'https://etalab.github.io/jours-feries-france-data/json/metropole.json',
        'zone' => 'métropole',
    ],
    'custom_fields' => [
        [
            'name' => 'vol',
            'label' => 'Numéro de vol',
            'description' => '',
            'defaut' => '',
            'type' => 'input',
            'rules' => ''
        ]
    ],
    'translatable_attributes_adds' => [],
    'recherche' => [
        'date_format' => 'd/m/Y H:i',
        'jour_format' => 'd/m/Y',
        'heure_debut' => '16:00',
        'heure_fin' => '16:00',
        'pays_defaut_id' => 75
    ],
    'tarif' => [
        // Attention aux promotions avec une condition de condition de paiement
        'has_multiple_grille_by_condition' => true,
    ],

    'check_vehicules_disponible' => false,

    'numero_longueur' => 6,

    'conducteurs_additionnels' => false,

    'acces' => [
        'reservation' => 'Réservation',
        'client' => 'Client',
        'categorie' => 'Catégorie',
        'lieu' => 'Lieu',
        'comptabilite' => 'Comptabilite',
        'promotion' => 'Promotion',
        'tarifs' => 'Tarifs',
        'vehicule' => 'Véhicule',
        'statistique' => 'Statistique',
        'source' => 'Source',
    ],

    'planning_duree' => 3,
    'planning_days_before' => 4,
    'planning_optimiser_button_disable' => true,


    'depart_retour_date_range' => false,
    'depart_retour_affichage_complet' => false,

    'module_de_paiement' => false,

    'caution_provider' => env('CAUTION_PROVIDER'),
    'caution_days_before_departure' => 5,
    'caution_paiement_moyen_id' => env('CAUTION_PAIEMENT_MOYEN_ID'),
    'caution_prestation_id' => env('CAUTION_PRESTATION_ID'),
    'caution_token'      => env('CAUTION_API_TOKEN'),
    'caution_secret'    => env('CAUTION_SECRET'),
    'caution_account_id' => env('CAUTION_ACCOUNT_ID'),
    'caution_base_url'   => env('CAUTION_BASE_URL'),



    'facture_provider' => env('FACTURE_PROVIDER'),


    'sync_vehicule_entre_reservation_etat_des_lieux' => true,

];

<?php

/*
| Profession -> catalogue item types it crafts (French names as in catalog_types.name).
|
| ASSUMPTION built from general game knowledge, NOT from the data source (the API gives no profession).
| It MUST be verified against the game and adjusted here; types that are not listed fall under "Autre".
*/
return [
    'forgeur_epees' => ['name' => "Forgeur d'épées", 'types' => ['Épée']],
    'forgeur_dagues' => ['name' => 'Forgeur de dagues', 'types' => ['Dague']],
    'forgeur_marteaux' => ['name' => 'Forgeur de marteaux', 'types' => ['Marteau']],
    'forgeur_haches' => ['name' => 'Forgeur de haches', 'types' => ['Hache']],
    'forgeur_pelles' => ['name' => 'Forgeur de pelles', 'types' => ['Pelle', 'Pioche', 'Faux']],
    'forgeur_boucliers' => ['name' => 'Forgeur de boucliers', 'types' => ['Bouclier']],
    'sculpteur_arcs' => ['name' => "Sculpteur d'arcs", 'types' => ['Arc']],
    'sculpteur_batons' => ['name' => 'Sculpteur de bâtons', 'types' => ['Bâton', 'Lance']],
    'sculpteur_baguettes' => ['name' => 'Sculpteur de baguettes', 'types' => ['Baguette']],
    'tailleur' => ['name' => 'Tailleur', 'types' => ['Chapeau', 'Cape']],
    'cordonnier' => ['name' => 'Cordonnier', 'types' => ['Ceinture', 'Bottes']],
    'bijoutier' => ['name' => 'Bijoutier', 'types' => ['Anneau', 'Amulette']],
    'eleveur' => ['name' => 'Familiers et montures', 'types' => ['Familier', 'Dragodinde', 'Muldo', 'Volkorne', 'Montilier']],
];

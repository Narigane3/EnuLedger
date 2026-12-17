# Changelog

Toutes les évolutions notables du projet sont consignées ici.
Le format suit [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) et le projet respecte le [versionnage sémantique](https://semver.org/lang/fr/).

## [Non publié]

### Ajouté
- Panneau équipement : le niveau de chaque objet du catalogue est affiché, et un emplacement libre permet de rechercher directement un objet du catalogue adapté à cet emplacement.

### Modifié

- Panneau équipement : un bouton « Retirer l'équipement » vide une ligne en gardant l'historique ; les sections avec un bouton Ajouter restent visibles (« Pas de pièce d'équipement ici »), le bouton Ajouter disparaît des lignes non supprimables, « Dofus » devient « Dofus & Trophées » avec un compteur n/6.
- Panneau équipement : les lignes chapeau, cape, amulette, anneaux, ceinture, bottes et bouclier ne peuvent plus être retirées (bouton masqué, refus côté serveur).
- Panneau équipement : le lien « Chercher dans le catalogue » est supprimé ; choisir un objet depuis une ligne la remplit directement (plus de faux message « emplacement plein » quand la ligne avait déjà un prix).
- Panneau équipement : le champ nom d'un emplacement libre ouvre une fenêtre de recherche avec propositions dynamiques (le texte saisi peut rester un nom libre).
- PHP 8.5 requis (`composer.json`, CI, image Sail).

### Corrigé

- Impossible d'ajouter un objet ou une panoplie du catalogue à un ensemble quand le catalogue avait été synchronisé avant le remplissage des emplacements : `db:seed --class=ReferenceDataSeeder` relie maintenant les objets existants à leur emplacement, et `catalog:sync` prévient si les emplacements sont absents.

## [0.1.2] - 2026-12-13

### Ajouté

- Fichiers `LICENSE` (MIT) et `CHANGELOG.md`.

## [0.1.1] - 2026-12-13

### Ajouté

- Commande `php artisan catalog:images` : téléchargement en masse des images du catalogue (filtres `--category`, `--set`, `--min-level`, `--max-level`, `--limit`), qui respecte le limiteur de débit et reprend là où elle s'est arrêtée.
- Classe Bellaphone dans les données de référence.

### Corrigé

- La synchronisation du catalogue échouait sur MySQL (`Data too long for column 'formatted'`) : les colonnes `formatted` des bonus de panoplie et des effets d'objets passent en `text`.

## [0.1.0] - 2026-12-13

Première version : l'ensemble du périmètre fonctionnel de la v1 du cahier des charges (lots L1 à L12).

### Ajouté

- **Personnages** : fiches par classe et serveur, rôles joueur / administrateur, authentification (2FA, passkeys).
- **Ensembles d'équipement** : ensembles renommables, objets par emplacement, statuts (à acheter, acheté, équipé, en vente, vendu) et historique des événements en lecture seule.
- **Transfert** d'un objet entre personnages d'un même utilisateur et d'un même serveur, le coût suivant l'objet.
- **Grand livre** : prix d'achat et de revente en kamas, taxe d'HDV (2 % par défaut, modifiable), coût net, totaux recalculés.
- **Catalogue** des objets du jeu (API Dofusdude) copié en local : recherche, filtres, comparaison, panoplies, images téléchargées à la demande, limiteur de débit, disjoncteur.
- **Statistiques d'ensemble** : totaux par caractéristique, paliers de panoplie, conditions d'équipement, niveau déduit, instantanés.
- **Achats** : tableau de bord de planification, simulation de budget, surveillance des ventes.
- **Import / export CSV** des ensembles.
- **Administration** : gestion des utilisateurs, seuils, corbeille avec purge planifiée.
- **Trading HDV** : ordres, stock en coût moyen pondéré, historique de prix, indicateurs et verdicts.
- **Production** : coût de fabrication par métier (sources de prix, approvisionnement, crafts intermédiaires).
- **Rentabilité** : revenu net après taxe, seuil de rentabilité, sensibilité ±10 %, verdict.
- README complet avec installation, prise en main et captures d'écran.

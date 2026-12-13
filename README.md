# EnuLedger

**EnuLedger** est une application web pour les joueurs de Dofus : elle suit **ce que coûte réellement un personnage** (équipements achetés, équipés, mis en vente, revendus, taxe de l'hôtel de vente comprise) et sert de **matrice économique** pour décider quoi acheter, quoi fabriquer et quoi revendre.

> EnuLedger n'est **pas relié au jeu** : aucune connexion au compte Ankama, aucune lecture du client. Tous les prix, quantités et opérations sont saisis par le joueur. Seules les données statiques du jeu (équipements, panoplies, recettes) sont copiées depuis l'API ouverte [Dofusdude](https://docs.dofusdu.de).

![Fiche d'un ensemble d'équipement](docs/screenshots/04-set.jpeg)

> Les captures de ce document ont été prises sur des données de démonstration : le catalogue est réel, mais les personnages, prix et opérations sont inventés.

## Sommaire

- [Ce que fait l'application](#ce-que-fait-lapplication)
- [Installation](#installation)
- [Premier démarrage](#premier-démarrage)
- [Prise en main](#prise-en-main)
- [Configuration](#configuration)
- [Commandes utiles](#commandes-utiles)
- [Architecture](#architecture)
- [Développement](#développement)
- [Limites et hypothèses à vérifier](#limites-et-hypothèses-à-vérifier)

## Ce que fait l'application

| Domaine                      | Fonctions                                                                                                                                                                                                                                                                    |
| ---------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Personnages et ensembles** | Fiches personnage (nom, classe, serveur), plusieurs ensembles d'équipement renommables par personnage, lignes pré-remplies (9 équipements, familier ou monture, 6 Dofus).                                                                                                    |
| **Suivi des dépenses**       | Statut de chaque item (à acheter, acheté, équipé, en vente, vendu), prix d'achat, prix de vente théorique, **taxe HDV** payée à chaque mise en vente, coût net réalisé et projeté, historique complet de chaque item, transfert d'un item entre personnages du même serveur. |
| **Catalogue du jeu**         | Tous les équipements, familiers, montures et Dofus (plus de 4 000), les ressources et les 961 panoplies, copiés en local. Recherche sans accents, filtres par niveau, emplacement, type, panoplie et caractéristique, comparaison de 2 à 4 items.                            |
| **Statistiques d'ensemble**  | Totaux par caractéristique (base, parchemins, items, bonus de panoplie), niveau requis calculé, contraintes d'équipement non respectées, historique des totaux, comparaison d'ensembles.                                                                                     |
| **Achats à venir**           | Prochains achats classés, budget de simulation, reste à financer, ventes à surveiller, dépenses par mois.                                                                                                                                                                    |
| **Négoce HDV**               | Achats en stock au prix de revient moyen pondéré, mises en vente, remises en vente, ventes et retraits, historique de prix par serveur.                                                                                                                                      |
| **Production par métier**    | Plans de fabrication issus des recettes du catalogue, coût selon la source de prix choisie, ressources achetées, récoltées ou mixtes, liste de courses, comparaison « acheter ou fabriquer ».                                                                                |
| **Rentabilité**              | Marge nette après taxe, seuil de rentabilité, sensibilité à ±10 %, voyant rentable / limite / déficitaire, classement des recettes et des opérations, vue économique mensuelle.                                                                                              |
| **Import et export**         | Import d'un tableur de stuff (CSV) avec aperçu éditable, export CSV d'un ensemble ou d'un personnage.                                                                                                                                                                        |
| **Administration**           | Rôles administrateur et joueur, gestion des utilisateurs et des référentiels, état de la synchronisation du catalogue, corbeille avec restauration pendant 30 jours.                                                                                                         |

## Installation

### Prérequis

- **PHP 8.5 ou plus** avec les extensions habituelles de Laravel (`pdo_sqlite`, `mbstring`, `intl`, `curl`, `zip`…).
- [**Composer**](https://getcomposer.org) 2.
- **Node.js 22 ou plus** et npm.
- Un accès réseau sortant vers `api.dofusdu.de` pour remplir le catalogue.

La base de données par défaut est **SQLite** : aucun serveur à installer.

### Installation rapide

```bash
git clone <url-du-dépôt> enuledger
cd enuledger
touch database/database.sqlite   # fichier de la base SQLite
composer setup
```

`composer setup` installe les dépendances PHP et JavaScript, crée le fichier `.env` à partir de `.env.example`, génère la clé d'application, lance les migrations et compile le frontend.

### Données de référence

```bash
php artisan db:seed
```

Cette commande crée :

- les **rôles** `admin` et `player` ;
- les **référentiels** : 19 classes, 15 serveurs et les 10 types d'emplacement (chapeau, cape, amulette, anneau ×2, ceinture, bottes, arme, bouclier, familier ou monture, Dofus ×6) ;
- un compte de test `test@example.com` (mot de passe `password`). **Supprime-le** si l'application n'est pas qu'en local.

Elle est rejouable sans risque pour les référentiels et les rôles.

### Catalogue du jeu

```bash
php artisan catalog:sync
```

La synchronisation copie le catalogue dans ta base en **4 appels** à l'API (version du jeu, équipements, panoplies, ressources). Elle prend quelques secondes. Sans catalogue, la recherche, les panoplies, les statistiques et la production sont vides.

- Si la version du jeu n'a pas changé depuis la dernière synchronisation, la commande ne fait qu'**un** appel et s'arrête. Ajoute `--force` pour tout recharger.
- **Une resynchronisation forcée est nécessaire après une mise à jour d'EnuLedger** qui ajoute des champs aux données du catalogue (par exemple le drapeau « effet actif » nécessaire aux statistiques).
- L'application ne rappelle jamais l'API pour répondre à un utilisateur : tout est lu dans la base locale. Un limiteur de débit partagé et un coupe-circuit protègent l'API (voir [Configuration](#configuration)).

### Lancer l'application en développement

```bash
composer dev
```

Cette commande lance en parallèle le serveur (`php artisan serve`), l'écoute de la file d'attente, les journaux (`pail`) et Vite. L'application répond sur <http://localhost:8000>.

La file d'attente sert au **téléchargement des images** des items : la première fois qu'une image est affichée, elle est téléchargée une seule fois, en tâche de fond, puis servie depuis ton stockage. Sans worker de file, les images restent des pastilles grises.

Pour les tâches planifiées (voir [Production](#production)), lance en plus :

```bash
php artisan schedule:work
```

### Avec Docker (Laravel Sail)

Le dépôt fournit un `compose.yaml` Sail (PHP, MySQL, Redis, Mailpit). Cette voie n'a **pas été testée** pour ce projet : elle demande d'adapter `.env` (`DB_CONNECTION=mysql`, `DB_HOST=mysql`, identifiants Sail) avant `vendor/bin/sail up`.

### Production

- Compile le frontend : `npm run build`.
- Lance un worker de file d'attente supervisé : `php artisan queue:work`.
- Ajoute la tâche planifiée Laravel à cron :

    ```cron
    * * * * * cd /chemin/vers/enuledger && php artisan schedule:run >> /dev/null 2>&1
    ```

    Elle exécute chaque jour `trash:purge` à 4 h 30 et `catalog:sync` à 5 h.

- Choisis une base (MySQL ou PostgreSQL) et un cache atomique (Redis recommandé) si plusieurs processus tournent : le limiteur de débit de l'API partage ses compteurs dans le cache.
- Règle `APP_ENV=production`, `APP_DEBUG=false` et une vraie `APP_URL`.

## Premier démarrage

1. Ouvre l'application et **crée un compte** (« Sign up »). La double authentification et les passkeys sont disponibles dans les paramètres.
2. Donne-toi le **rôle administrateur** (nécessaire pour la section Administration) :

    ```bash
    php artisan user:make-admin ton@email.test
    ```

    `--revoke` retire le rôle. Le dernier administrateur ne peut pas être rétrogradé.

3. Vérifie le catalogue dans **Administration → Catalogue (API)** : version du jeu, nombre d'objets, historique des synchronisations et usage de l'API.
4. Règle ta **taxe HDV** et tes seuils de rentabilité dans **Paramètres → Économie** (la taxe est de 2 % par défaut).

![Paramètres économiques](docs/screenshots/16-settings.jpeg)

## Prise en main

### 1. Créer un personnage et un ensemble

Dans **Personnages**, crée une fiche (nom, classe, serveur). Sur la fiche, crée un **ensemble d'équipement** (par exemple « Stuff 80 ») : il est pré-rempli avec une ligne par emplacement. Un personnage peut avoir autant d'ensembles que tu veux, et un item n'appartient qu'à un seul ensemble.

![Fiche personnage](docs/screenshots/03-character.jpeg)

### 2. Remplir un ensemble

- **Depuis le catalogue** : sur une ligne vide, « Chercher dans le catalogue » ouvre la recherche déjà filtrée sur l'emplacement ; un clic ajoute l'item. Tu peux aussi ajouter une **panoplie entière**.
- **À la main** : tape un nom libre dans une ligne.
- Saisis les prix comme tu les lis en jeu : `90000`, `90 000`, `90k`, `1,2m` ou `1 295 000 K`.

Le **statut** d'un item suit sa vie : à acheter, acheté, équipé, en vente, vendu. Un item n'est « vendu » que lorsqu'il passe de « en vente » à « vendu ». Mettre en vente demande un prix de vente ; la **taxe HDV** est calculée à ce moment et reste due même si l'objet ne se vend pas. Chaque changement est consigné dans l'**historique** de l'item (icône d'horloge).

Le bandeau du haut affiche l'**investi**, le **revendu réalisé**, les **taxes**, le **coût net** et, séparément et en pointillé, la valeur **théorique** des items en vente et le coût net projeté. Les chiffres théoriques ne sont jamais mélangés aux chiffres réalisés.

![Ensemble en thème sombre](docs/screenshots/19-set-dark.jpeg)

L'icône en forme de flèches **transfère** un item vers un autre personnage du même serveur : il garde son prix d'achat et son historique, le coût le suit.

### 3. Comprendre le stuff : statistiques et contraintes

L'onglet **Statistiques** d'un ensemble additionne les caractéristiques (base saisie, parchemins, items, bonus de panoplie), affiche le **niveau requis** et la panoplie la plus avancée, et signale les **contraintes non respectées** (niveau trop bas, caractéristique insuffisante, avec l'écart à combler). Tu peux basculer entre la vue **Prévu** (tout sauf les items vendus) et **Réel** (équipés seulement), et choisir min, moyenne ou max pour les plages (« 7 à 10 Force »).

![Statistiques d'un ensemble](docs/screenshots/05-stats.jpeg)

### 4. Explorer le catalogue

Le **catalogue** cherche par nom (sans accents ni casse), niveau, emplacement, type, panoplie et caractéristique (« Agilité ≥ 60 »). Coche « Comparer » sur 2 à 4 items pour les mettre côte à côte, la meilleure valeur de chaque ligne étant mise en évidence.

![Catalogue](docs/screenshots/06-catalog.jpeg)

![Comparaison d'items](docs/screenshots/07-compare.jpeg)

Chaque panoplie a sa page : bonus par nombre de pièces et liste des pièces, avec ajout de toute la panoplie à un ensemble.

![Page d'une panoplie](docs/screenshots/08-panoplie.jpeg)

### 5. Préparer les prochains achats

**Achats** liste les items « à acheter » de tous tes ensembles, classés par priorité puis par prix. Saisis un **budget de simulation** (il n'est pas enregistré) pour voir le reste à financer, avec et sans les ventes en cours. Coche des lignes pour simuler un panier, et utilise « Marquer acheté » pour enregistrer le prix réel et voir l'écart avec l'estimation.

![Achats à venir](docs/screenshots/09-purchases.jpeg)

### 6. Suivre le négoce HDV

**Négoce** gère les achats et reventes hors stuff, **par serveur** : tes achats entrent en stock au prix de revient moyen pondéré, tu les mets en vente par lots de 1, 10, 100 ou 1 000, puis tu notes la vente ou le retrait. Changer le prix d'une mise en vente paie une nouvelle taxe ; retirer un ordre remet les unités en stock mais la taxe est perdue. Chaque relevé de prix alimente l'**historique** de l'objet.

![Négoce HDV](docs/screenshots/10-trading.jpeg)

![Historique de prix d'un objet](docs/screenshots/11-price-history.jpeg)

### 7. Fabriquer : coûts de production

**Production** part des recettes du catalogue. Choisis une recette, crée un plan et règle pour chaque ingrédient la **source du prix** (dernier relevé, moyenne sur 30 jours, prix de revient du stock ou saisie manuelle) et le **mode d'approvisionnement** (acheté, récolté, mixte). Un prix manquant n'est jamais compté pour zéro : le plan est marqué **incomplet**. « Marquer comme fabriqué » consomme les ingrédients en stock et ajoute le produit au stock, à son coût de fabrication.

![Recettes par métier](docs/screenshots/12-production.jpeg)

### 8. Mesurer la rentabilité

Le plan de production affiche son **revenu net** (après taxe HDV), sa **marge** par unité, totale, en pourcentage et par heure, son **seuil de rentabilité** et un tableau de **sensibilité** (±10 % sur le prix de vente et sur le coût). Un voyant indique « rentable », « limite » ou « déficitaire » d'après tes seuils. Les prix de plus de 14 jours sont signalés comme anciens.

![Plan de production et rentabilité](docs/screenshots/13-production-plan.jpeg)

**Économie → Aperçu** additionne mois par mois ce que ton stuff te coûte et ce que le négoce te rapporte. Le coût de production est affiché à titre informatif seulement : il est déjà dans le prix de revient du stock, donc jamais compté deux fois.

![Vue économique](docs/screenshots/14-economy.jpeg)

**Économie → Classements** ordonne les recettes les plus rentables (celles dont tous les prix sont connus) et tes opérations de négoce les plus profitables.

![Classements](docs/screenshots/15-rankings.jpeg)

> Les indicateurs sont **indicatifs** : ils reposent sur les prix que tu as saisis, et chacun affiche la date du relevé utilisé.

### 9. Importer un tableur existant

Si tu suis déjà ton stuff dans un tableur, **Importer un tableur** (fiche personnage) accepte un CSV ou un texte collé, détecte le séparateur, reconnaît les libellés d'emplacements même avec des fautes (« Amullet », « Famillier ») et ignore la ligne de total. Un **aperçu éditable** permet de corriger les emplacements, noms, prix et statuts, de lier les lignes au catalogue et de comparer les totaux calculés à ceux du tableur avant de valider. L'import crée directement les items dans leur statut final, sans taxe : les chiffres du tableur sont repris tels quels.

![Import d'un tableur](docs/screenshots/18-import.jpeg)

L'export CSV d'un ensemble (bouton « Exporter ») produit le même format et peut être réimporté.

### 10. Corbeille et administration

Supprimer un personnage ou un ensemble le place dans la **Corbeille**, où il reste **restaurable 30 jours** avant suppression définitive. Les administrateurs disposent en plus de la gestion des utilisateurs et des rôles, des référentiels (classes, serveurs, emplacements) et de l'état de la synchronisation du catalogue, avec un bouton pour la relancer en arrière-plan.

![Administration du catalogue](docs/screenshots/17-admin-catalog.jpeg)

## Configuration

Tout se règle dans `.env` (voir `.env.example`). Les variables propres à EnuLedger concernent le catalogue :

| Variable                                                              | Défaut                       | Rôle                                                                                                                         |
| --------------------------------------------------------------------- | ---------------------------- | ---------------------------------------------------------------------------------------------------------------------------- |
| `CATALOG_API_URL`                                                     | `https://api.dofusdu.de`     | Adresse de l'API de données. Peut pointer vers une instance auto-hébergée ([doduapi](https://github.com/dofusdude/doduapi)). |
| `CATALOG_GAME`                                                        | `dofus3`                     | Jeu ciblé.                                                                                                                   |
| `CATALOG_LANGUAGE`                                                    | `fr`                         | Langue des données.                                                                                                          |
| `CATALOG_USER_AGENT`                                                  | `catalog-sync/1.0`           | Nom du client. Générique : aucune donnée personnelle n'est envoyée.                                                          |
| `CATALOG_TIMEOUT`                                                     | `180`                        | Délai maximal d'un téléchargement, en secondes (les équipements pèsent environ 8 Mo).                                        |
| `CATALOG_LIMIT_PER_SECOND` / `_PER_MINUTE` / `_PER_HOUR` / `_PER_DAY` | `2` / `60` / `1000` / `5000` | Limiteur de débit partagé par tous les processus.                                                                            |
| `CATALOG_MAX_CONCURRENT`                                              | `2`                          | Appels simultanés maximum.                                                                                                   |
| `CATALOG_LIMITER_CACHE`                                               | _(cache par défaut)_         | Magasin de cache des compteurs du limiteur.                                                                                  |
| `CATALOG_IMAGE_DISK`                                                  | `local`                      | Disque de stockage des images téléchargées.                                                                                  |

Le limiteur ne perd jamais une demande bloquée : la synchronisation attend que la fenêtre se rouvre, les téléchargements d'images sont remis en file. Une réponse 429 de l'API (ou un `Retry-After`) suspend tous les appels, et plusieurs erreurs consécutives ouvrent un coupe-circuit de quelques minutes. Si l'API est indisponible, l'application continue de fonctionner avec les données locales.

Les réglages par utilisateur (taxe HDV, seuils de rentabilité, ancienneté des prix) sont dans **Paramètres → Économie**.

## Commandes utiles

| Commande                                                                             | Rôle                                                                                                                                  |
| ------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------- |
| `composer dev`                                                                       | Serveur, file d'attente, journaux et Vite.                                                                                            |
| `php artisan schedule:work`                                                          | Tâches planifiées en local.                                                                                                           |
| `php artisan catalog:sync [--force]`                                                 | Copie ou met à jour le catalogue du jeu.                                                                                              |
| `php artisan catalog:images [--category= --set= --min-level= --max-level= --limit=]` | Télécharge les images du catalogue en local (sinon elles arrivent à la demande via la file d'attente). Reprend où elle s'est arrêtée. |
| `php artisan user:make-admin <email> [--revoke]`                                     | Donne ou retire le rôle administrateur.                                                                                               |
| `php artisan trash:purge`                                                            | Supprime définitivement ce qui est dans la corbeille depuis plus de 30 jours.                                                         |
| `php artisan db:seed --class=ReferenceDataSeeder`                                    | Recrée les classes, serveurs et emplacements manquants.                                                                               |
| `php artisan queue:work`                                                             | Traite la file (images du catalogue, synchronisation lancée depuis l'administration).                                                 |
| `php artisan wayfinder:generate --with-form`                                         | Régénère les helpers de routes TypeScript après un changement de route.                                                               |

## Architecture

EnuLedger est une application **Laravel 13** avec un frontend **React 19 / TypeScript** servi par **Inertia 3** (pas d'API REST séparée), du **Tailwind 4** et des composants **shadcn/ui**.

**Backend, en architecture hexagonale.** Les contrôleurs ne font qu'orchestrer : ils autorisent, appellent une action et renvoient la réponse. Les règles métier vivent ailleurs.

| Dossier                 | Contenu                                                                                                                                                                  |
| ----------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `app/Actions/<Domaine>` | Un cas d'usage par classe (`handle()`), par exemple `app/Actions/Characters`, `Sets`, `Trading`, `Production`.                                                           |
| `app/Domain/<Domaine>`  | Logique pure sans framework (calculs, machine à statuts, formules), **ports** (interfaces), objets de valeur et exceptions métier.                                       |
| `app/Infrastructure`    | **Adaptateurs** : persistance Eloquent, client de l'API du catalogue, limiteur de débit, coupe-circuit. Les liaisons port → adaptateur sont dans les `*ServiceProvider`. |
| `app/Http`              | Contrôleurs minces, Form Requests (validation de forme seulement), ressources.                                                                                           |
| `app/Models`            | Modèles Eloquent.                                                                                                                                                        |

Quelques règles qui structurent le code :

- Les montants sont des **entiers en kamas**, jamais des flottants ; les totaux sont toujours recalculés à partir des lignes.
- Une violation de règle métier est une `RuleViolation`, convertie en erreur de validation sur le bon champ à la frontière HTTP.
- L'historique des items et les instantanés de statistiques sont en **ajout seul**.
- L'API externe n'est appelée que par la synchronisation planifiée et par les téléchargements d'images en file.

**Frontend, en composants atomiques.** `resources/js/components/{atoms,molecules,organisms}` (les primitives shadcn sont dans `components/ui`), les pages dans `resources/js/pages`. Toute la logique métier et les types vivent dans `resources/js/domain/<domaine>/` : un composant n'y définit ni type ni calcul. Les helpers de routes sont générés par **Wayfinder** (`resources/js/routes`, `actions`, `wayfinder`, non versionnés).

## Développement

### Contrôles

```bash
composer test          # style (Pint) + analyse statique (PHPStan niveau 7) + tests Pest
composer ci:check      # + lint, format et types TypeScript
php artisan test --filter=NomDuTest
npm run check          # lint et format du frontend
npm run types:check    # tsc --noEmit
```

Les tests s'exécutent sur leur propre base SQLite (`testing`, ignorée par Git) : ta base de développement n'est pas touchée. Les tests des pages Inertia ont besoin du frontend compilé (`npm run build`). Aucun test n'appelle le réseau : l'API du catalogue est simulée avec des réponses réelles enregistrées dans `tests/Fixtures`.

### Git et versions

- **Versionnement sémantique** (`0.y.z` jusqu'à la version complète, tags `vX.Y.Z`).
- **Commits conventionnels** : `feat:`, `fix:`, `chore:`, `docs:`, `test:`, `refactor:`.
- `main` ne contient que les versions livrées ; `develop` est la branche d'intégration ; chaque travail se fait sur une branche `feat/...` dans son propre **worktree** (`git worktree add ../worktrees/feat-x -b feat/x develop`), fusionnée dans `develop` avec `--no-ff`.
- Un worktree neuf n'a pas les fichiers ignorés par Git : copie `.env`, crée `database/database.sqlite` et lance `composer install` puis `npm ci` dedans (ne lie pas `vendor` ni `node_modules` vers un autre dossier).

## Limites et hypothèses à vérifier

Ces points viennent d'hypothèses faites faute de pouvoir les confirmer avec le jeu ; ils sont facilement corrigeables :

- **Taxe HDV de 2 %** : taux par défaut, modifiable dans les paramètres. Les règles exactes du jeu (base de calcul, remboursement) n'ont pas été vérifiées.
- **PA et PM de base (6 et 3)** : utilisés uniquement pour évaluer les conditions d'équipement, modifiables par ensemble.
- **Correspondance type d'item → métier** (`config/professions.php`) : déduite de la connaissance du jeu, l'API ne fournit pas le métier d'une recette.
- **Listes de classes et de serveurs** (`ReferenceDataSeeder`) : saisies de mémoire, éditables dans Administration → Référentiels.
- **Conditions d'équipement** : seules celles portant sur le niveau, une caractéristique, les PA ou les PM sont évaluées ; les autres (« Bonus de panoplies », « Être abonné »…) s'affichent en texte brut.
- **Consommables** : absents du catalogue copié (les 141 ingrédients de ce type apparaissent dans des recettes) ; ils demandent un prix saisi à la main.

## Licence

Projet sous licence MIT (voir [LICENSE](LICENSE)), basé sur le starter kit React de Laravel, lui aussi sous licence MIT.

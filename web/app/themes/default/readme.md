# Starter WordPress MVC — Bedrock, Timber et My UI

Ce dépôt associe un thème de présentation au mu-plugin `web/app/mu-plugins/site-toolkit`. WordPress conserve sa hiérarchie de templates et ses API. Le thème ajoute des contrôleurs, un conteneur de services, des modèles Timber, des DTO et des repositories de présentation. Le mu-plugin porte les services métier partagés (contact, SMTP, sécurité, administration, performance et rate limiting) ainsi que le socle AJAX commun. Le thème consomme `SiteToolkit`, sans dépendance inverse. Ce n'est pas Symfony ni un ORM : les contenus restent des posts WordPress.

## Démarrage

Prérequis du dépôt actuel : **PHP 8.4.1+**, Composer, une base WordPress, Node **22.22.2+ dans la branche 22**, **24.11+ dans la branche 24** ou **26+**, et pnpm 12. Le verrouillage actuel de `roave/security-advisories` peut exiger une version corrective PHP plus récente en développement. Lando utilise PHP 8.4.

```bash
# À la racine Bedrock : configurer .env et la base avant l'installation.
composer install

cd web/app/themes/default
pnpm install --frozen-lockfile
pnpm build
```

Le build est indispensable en production : `dist/` est ignoré par Git et doit être généré lors du déploiement. Le thème lit `dist/.vite/manifest.json` et charge les fichiers versionnés en ES modules. Si le manifeste manque, les assets ne sont pas chargés et un message est journalisé en mode debug.

Pour le développement, configurer dans le `.env.local` Bedrock l'URL réellement utilisée dans le navigateur, y compris son port. Par exemple si WordPress répond sur `localhost:8080` :

```dotenv
WP_ENV='development'
WP_HOME='http://localhost:8080'
WP_SITEURL="${WP_HOME}/wp"
VITE_DEV_SERVER='http://localhost:1337'
```

Puis lancer `pnpm dev` dans le thème. `WP_HOME` configure les URLs générées par WordPress (assets des plugins, AJAX, etc.) ; `VITE_DEV_SERVER` désigne uniquement le serveur des assets du thème. Vite+ autorise l'origine définie par `WP_HOME`, surveille les fichiers `.env` Bedrock et recharge aussi les fichiers PHP/Twig. L'URL du serveur doit être accessible **par le navigateur** ; en HTTPS, adapter le serveur Vite et son URL. Vider ou commenter `VITE_DEV_SERVER` quand le serveur n'est pas lancé. Les scripts HMR ne sont jamais utilisés en staging ou production.

Les variables préfixées `VITE_` sont publiques dans le code navigateur : ne jamais y placer de secret. Des variables déjà exportées par le serveur peuvent prendre le pas sur `.env.local` ; redémarrer le serveur PHP si les URLs générées restent incorrectes.

Vite+ est installé localement : `pnpm dev`, `pnpm build`, `pnpm test` et `pnpm check` n'exigent pas de CLI globale. Avec la CLI globale, les équivalents sont `vp dev`, `vp build`, `vp test run` et `vp check`.

## Organisation

```text
default/
├── functions.php             # bootstrap WordPress
├── page.php, single.php…     # délégation des templates WP aux contrôleurs
├── config/services.php       # singletons et interfaces du conteneur
├── src/
│   ├── Attributes/           # Condition, OnHook
│   ├── Contracts/            # interfaces
│   ├── Core/                 # conteneur, découverte, contrôleur et CPT de base
│   ├── Controllers/          # préparation des vues Twig
│   ├── Models/               # modèles Timber (Post, Page…)
│   ├── DTO/                  # données typées et validation des entrées
│   ├── Repositories/         # requêtes de contenu
│   ├── Ajax/                 # actions admin-ajax de présentation
│   ├── Services/             # assets et présentation
│   ├── Shortcodes/, Helpers/
├── views/                    # vues et composants Twig
├── resources/js/             # entrées et comportements propres au site
├── resources/scss/           # configuration My UI et styles propres au site
├── assets/imgs/, assets/fonts/ # fichiers statiques accessibles par URL
├── tests/                    # PHPUnit, Vitest et smoke test WordPress
└── vite.config.js, pnpm-workspace.yaml
```

Le mu-plugin `web/app/mu-plugins/site-toolkit/` utilise le namespace `SiteToolkit` et regroupe les services métier : administration, duplication, formulaire de contact, options ACF, socle AJAX, cache, rate limiting, SMTP, sécurité et optimisations WordPress. `SiteToolkit\Plugin::boot()` construit les services et enregistre explicitement leurs hooks. Le thème ne contient plus ces responsabilités.

Les options du site sont exposées aux vues par le filtre `site_toolkit/site_options`, consommé dans `TimberSetup` avec `apply_filters('site_toolkit/site_options', [])`. Ainsi, le mu-plugin ne dépend d’aucune classe du thème. Le thème utilise en revanche le socle AJAX et le rate limiter partagés pour son endpoint de présentation `theme_posts`.

Les composants partagés proviennent de `myui` ; `resources/` contient uniquement le code et les styles propres au site. `assets/` conserve les images et polices statiques.

Les anciennes implémentations non chargées de comparaison d'images, de galerie et d'affichage de mot de passe ont été retirées. Elles ne sont pas incluses dans la version actuelle de `myui`, mais restent consultables dans l'historique Git si nécessaire.

## Contrôleurs et services

Un template racine délègue à son contrôleur :

```php
// page.php
use Theme\Controllers\PageController;
use Theme\Core\AbstractController;

AbstractController::dispatch(PageController::class);
```

Le contrôleur étend `AbstractController`, retourne le chemin Twig dans `view()` et ajoute ses données dans `data()`. `Timber::context()` fournit notamment `site`, `post` ou `posts` selon la requête WordPress. Les dépendances typées du constructeur sont injectées automatiquement :

```php
use Theme\Core\AbstractController;
use Theme\Repositories\PostRepository;

final class ExampleController extends AbstractController
{
    public function __construct(private PostRepository $posts) {}
    public function view(): string { return 'pages/example.twig'; }
    protected function data(): array { return ['recent' => $this->posts->latest('post', 3)]; }
}
```

Sur l’accueil, `FrontPageController` affiche le contenu d’une page statique via `base/page.twig`. Lorsque WordPress affiche les articles, `base/index.twig` utilise les `posts` de la requête principale et `the_posts_pagination`. Le partial `posts-browser` et l’endpoint `theme_posts` restent disponibles pour des listes AJAX personnalisées, sans remplacer la pagination native de l’accueil.

Les classes concrètes de `src/` qui implémentent `Registerable` sont découvertes automatiquement. `register()` est appelé sur `init` par défaut, ou sur le hook précisé avec `#[OnHook('after_setup_theme', priority: 20)]`. `#[Condition('is_admin')]` et les autres conditions sont évaluées au moment du hook, **avant** l'instanciation du service. Les contrôleurs sont résolus à la demande. Les services partagés et les associations interface → implémentation se configurent dans `config/services.php` avec `$container->singleton(...)` ou `$container->bind(...)` ; les dépendances circulaires produisent une erreur explicite.

## Modèles, DTO et types de contenu

`Theme\Models\Post` et `Page` étendent `Timber\Post` et sont associés aux types WordPress via `timber/post/classmap`. Utilisez-les pour des méthodes de présentation ou de domaine liées à un contenu. Pour les données de présentation, `PostListQuery` illustre le dé-slashing, la sanitisation, les bornes et la validation. Les DTO métier `SiteToolkit\DTO\ContactFormDTO` et `SiteToolkit\DTO\SiteOptionsDTO` sont dans le mu-plugin.

Pour enregistrer un type de contenu sans brancher les hooks à la main :

```php
// src/Content/BookType.php
namespace Theme\Content;

use Theme\Core\AbstractPostType;

final class BookType extends AbstractPostType
{
    protected function key(): string { return 'book'; }
    protected function labels(): array { return ['name' => __('Livres', 'default')]; }
    protected function options(): array { return ['public' => true, 'has_archive' => true]; }
}
```

Par défaut un nouveau type n'est pas public ; choisissez explicitement ses options WordPress. Pour lui associer une entité Timber, créez par exemple `Theme\Models\Book extends Theme\Models\Post`, puis un service `Registerable` qui ajoute `Book::class` au filtre `timber/post/classmap` sur `after_setup_theme`. Utilisez `single-book.php` et un contrôleur dédié pour sa vue. Les clés des types WordPress sont limitées à 20 caractères.

`PostRepository::latest()` utilise le cache de requêtes natif de WordPress et son invalidation, sans sérialiser un `WP_Query` dépendant d'un utilisateur dans un transient. `publicPage()` sert uniquement des `post` publiés, sans mot de passe, avec pagination bornée. Pour un autre type, créez un repository et une liste blanche adaptés : ne transmettez jamais directement des paramètres HTTP à `WP_Query`.

## AJAX : posts et formulaire

`SiteToolkit\Core\AjaxController` fournit le socle partagé : POST obligatoire, vérification du nonce et réponses JSON standardisées. Le plugin ou le thème consommateur enregistre les actions. La visibilité et l’autorisation sont deux opt-ins distincts : `isPublic()` contrôle seulement le hook `wp_ajax_nopriv_{action}`, tandis que `isAuthorized()` **refuse par défaut, même pour un utilisateur connecté**. Un endpoint public doit surcharger les deux méthodes et retourner `true` ; un endpoint privé ou d’écriture doit surcharger `isAuthorized()` avec les capacités requises.

Pour toute opération privée ou d'écriture, surchargez `isAuthorized()` avec les capacités et, si nécessaire, l'ID de l'objet :

```php
protected function isAuthorized(): bool
{
    $id = isset($_POST['post_id']) && is_scalar($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    return $id > 0 && current_user_can('edit_post', $id);
}
```

Un nonce WordPress protège contre certaines requêtes intersites : **ce n'est ni une authentification, ni une permission, ni une protection anti-spam suffisante**. Les visiteurs déconnectés partagent normalement le même nonce. Pour un site avec cache de pages/CDN, prévoyez la variation ou le rafraîchissement des nonces, en particulier pour les utilisateurs connectés.

Deux exemples sont fournis :

- `theme_posts` : endpoint de présentation fourni par le thème, avec recherche et pagination publiques, paramètres `page`, `per_page` (1–20), `category` (ID) et `search`, et une limite de 60 requêtes par minute et par IP. La réponse contient `html`, `page`, `pages`, `total`. Le partial `posts-browser.twig` et son partial de liste illustrent recherche et « Charger plus » dans une liste personnalisée.
- `contact_form` : endpoint métier fourni par le mu-plugin, avec DTO validé, honeypot, limite de 3 tentatives par minute et par IP, et `wp_mail`. Les destinataires viennent des options ACF, sinon de l'adresse d'administration. Sans JavaScript, l'envoi POST retourne directement le JSON WordPress.

Dans le JS du thème :

```js
import { ajax } from './ajax.js';

const result = await ajax('theme_posts', { page: 1, per_page: 6, search: 'actualité' });
// result.html provient d'un partial Twig échappé côté serveur.
```

Le limiteur utilise les transients, ou les opérations atomiques d'un cache objet persistant compatible. Sans cache objet persistant, les transients ne garantissent pas une limite atomique en cas d'appels simultanés. Il ne fait confiance qu'à `REMOTE_ADDR` ; derrière un proxy, configurer correctement l'adresse côté serveur et ajouter un rate limiting/WAF en amont. En l'absence de `SMTP_HOST`, le mu-plugin laisse WordPress utiliser son transport par défaut ou celui d'un plugin.

## Twig et sécurité

Les classes de `src/` du thème et du mu-plugin sont chargées par Composer sans garde `ABSPATH` ; leurs méthodes qui utilisent WordPress nécessitent toujours son initialisation. Tous les fichiers d’entrée PHP à la racine du thème et le bootstrap `site-toolkit.php` possèdent une garde `ABSPATH`.

En production, bloquer l'accès HTTP direct aux répertoires internes (`src/`, `config/`, `tests/` et `node_modules/`) et désactiver l'affichage des erreurs PHP **au niveau du serveur**, y compris avant le chargement de WordPress :

- **Apache/LiteSpeed** : les fichiers `.htaccess` du thème et de `site-toolkit` protègent leurs répertoires `src/` si `AllowOverride` autorise les règles d'accès. Les `config/` et `tests/` du thème sont aussi protégés, et `node_modules/` est bloqué lorsque `mod_rewrite` est actif. Ne déployez pas `node_modules/` en production.
- **Nginx** : inclure `deploy/nginx/theme-internals.conf` dans le bloc `server`, avant les locations PHP regex, et adapter les chemins si le thème ou le mu-plugin est renommé. Nginx et le serveur PHP intégré n'appliquent pas les `.htaccess`.
- **PHP/FPM** : intégrer les valeurs de `deploy/php/production.ini.example` à la configuration de production ; ce fichier d'exemple n'est pas appliqué automatiquement. Conserver les journaux d'erreurs hors d'accès public.

Vérifier ces règles sur l'hébergement réel. Le test Apache local ci-dessous couvre les règles avec et sans `mod_rewrite`, mais pas la configuration Nginx ou PHP de votre hébergeur.

L'auto-échappement HTML est activé pour Timber. Les variables ordinaires, titres et URLs affichés par Twig sont échappés. Les sorties HTML produites par WordPress et les contenus d'éditeurs de confiance utilisent explicitement `|raw` dans les templates concernés (`post.content`, logo, attributs de langue). N'appliquez jamais `|raw` à une entrée utilisateur non vérifiée ; validez aussi les schémas d'URL avant de construire des liens depuis des données non fiables.

`SiteToolkit\Services\Security` ajoute des en-têtes courants ; HSTS est envoyé uniquement en HTTPS et sans `includeSubDomains`. L'API REST des utilisateurs n'est pas restreinte par défaut. Pour restreindre facultativement l'énumération anonyme des utilisateurs REST, avant `init` :

```php
add_filter('theme/security/restrict_rest_users', '__return_true');
```

Les personnalisations de `SiteToolkit\Admin\Admin` sont actives dans l'administration : elles incluent notamment la désactivation de Gutenberg, le masquage de l'interface ACF et le nettoyage du tableau de bord. Pour les désactiver, enregistrer `add_filter('theme/admin/customizations_enabled', '__return_false')` avant `init`, par exemple dans la closure de `config/services.php`. Le masquage des menus ne modifie pas les permissions des utilisateurs.

## My UI et assets

`myui` est installé depuis le dépôt Git `https://github.com/UnknownChick/my-ui` sur le tag `v0.1.0-beta.1` ; le lockfile fixe le commit `c4ad99cb176d5125cf3fe114ebaf70e9b6e45624`. L'installation Git exécute le `prepare` du paquet ; ce commit précis est autorisé dans `pnpm-workspace.yaml`. Lors d'une mise à jour, vérifier le code et son script `prepare`, puis mettre à jour **le tag, l'autorisation `allowBuilds` correspondante et le lockfile**.

`resources/scss/app.scss` importe `myui/scss` ainsi que les utilitaires `row` et `prose`. Configurez les tokens avec `@use 'myui/scss' with (...)`; ajoutez les styles spécifiques au site dans `resources/scss/`. `resources/js/app.js` initialise les composants My UI et les comportements propres au thème. Pour réduire le JS d'un projet, il est possible d'importer uniquement les composants My UI nécessaires.

La recherche AJAX détruit les instances My UI du contenu remplacé avant de réinitialiser les nouveaux éléments. La version actuelle de My UI cible des navigateurs récents : Chrome 118+, Firefox 146+ et Safari/iOS 17.4+ ; prévoyez des solutions de repli si votre public utilise des versions plus anciennes.

Lucide 1 ne fournit plus les icônes de marques (`facebook`, `instagram`, `linkedin`) auparavant importées par le thème. Pour ces logos, utilisez les SVG officiels ou une bibliothèque de logos appropriée en vérifiant leurs conditions d'utilisation.

Cette version corrige la conservation de `myui/auto` au bundling et isole les instances de chaque classe de composant. Des tests vérifient également ces deux comportements depuis le thème consommateur.

Les fichiers statiques non importés par Vite gardent leur chemin :

```twig
<img src="{{ asset('imgs/test.jpg') }}" alt="…">
```

Les images importées depuis JS/SCSS sont, elles, traitées et versionnées par Vite. Aucun PurgeCSS automatique n'est appliqué : il pourrait supprimer les classes dynamiques de WordPress et de My UI ; configurez-le et testez ses listes d'exclusion seulement si le projet en a besoin.

## Cache et performances

- `SiteToolkit\Services\Cache` encapsule les transients, y compris les valeurs `false`. Les options ACF sont invalidées à l'enregistrement. Un cache objet persistant reste une configuration d'infrastructure facultative.
- Aucun nettoyage destructif des révisions/commentaires ni `OPTIMIZE TABLE` n'est planifié par le thème ou SiteToolkit.
- `SiteToolkit\Services\PerformanceOptimizer` nettoie quelques balises `head`. Les désactivations des emojis, embeds et Heartbeat sont facultatives via les filtres `theme/performance/disable_emojis`, `theme/performance/disable_embeds` et `theme/performance/tune_heartbeat`. Vérifiez les besoins des plugins avant de les activer.
- En production, un cache des templates Twig est possible avec `TWIG_CACHE_DIR` pointant vers un dossier existant, accessible en écriture et **hors webroot**. Prévoyez son renouvellement au déploiement. Sans dossier valide, le cache Twig reste désactivé.

## Tests

```bash
# À la racine Bedrock : tests unitaires PHP du thème et du mu-plugin, sans base de données
composer test:theme

# Dans le thème
pnpm test
pnpm check
pnpm build

# À la racine, après le build : règles Apache avec et sans mod_rewrite
bash web/app/themes/default/tests/server/apache-security.sh
APACHE_TEST_NO_REWRITE=1 bash web/app/themes/default/tests/server/apache-security.sh

# À la racine, avec une installation WordPress locale opérationnelle
wp eval-file web/app/themes/default/tests/integration/smoke.php --path=web/wp
```

Le smoke test lit le site et peut alimenter ses transients, mais ne modifie ni contenu ni utilisateur. La commande historique `composer test` lance toujours le PHPCS global du dépôt ; elle signale actuellement des problèmes préexistants dans des plugins et des conventions de tabulation, indépendamment de `test:theme`. Le workflow `.github/workflows/reliability.yml` exécute les tests ciblés, le build, les contrôles Apache et les tests WordPress/navigateur sur MariaDB isolée.

### Parcours navigateur sur une base isolée

Ne jamais utiliser la base du site de développement ou de production. Préparer une **base locale vide** nommée `wp_e2e_*` et un compte SQL limité à cette base, puis configurer explicitement l'environnement avant de lancer le script :

```bash
export WP_E2E_TESTING=1 WP_E2E_ALLOW_DB_WRITES=1
export WP_ENV=local WP_ENVIRONMENT_TYPE=local
export DB_NAME=wp_e2e_local DB_USER=wp_e2e DB_PASSWORD=test_only DB_HOST=localhost DATABASE_URL=''
export WP_HOME=http://127.0.0.1:18750 WP_SITEURL=http://127.0.0.1:18750/wp
export E2E_ADMIN_USER=e2e-admin E2E_ADMIN_PASSWORD=test-only-password

# À la racine Bedrock : refuse une base non vide ou différente de DB_NAME.
bash tests/ci/setup-wordpress.sh

# Dans le thème
cd web/app/themes/default
pnpm exec playwright install --with-deps --only-shell chromium
pnpm build
pnpm test:e2e
```

Le script installe WordPress et crée du contenu uniquement dans cette base vide. Playwright démarre son propre serveur HTTP local, refuse de réutiliser un serveur existant, utilise des clés de test et bloque l'envoi réel d'emails. Les traces d'échec sont enregistrées dans `test-results/`, ignoré par Git.

Pour un projet réel, compléter par une politique CSP adaptée, du monitoring, une sauvegarde/restauration vérifiée et une stratégie de cache/CDN tenant compte des pages personnalisées et des nonces.

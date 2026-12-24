# Accueil et expérience éditoriale du blog

## Introduction

Cette tranche harmonise l’accueil et les pages du blog autour de l’identité visuelle GauDev. Elle clarifie les premiers parcours vers les formations et les articles, améliore les liens de navigation dans le contenu long, et conserve les données éditoriales déjà administrées.

Les pages concernées sont la page d’accueil (`/`) et le blog (`/posts` et le détail d’un article). Aucun schéma de base, route ou dépendance n’est ajouté.

## Page d’accueil

`resources/views/pages/site/⚡home.blade.php` porte la page d’accueil Volt. Le conteneur utilise `gaudev-shared-design`, la classe de styles partagés déjà employée dans l’application. Le héros conserve son contenu dynamique et ajoute trois repères sous l’appel à l’action : projets concrets, parcours guidés et retours de formateur. La bande de technologies sépare chaque nom dans son propre élément pour un affichage flexible sur petit écran.

Le fond du héros utilise deux dégradés radiaux en clair et en sombre, posés sur un calque décoratif distinct. La classe `.home-ambient-wash` déplace très légèrement ce calque sur 28 secondes; elle n’anime ni le texte, ni les boutons, ni les images. La règle `prefers-reduced-motion: reduce` désactive l’animation et le `will-change` pour les personnes qui demandent une réduction des mouvements.

L’accueil continue à afficher les sections de services et projets seulement lorsqu’elles disposent de contenu. Le présent changement ajoute les repères éditoriaux au héros sans remplacer ces sections ni leurs ressources Livewire.

### Découverte de la communauté Campus

La section **Communauté GauDev**, placée après les formations, présente jusqu’à trois groupes Campus actifs et publics. Le composant Volt ne charge que les groupes ayant `is_active = true` et `visibility = public`, avec leurs nombres de membres actifs et de publications; aucune donnée d’un groupe privé n’est incluse dans la requête. Cette liste n’est pas mise en cache afin qu’un changement de visibilité soit appliqué sans délai depuis l’accueil.

Chaque carte affiche la bannière et l’avatar du groupe s’ils sont configurés, sinon une illustration Flux UI, puis le nom, la description, le nombre de membres et le volume de discussions. Les images passent par `CampusGroupAssetController`, qui vérifie que le groupe peut être consulté avant de servir le fichier. La carte mène à la page authentifiée du groupe; un visiteur est envoyé vers la connexion et revient ensuite sur la destination demandée. Le lien **Explorer la communauté** ouvre `/communaute`. Si aucun groupe public actif n’existe, l’accueil conserve la section et affiche une invitation vers le fil communautaire.

Les libellés de la section passent par `__()` pour être traduisibles. La mise en page se replie en une colonne sur mobile, puis en deux et trois cartes selon la largeur disponible, avec bordures discrètes, contraste clair/sombre et focus clavier visible.

## Illustration éditoriale réutilisable

`resources/views/components/editorial-hero-art.blade.php` est un composant Blade décoratif, utilisé dans les héros éditoriaux du blog. Il remplace l’ancienne composition de cercles par une carte de parcours en quatre étapes : fondamentaux, ateliers, évaluations et attestation. Cette carte est masquée sur mobile pour éviter de réduire la place disponible au titre et à l’action principale.

La carte indique le caractère pratique du parcours et suit les thèmes clair et sombre. Elle reste décorative (`aria-hidden`) : les mêmes informations sont déjà communiquées par les pages et les sections voisines. Le slot du composant conserve la possibilité de fournir une icône propre au contexte.

## Index du blog

`resources/views/components/posts-banner.blade.php` conserve le titre, l’introduction et les statistiques issus des réglages éditoriaux. Il ajoute deux liens internes :

- **Explorer les articles** rejoint `#scroll-to-reference`, l’ancre de la liste et de ses filtres;
- **Recevoir les nouveautés** rejoint `#blog-newsletter-section`.

`resources/views/pages/posts/⚡index.blade.php` applique les styles partagés au conteneur et nomme la section d’inscription à la newsletter afin que ce second lien fonctionne. Les filtres et la liste existants gardent leur logique Livewire.

## Détail d’un article

`resources/views/pages/posts/⚡show.blade.php` applique aussi les styles partagés. Le héros propose **Commencer la lecture**, qui mène à `#article-body`, ainsi qu’un retour vers l’index des articles. L’élément qui contient le contenu riche reçoit l’identifiant `article-body` et un décalage de défilement pour rester visible sous les en-têtes fixes.

Le rendu localisé de l’article, la progression de lecture, les favoris, les commentaires et les recommandations existants restent dans leurs composants habituels. Les ajouts servent à guider la lecture; ils ne changent ni le stockage ni la publication des articles.

## Adaptation visuelle et accessibilité

- Les actions restent utilisables au clavier et affichent un anneau de focus visible.
- Les liens utilisent des ancres nommées et ont un libellé explicite.
- Les héros s’adaptent aux écrans étroits; l’illustration secondaire n’apparaît qu’à partir du breakpoint `lg`.
- Les surfaces, bordures et textes définissent leurs variantes `dark:`.
- Les libellés ajoutés utilisent `__()` pour entrer dans le catalogue de traduction.
- Le composant de parcours est marqué décoratif afin d’éviter une répétition inutile aux lecteurs d’écran.

## Fichiers concernés

| Fichier | Responsabilité |
| --- | --- |
| `resources/views/pages/site/⚡home.blade.php` | Héros et sections de la page d’accueil |
| `app/Models/CampusGroup.php` | Fournit la visibilité, les comptages de membres/publications et les URL d’images publiques |
| `app/Http/Controllers/Community/CampusGroupAssetController.php` | Sert les images du groupe après vérification de la visibilité |
| `routes/web.php` | Déclare les destinations de la communauté et du groupe |
| `resources/views/components/editorial-hero-art.blade.php` | Carte de parcours réutilisable des héros éditoriaux |
| `resources/views/components/posts-banner.blade.php` | Héros et raccourcis de l’index du blog |
| `resources/views/pages/posts/⚡index.blade.php` | Liste, filtres et inscription aux nouveautés |
| `resources/views/pages/posts/⚡show.blade.php` | Héros et contenu du détail d’article |

## Vérification et maintenance

La compilation complète des vues se vérifie avec :

```powershell
php artisan view:clear --no-interaction
php artisan view:cache --no-interaction
```

Si une ancre change dans une page, mettre à jour le lien correspondant dans le composant du héros. Garder l’illustration informative secondaire absente sur mobile pour laisser les actions principales immédiatement visibles.

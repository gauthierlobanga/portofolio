# Pages éditoriales : articles, projets et services

## Objectif

Ce guide décrit la structure des pages publiques de détail des articles, projets et services GauDev. Il sert à garder une lecture confortable, une navigation claire vers les informations utiles et une présentation cohérente entre les thèmes clair et sombre.

La direction visuelle s’appuie sur deux principes observés dans les références professionnelles consultées : une page éditoriale expose rapidement sa date, son sujet, son auteur et son temps de lecture, comme les articles de [Stripe Engineering](https://stripe.dev/engineering) ; une interface conserve une hiérarchie visuelle sobre et limite les éléments qui se disputent l’attention, principe décrit dans la [refonte de design de Linear](https://linear.app/now/behind-the-latest-design-refresh). Ces références ont servi de repères, sans reprendre leur identité graphique.

## Sources de contenu et administration

Les vues lisent le contenu localisé des modèles et gardent l’administration dans les ressources Filament existantes :

| Type de page | Vue publique | Ressource Filament | Modèle |
| --- | --- | --- | --- |
| Article | `resources/views/pages/posts/⚡show.blade.php` | `app/Filament/Resources/Posts/PostResource.php` | `App\Models\Post` |
| Projet | `resources/views/pages/projets/show.blade.php` | `app/Filament/Resources/Projects/ProjectResource.php` | `App\Models\Project` |
| Service | `resources/views/pages/services/⚡show.blade.php` | `app/Filament/Resources/Services/ServiceResource.php` | `App\Models\Service` |

Les titres, extraits, contenus, images, catégories, dates, liens, expertises et documents sont alimentés par les données des modèles. Une modification de présentation se fait dans la vue correspondante ; une modification de contenu se fait dans la ressource Filament et les champs du modèle, sans ajouter de texte fictif dans le gabarit.

## Principes de mise en page

### Lecture du contenu

- Le corps d’un article est limité à `72ch` pour éviter des lignes trop longues.
- Les corps de projet et de service sont limités à `76ch` dans leur colonne principale.
- Les contenus riches continuent d’être rendus par `renderLocalizedRichContent()`, afin de préserver leur localisation et le rendu sécurisé existant.
- Les galeries, documents, études de cas, commentaires et contenus associés restent des sections distinctes sous le corps éditorial.

### Panneau latéral

- Les informations de lecture, de projet ou de service restent dans une colonne secondaire sur grand écran.
- Le panneau reste visible pendant la lecture sur grand écran avec `sticky` et reprend le flux normal sur petit écran.
- Les cartes utilisent une bordure discrète, un fond adapté au thème et un rayon `rounded-2xl`. Les ombres fortes ont été retirées pour donner la priorité au texte et aux médias.
- Les métadonnées sont présentées en lignes compactes ; les actions et les contenus optionnels n’apparaissent que lorsque les données existent.
- La carte auteur du blog utilise une disposition horizontale compacte pour réduire la hauteur de la colonne.

## Détail par page

### Article

Le héros présente le sujet, la catégorie, la date, l’auteur, les vues et la durée estimée de lecture. Le bouton « Commencer la lecture » mène directement au corps de l’article. Le panneau latéral fournit les repères de lecture, l’auteur, les documents éventuels, les thématiques, l’inscription à la lettre d’information et les commandes de partage.

Le corps de l’article a une largeur de lecture dédiée. Les liens vers les articles précédent, suivant et similaires restent après le contenu principal.

### Projet

Le héros conserve le statut, le lieu, les dates, les thèmes et les liens vers le site ou le dépôt du projet. La section de contenu rassemble le texte éditorial, l’étude de cas, la galerie et les documents. Le panneau secondaire résume le statut, le lieu, les dates, le nombre de médias et les thèmes techniques.

Les actions d’étoile et d’épinglage restent liées au compte et au fonctionnement existants ; cette amélioration ne modifie pas leur logique métier.

### Service

Le héros expose les appels à l’action de contact et de découverte de l’approche. La colonne de contenu présente ensuite le texte riche, la galerie et les documents disponibles. Le panneau secondaire synthétise le statut, les médias, les documents, la date de mise à jour et les expertises.

## Responsive et thèmes

La grille passe à une seule colonne avant le point de rupture `lg`. Le panneau latéral se retrouve alors après le contenu principal, ce qui garde une lecture linéaire sur téléphone et tablette. Les vues conservent leurs variantes `dark:` sur les fonds, textes, bordures et liens pour éviter les contrastes incohérents.

Pour ajouter une donnée au panneau, utiliser les champs existants du modèle et protéger son rendu par une condition Blade lorsque la valeur peut être vide. Toute nouvelle ligne doit garder un libellé court, une valeur lisible sur mobile et une variante de couleur pour les deux thèmes.

## Vérification après modification

Après un changement de gabarit :

1. Compiler les vues avec `php artisan view:cache --no-interaction`.
2. Vérifier chaque page en thème clair et sombre.
3. Vérifier le passage en une colonne sur mobile et le panneau sticky sur grand écran.
4. Vérifier les contenus facultatifs absents : image, date, tags, documents et liens externes.
5. Pour une modification de comportement, ajouter une couverture ciblée selon les conventions du dépôt.

Cette tranche modifie uniquement la présentation : largeur de lecture, densité des panneaux latéraux et format de la carte auteur. Elle ne change pas les données, les autorisations, les liens externes ni les actions existantes.

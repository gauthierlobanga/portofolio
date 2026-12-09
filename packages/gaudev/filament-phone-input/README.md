# GauDev Filament Phone Input

Champ téléphonique international réutilisable pour les formulaires Filament. Il associe le drapeau et l’indicatif du pays, la recherche de pays, le formatage du numéro et sa validation côté Laravel.

Le package fournit également une colonne de table et une entrée d’infoliste pour présenter les numéros enregistrés avec un format lisible.

## Sommaire

1. [Fonctionnement](#fonctionnement)
2. [Prérequis](#prérequis)
3. [Installation](#installation)
4. [Configuration](#configuration)
5. [Ajouter le champ à un formulaire](#ajouter-le-champ-à-un-formulaire)
6. [Pays et indicatifs](#pays-et-indicatifs)
7. [Formatage et stockage](#formatage-et-stockage)
8. [Validation](#validation)
9. [Recherche, affichage et traductions](#recherche-affichage-et-traductions)
10. [Utiliser les options avancées](#utiliser-les-options-avancées)
11. [Afficher un numéro dans une table ou une infoliste](#afficher-un-numéro-dans-une-table-ou-une-infoliste)
12. [Classes du package](#classes-du-package)
13. [Référence des méthodes du champ](#référence-des-méthodes-du-champ)
14. [Dépannage](#dépannage)

## Fonctionnement

Le champ visible est initialisé avec `intl-tel-input`. Alpine.js relie ensuite la sélection du pays et la valeur saisie à l’état Livewire du formulaire.

Au chargement d’un formulaire, le numéro enregistré est séparé en numéro affiché et pays sélectionné. À la déshydratation, le champ recompose le numéro selon le format demandé. Par défaut, le numéro est enregistré au format international E.164, par exemple `+243812345678`.

Le pays sélectionné est stocké dans un champ d’état frère appelé `phone_country` par défaut. Il contient un code ISO 3166-1 alpha-2, par exemple `CD` pour la République démocratique du Congo.

## Prérequis

- PHP 8.2 ou plus récent.
- Laravel 11, 12 ou 13.
- Filament 5, Livewire et Alpine.js, fournis par les dépendances Filament.
- `propaganistas/laravel-phone` 6.1 ou plus récent.
- L’extension PHP `intl` pour les dépendances Filament et le traitement des libellés localisés.
- Un accès aux ressources JavaScript et CSS d’`intl-tel-input` : par défaut, elles sont chargées depuis jsDelivr.

## Installation

### Dans le dépôt GauDev

Le dépôt racine déclare déjà le package comme dépôt Composer de type `path` :

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "packages/gaudev/filament-phone-input",
            "options": {
                "symlink": false
            }
        }
    ]
}
```

La dépendance est ensuite ajoutée au projet :

```bash
composer require gaudev/filament-phone-input:^1.0
```

Le fournisseur Laravel est découvert automatiquement par Composer. Il charge la configuration, les vues Blade et les traductions du package.

### Dans un autre projet

Si le package est disponible dans un dépôt Composer ou Packagist :

```bash
composer require gaudev/filament-phone-input:^1.0
```

Pour l’utiliser depuis un clone local, ajoute un dépôt `path` dans le `composer.json` du projet. Le chemin est relatif au dossier qui contient ce fichier :

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../gaudev/packages/gaudev/filament-phone-input",
            "options": {
                "symlink": true
            }
        }
    ]
}
```

Puis installe la dépendance avec `composer require gaudev/filament-phone-input:^1.0`.

### Publier la configuration

La configuration fusionnée du package suffit pour commencer. Pour créer un fichier de configuration modifiable dans l’application :

```bash
php artisan vendor:publish --tag=filament-phone-input-config
```

Le fichier publié est `config/filament-phone-input.php`. Après une modification de configuration mise en cache, exécute `php artisan config:clear`.

## Configuration

| Clé | Valeur par défaut | Utilité |
| --- | --- | --- |
| `default_country` | `US` | Pays de repli pour un numéro sans pays connu. Surchargeable par `FILAMENT_PHONE_INPUT_DEFAULT_COUNTRY`. |
| `asset_base_url` | CDN jsDelivr `intl-tel-input@29.5.13/dist` | Racine des ressources `css/intlTelInput.css`, `js/intlTelInput.min.js` et `js/utils.js`. Surchargeable par `FILAMENT_PHONE_INPUT_ASSET_URL`. |
| `load_utils` | `true` | Charge les utilitaires de formatage et validation dans le navigateur. |
| `lookup_country_by_ip` | `false` | Active la détection du pays par une requête IP lorsque le champ n’a pas déjà de pays. |
| `ip_lookup_url` | `https://ipapi.co/json/` | URL appelée pour la détection IP. La réponse doit fournir `country_code`, `countryCode` ou `country`. |
| `remember_country_cookie` | `null` | Nom du cookie facultatif qui mémorise le dernier pays sélectionné. |
| `country_name_locale` | locale Laravel | Langue utilisée pour le nom des pays. |
| `number_display_format` | `NATIONAL` | Format présenté dans le champ. |
| `output_format` | `E164` | Format déshydraté et recommandé pour le stockage. |
| `placeholder_number_policy` | `POLITE` | Politique du placeholder d’exemple fourni par la bibliothèque. |
| `placeholder_number_type` | `MOBILE` | Type de numéro utilisé pour construire le placeholder. |
| `country_selector_mode` | `AUTO` | Présentation de la sélection du pays : automatique, menu, plein écran ou désactivée. |
| `show_flags` | `true` | Affiche les drapeaux. |
| `country_search` | `true` | Active la recherche dans la liste des pays. |
| `separate_dial_code` | `true` | Affiche l’indicatif dans le sélecteur, séparément du texte saisi. |
| `strict_mode` | `true` | Limite la saisie aux caractères et longueurs autorisés par le plugin. |
| `format_as_you_type` | `true` | Formate le numéro pendant la saisie. |
| `ui_translations` | `[]` | Remplacements des libellés de l’interface `intl-tel-input`. |

Exemple `.env` :

```dotenv
FILAMENT_PHONE_INPUT_DEFAULT_COUNTRY=CD
FILAMENT_PHONE_INPUT_ASSET_URL=https://cdn.jsdelivr.net/npm/intl-tel-input@29.5.13/dist
```

Le chargement des ressources du CDN nécessite une connexion réseau côté navigateur. Pour héberger ces ressources localement, copie les fichiers de la distribution `intl-tel-input` vers un dossier public et définis `FILAMENT_PHONE_INPUT_ASSET_URL` sur ce dossier. Les chemins `/css/intlTelInput.css`, `/js/intlTelInput.min.js` et `/js/utils.js` doivent rester disponibles sous cette URL.

## Ajouter le champ à un formulaire

Le composant principal s’importe depuis `Gaudev\FilamentPhoneInput\Forms\Components\PhoneInput`. Une classe courte de compatibilité est également disponible sous `Gaudev\FilamentPhoneInput\Forms\PhoneInput`.

```php
use Filament\Forms\Components\Hidden;
use Gaudev\FilamentPhoneInput\Forms\Components\PhoneInput;
use Gaudev\FilamentPhoneInput\PhoneInputNumberType;

return $schema->components([
    PhoneInput::make('phone')
        ->label('Téléphone / WhatsApp')
        ->countryField('phone_country')
        ->defaultCountry('CD')
        ->outputFormat(PhoneInputNumberType::E164)
        ->required()
        ->validatePhone(),

    Hidden::make('phone_country'),
]);
```

La propriété `phone` contient le numéro. `phone_country` contient le code du pays. Pour enregistrer les deux valeurs, la table doit posséder ces deux colonnes. Exemple de colonnes :

```php
$table->string('phone', 32)->nullable();
$table->char('phone_country', 2)->nullable();
```

Si le pays ne doit pas être conservé en base, garde le champ frère dans l’état du formulaire mais empêche sa déshydratation :

```php
Hidden::make('phone_country')->dehydrated(false),
```

Dans ce cas, le numéro doit contenir son indicatif international pour que le pays puisse être retrouvé au prochain chargement.

Les règles Filament ordinaires, comme `required()`, `nullable()`, `label()`, `helperText()`, `disabled()` et `readOnly()`, restent disponibles.

## Pays et indicatifs

Par défaut, le pays utilisé est celui défini dans la configuration. La méthode `defaultCountry()` le surcharge pour ce champ. `initialCountry()` fournit la valeur initiale directement à `intl-tel-input` et prend la priorité sur `defaultCountry()`.

```php
PhoneInput::make('phone')
    ->defaultCountry('CD')
    ->countryField('phone_country');
```

Les codes de pays sont normalisés en majuscules côté PHP et convertis en minuscules pour les options JavaScript.

Restreindre la liste à certains pays :

```php
PhoneInput::make('phone')
    ->onlyCountries(['CD', 'FR', 'BE']);
```

`country()` et `countries()` sont des alias de `onlyCountries()`. Les pays exclus peuvent être indiqués avec `excludedCountries()` ou `excludeCountries()`. L’ordre prioritaire se règle avec `countryOrder()` ou son alias `preferredCountries()`.

Les listes acceptent un tableau, une chaîne séparée par des virgules ou une `Closure` :

```php
->onlyCountries(fn (): array => ['CD', 'FR'])
->excludedCountries('US,CA')
->countryOrder(['CD', 'FR', 'BE'])
```

Pour une forme de formulaire imbriquée, le champ du pays est par défaut un frère du champ téléphone. Tu peux définir son nom ou son chemin explicitement :

```php
->countryField('country_code')
->countryStatePath('country_code')
```

`countryStatePath($path, isAbsolute: true)` utilise le chemin tel quel. Sans `true`, le chemin est interprété comme un nom de champ frère.

## Formatage et stockage

Le format de stockage et le format visuel sont réglés indépendamment.

| Format | Exemple indicatif | Usage |
| --- | --- | --- |
| `PhoneInputNumberType::E164` | `+243812345678` | Stockage et échanges entre systèmes. C’est le format par défaut. |
| `PhoneInputNumberType::INTERNATIONAL` | `+243 812 345 678` | Affichage avec indicatif. |
| `PhoneInputNumberType::NATIONAL` | `0812 345 678` | Affichage selon le pays sélectionné. |
| `PhoneInputNumberType::RFC3966` | `tel:+243-812-345-678` | Liens et intégrations conformes à RFC 3966. |

```php
PhoneInput::make('phone')
    ->outputFormat(PhoneInputNumberType::E164)
    ->displayFormat(PhoneInputNumberType::NATIONAL);
```

Les méthodes `formatAs()`, `numberFormat()`, `inputFormat()` et `inputNumberFormat()` sont des alias de `outputFormat()`. `numberDisplayFormat()` et `displayNumberFormat()` sont des alias de `displayFormat()`.

Le format visuel est transmis à `intl-tel-input`, qui prend en charge `E164`, `INTERNATIONAL` et `NATIONAL`. Si `RFC3966` est choisi pour l’affichage, la bibliothèque affiche la représentation `INTERNATIONAL` ; `RFC3966` reste pris en charge comme format de sortie stocké.

Le champ formate le numéro selon le pays choisi à la saisie et affiche les numéros existants sous une forme adaptée lorsque le formulaire est hydraté. `formatOnDisplay(false)` désactive le formatage initial. `focusNumberFormat()` peut appliquer un format spécifique lorsque le champ reçoit le focus ; le format habituel est restauré à la perte du focus.

## Validation

La règle personnalisée est activée avec `validatePhone()`. `onlyCountries()` et `excludedCountries()` s’appliquent également à cette validation.

```php
PhoneInput::make('phone')
    ->required()
    ->validatePhone()
    ->onlyCountries(['CD', 'FR'])
    ->type(\libphonenumber\PhoneNumberType::MOBILE);
```

La règle ne rejette pas une valeur vide à elle seule. Utilise `required()` ou `nullable()` pour définir le caractère obligatoire du champ.

Limiter la validation à un pays, un type ou les deux :

```php
PhoneInput::make('phone')
    ->validateFor('CD', \libphonenumber\PhoneNumberType::MOBILE);

PhoneInput::make('phone')
    ->validateFor(['CD', 'FR'], ['MOBILE', 'FIXED_LINE']);
```

`validateFor()` utilise `AUTO` par défaut, c’est-à-dire le pays sélectionné. `type()` et `validationNumberTypes()` définissent les types de numéros acceptés. `lenient()` active le mode de validation moins strict. `validatePhone(false)` désactive la règle du package sans supprimer les règles Laravel existantes.

## Recherche, affichage et traductions

La recherche des pays est activée par défaut. Elle se règle avec `searchable()` ou `countrySearch()`. Les drapeaux et l’affichage séparé de l’indicatif se règlent avec `showFlags()` et `separateDialCode()` ; `showSelectedDialCode()` est l’alias de cette dernière.

Les modes de sélection sont `AUTO`, `DROPDOWN`, `FULLSCREEN` et `OFF` :

```php
PhoneInput::make('phone')
    ->countrySelectorMode('DROPDOWN')
    ->countrySearch()
    ->showFlags()
    ->separateDialCode();
```

`useFullscreenPopup()` bascule entre `FULLSCREEN` et `DROPDOWN`. `disableCountrySelector()` et `disallowDropdown()` désactivent la sélection. `allowDropdown(false)` la désactive également.

`locale()` définit à la fois la langue du composant et celle des noms de pays. `countryNameLocale()` ne règle que la langue des noms. `uiTranslations()` remplace des textes de l’interface ; `i18n()` est son alias. Les deux acceptent un tableau ou une `Closure`.

Le placeholder de numéro est traduit par `resources/lang/{locale}/phone.php`. Tu peux le remplacer avec `placeholder()`. La politique et le type du numéro d’exemple se règlent avec `placeholderNumberPolicy()` et `placeholderNumberType()` ; `autoPlaceholder()` est l’alias de `placeholderNumberPolicy()`.

`customPlaceholder()` accepte une expression JavaScript brute (`Filament\Support\RawJs`) ou une `Closure` utilisable par le composant. Une chaîne passée à cette méthode est considérée comme une expression JavaScript, et non comme du texte littéral.

## Utiliser les options avancées

### Détection du pays par adresse IP

La détection par IP est désactivée par défaut. Pour l’activer dans le navigateur :

```php
PhoneInput::make('phone')
    ->lookupCountryByIp(true, 'https://ipapi.co/json/');
```

Le point d’accès doit accepter les requêtes du navigateur et renvoyer le code du pays dans `country_code`, `countryCode` ou `country`. Cette option transmet l’adresse IP du visiteur au fournisseur choisi ; informe tes utilisateurs et vérifie la configuration de confidentialité du service.

Tu peux aussi fournir une résolution côté serveur :

```php
PhoneInput::make('phone')
    ->ipLookupCallback(fn (): string => auth()->user()?->country ?? 'CD');
```

`ipLookup()`, `enableIpLookup()`, `disableLookup()` et `disableIpLookup()` sont des raccourcis pour contrôler cette fonction.

### Mémoriser le pays

```php
PhoneInput::make('phone')
    ->rememberCountryInCookie('preferred_phone_country');
```

`cookieName()` est un alias. `cookie()` accepte `true` pour utiliser le nom `phone_country`, un nom personnalisé ou `false` pour désactiver le cookie. Le cookie dure 30 jours et utilise `SameSite=Lax` ; il reçoit l’attribut `Secure` en HTTPS.

### Autres options du plugin JavaScript

```php
PhoneInput::make('phone')
    ->strictMode()
    ->formatAsYouType()
    ->matchDropdownWidth()
    ->containerClass('my-phone-field')
    ->dropdownContainer('body')
    ->customOptions([
        'autoPlaceholder' => 'aggressive',
    ]);
```

`containerClass()` ajoute une classe au wrapper du composant ; `customContainer()` est son alias. `dropdownContainer()` place le menu sous le sélecteur CSS fourni ; `dropdownParent()` est son alias. `fullscreenContainer()` définit le parent du mode plein écran.

`customOptions()` transmet des options supplémentaires à `intl-tel-input`. Elles sont fusionnées après les options du composant et peuvent donc remplacer une option calculée par celui-ci. `allowNumberExtensions()` et `allowPhonewords()` sont également disponibles ; leur activation désactive le mode strict, qui bloquerait ces saisies.

## Afficher un numéro dans une table ou une infoliste

### Colonne Filament

```php
use Gaudev\FilamentPhoneInput\Tables\Columns\PhoneColumn;
use Gaudev\FilamentPhoneInput\PhoneInputNumberType;

PhoneColumn::make('phone')
    ->label('Téléphone')
    ->countryStatePath('phone_country')
    ->displayFormat(PhoneInputNumberType::INTERNATIONAL);
```

Le format par défaut de la colonne est `INTERNATIONAL`. `countryColumn()` est un alias de `countryStatePath()`.

### Entrée d’infoliste

```php
use Gaudev\FilamentPhoneInput\Infolists\Components\PhoneEntry;

PhoneEntry::make('phone')
    ->label('Téléphone')
    ->countryStatePath('phone_country');
```

L’entrée affiche par défaut le format `INTERNATIONAL`. `countryColumn()` est également disponible comme alias.

Pour les deux composants, le pays est facultatif si le numéro contient un indicatif international ou si `propaganistas/laravel-phone` peut déduire le pays. Utilise `countryStatePath()` lorsque le pays est conservé séparément.

## Classes du package

| Classe | Namespace | Rôle |
| --- | --- | --- |
| `PhoneInputServiceProvider` | `Gaudev\FilamentPhoneInput` | Fusionne la configuration et enregistre les vues, traductions et commande de publication de configuration. |
| `Forms\Components\PhoneInput` | `Gaudev\FilamentPhoneInput` | Champ Filament principal. Configure `intl-tel-input`, relie Livewire, prépare et déshydrate le numéro, puis active la validation. |
| `Forms\PhoneInput` | `Gaudev\FilamentPhoneInput` | Classe raccourcie qui hérite du champ principal. |
| `PhoneInputNumberType` | `Gaudev\FilamentPhoneInput` | Enum des quatre formats de numéro pris en charge. |
| `Support\PhoneNumberFormatter` | `Gaudev\FilamentPhoneInput` | Normalise un code pays, sépare un numéro en pays et format national, et produit le format de sortie choisi. |
| `Rules\PhoneNumberRule` | `Gaudev\FilamentPhoneInput` | Règle Laravel qui valide le numéro par rapport au pays, aux exclusions et au type. |
| `Tables\Columns\PhoneColumn` | `Gaudev\FilamentPhoneInput` | Colonne de compatibilité qui hérite de `Tables\Columns\PhoneColumn`. |
| `Tables\Columns\PhoneColumn` | `Gaudev\FilamentPhoneInput` | Colonne Filament qui formate la valeur pour l’affichage. |
| `Infolists\PhoneEntry` | `Gaudev\FilamentPhoneInput` | Classe raccourcie qui hérite de `Infolists\Components\PhoneEntry`. |
| `Infolists\Components\PhoneEntry` | `Gaudev\FilamentPhoneInput` | Entrée d’infoliste qui formate la valeur pour l’affichage. |

La vue `resources/views/components/phone-input.blade.php` contient la structure Filament et le pont Alpine/Livewire. Elle maintient le DOM généré par la bibliothèque à l’abri des morphs Livewire, synchronise le pays avec l’état du formulaire et adapte le tooltip du sélecteur au thème Filament courant.

La règle `PhoneNumberRule` laisse passer une valeur vide pour que `required()` et `nullable()` restent sous le contrôle des règles Laravel. Pour l’utiliser directement en dehors du champ :

```php
use Gaudev\FilamentPhoneInput\Rules\PhoneNumberRule;

'phone' => [new PhoneNumberRule(
    countryStatePath: 'phone_country',
    countries: ['CD', 'FR'],
    excludedCountries: [],
    types: ['MOBILE'],
)],
```

Les traductions fournies se trouvent dans `resources/lang/en` et `resources/lang/fr` : `phone.placeholder` pour l’indication de saisie et `validation.phone` pour l’erreur de numéro invalide.

## Référence des méthodes du champ

La plupart des options du champ acceptent une valeur fixe ou une `Closure`, conformément aux conventions Filament.

### Pays et état

| Méthode | Utilité |
| --- | --- |
| `countryField($name)` | Nom du champ pays frère ; valeur par défaut : `phone_country`. |
| `countryStatePath($path, $isAbsolute = false)` | Chemin d’état du pays ; chemin frère par défaut, chemin complet si absolu. |
| `defaultCountry($country)` | Pays de repli. |
| `initialCountry($country)` | Pays initial transmis à `intl-tel-input`, prioritaire sur le pays par défaut. |
| `lookupCountryByIp($enabled, $url)` | Active la détection IP côté navigateur et définit son URL. |
| `ipLookup($enabled, $url)` | Alias flexible de détection IP ; accepte aussi une `Closure` serveur. |
| `ipLookupCallback($callback)` | Détermine le pays initial avec une fonction côté serveur. |
| `enableIpLookup($enabled)`, `disableLookup()`, `disableIpLookup($condition)` | Raccourcis de contrôle de la détection IP. |
| `rememberCountryInCookie($name)`, `cookieName($name)`, `cookie($name)` | Mémorise ou désactive le pays dans un cookie. |

### Liste des pays

| Méthode | Utilité |
| --- | --- |
| `onlyCountries($countries)` | Liste de pays autorisés à sélectionner ; filtre aussi la validation du champ. |
| `country($countries)`, `countries($countries)` | Alias de `onlyCountries()`. |
| `excludedCountries($countries)` | Pays masqués ou rejetés par la validation. |
| `excludeCountries($countries)` | Alias de `excludedCountries()`. |
| `countryOrder($countries)` | Ordre prioritaire d’affichage. |
| `preferredCountries($countries)` | Alias de `countryOrder()`. |
| `countryNameLocale($locale)` | Langue des noms de pays. |
| `locale($locale)` | Langue générale et langue des noms de pays. |

### Validation

| Méthode | Utilité |
| --- | --- |
| `validatePhone($enabled = true)` | Active la règle de numéro du package. |
| `validateFor($country = 'AUTO', $type = null, $lenient = false)` | Règle le pays et le type autorisés, et le niveau de tolérance. |
| `type($types)` | Définit les types acceptés. |
| `validationNumberTypes($types)` | Alias de `type()`. |
| `lenient($enabled = true)` | Active une validation moins stricte. |

### Format et placeholder

| Méthode | Utilité |
| --- | --- |
| `outputFormat($format)` | Format enregistré lors de la déshydratation. |
| `formatAs()`, `numberFormat()`, `inputFormat()`, `inputNumberFormat()` | Alias de `outputFormat()`. |
| `displayFormat($format)` | Format montré à l’utilisateur. |
| `numberDisplayFormat()`, `displayNumberFormat()` | Alias de `displayFormat()`. |
| `formatOnDisplay($enabled)` | Contrôle le formatage lors de l’hydratation. |
| `focusNumberFormat($format)` | Format temporaire appliqué au focus. |
| `placeholder($text)` | Placeholder personnalisé du champ. |
| `placeholderNumberPolicy($policy)`, `autoPlaceholder($policy)` | Politique du placeholder d’exemple. |
| `placeholderNumberType($type)` | Type du numéro utilisé pour l’exemple. |
| `customPlaceholder($expression)` | Expression JavaScript ou `Closure` pour le placeholder. |

### Interface et options avancées

| Méthode | Utilité |
| --- | --- |
| `countrySelectorMode($mode)` | Mode `AUTO`, `DROPDOWN`, `FULLSCREEN` ou `OFF`. |
| `disableCountrySelector($condition)`, `disallowDropdown()` | Désactive le sélecteur du pays. |
| `allowDropdown($condition)` | Active ou désactive le menu pays. |
| `useFullscreenPopup($condition)` | Active le plein écran mobile ou le menu déroulant. |
| `showFlags($condition)` | Affiche ou cache les drapeaux. |
| `searchable($condition)`, `countrySearch($condition)` | Active ou désactive la recherche de pays. |
| `separateDialCode($condition)`, `showSelectedDialCode($condition)` | Affiche l’indicatif dans le bouton pays. |
| `strictMode($condition)` | Active ou désactive les restrictions strictes de saisie. |
| `formatAsYouType($condition)`, `autoFormat($condition)` | Formate le numéro pendant la saisie. |
| `matchDropdownWidth($condition)`, `fixDropdownWidth($condition)` | Fait correspondre la largeur du menu au champ. |
| `uiTranslations($translations)`, `i18n($translations)` | Remplace les chaînes de l’interface. |
| `customOptions($options)` | Passe des options avancées à `intl-tel-input`. |
| `containerClass($class)`, `customContainer($class)` | Ajoute une classe CSS au composant. |
| `dropdownContainer($selector)`, `dropdownParent($selector)` | Choisit le parent DOM du menu. |
| `fullscreenContainer($selector)` | Choisit le parent DOM du plein écran. |
| `allowNumberExtensions($condition)` | Accepte les extensions ; désactive le mode strict. |
| `allowPhonewords($condition)` | Accepte les lettres de numéro ; désactive le mode strict. |

## Dépannage

### Le champ s’affiche sans drapeau ou sans formatage

Vérifie que `asset_base_url` est accessible depuis le navigateur et que les fichiers `intlTelInput.css`, `intlTelInput.min.js` et `utils.js` sont servis sans erreur. Sur un réseau qui bloque les CDN, héberge les ressources localement et règle `FILAMENT_PHONE_INPUT_ASSET_URL`.

### Le menu est coupé par un conteneur qui défile

Place le menu dans un parent extérieur, par exemple `->dropdownContainer('body')`. Assure-toi que le sélecteur correspond à un élément présent au moment où Filament initialise le champ.

### Le pays ne se conserve pas après l’enregistrement

Vérifie le nom de `countryField()` ou le chemin `countryStatePath()`. Si le pays doit être enregistré, la colonne correspondante doit exister et le modèle doit accepter cet attribut. Si seule la valeur E.164 est conservée, le pays peut être re-déduit du numéro lors du prochain chargement.

### Le numéro n’est pas obligatoire

La règle de téléphone vérifie une valeur lorsqu’elle est présente, mais ne rend pas le champ obligatoire. Ajoute `required()` si le numéro est requis.

## Licence

Ce package est distribué sous licence MIT.

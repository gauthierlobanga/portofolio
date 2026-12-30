# Inscriptions et références de paiement des formations

Cette note décrit le paiement d’une inscription à une formation et la protection qui empêche de réutiliser une même référence de transaction pour plusieurs inscriptions.

## Parcours concerné

Le formulaire de paiement est géré par le composant Volt `resources/views/pages/⚡billing.blade.php`, sur la page **Paiements & Factures** (`/dashboard/paiements`). L’action `submitUnifiedPayment()` valide le mode et les coordonnées de paiement, puis met à jour l’inscription dans une transaction SQL. La référence est demandée pour les paiements Mobile Money et virement; Stripe et un coupon qui ramène le montant à zéro n’exigent pas de référence manuelle.

La règle d’unicité porte sur les inscriptions aux formations (`FormationRegistration`). Les achats individuels de modules utilisent un autre modèle et ne sont pas inclus dans cette contrainte.

## Achat d’un module dans une formation gratuite

Lorsqu’une formation reste gratuite au niveau global mais qu’un module possède `is_paid=true` et un prix positif, l’accès à ce module passe par `FormationModulePurchase`. L’utilisateur doit d’abord avoir une inscription approuvée et un paiement global gratuit valide pour la formation.

Depuis la page publique ou l’espace d’apprentissage, le bouton d’achat ouvre `showModulePurchaseModal`. Après acceptation des conditions, la demande vérifie les prérequis, conserve le montant et la devise du module, crée un achat `pending`, puis redirige l’apprenant vers **Paiements & Factures**. Il choisit Mobile Money, virement bancaire ou Stripe si Stripe est configuré. Une référence est demandée pour Mobile Money et virement, mais pas pour Stripe ni pour un coupon qui ramène le montant à zéro. Les paiements manuels notifient l’apprenant et l’équipe administrative et restent en attente de validation ; Stripe confirmé ou un coupon de 100 % peut régler l’achat automatiquement. Après paiement, `Formation::canAccessModuleContent()` autorise l’accès au contenu du module.

Le champ `payment_instructions` de la formation n’est pas nécessaire pour acheter un module : les moyens et les instructions de paiement sont gérés par le checkout commun.

## Normalisation de la référence

Avant comparaison et enregistrement, `FormationRegistration::normalizePaymentReference()` retire les espaces en début et fin, transforme une valeur vide en `null` et convertit les caractères en majuscules. Ainsi, `mp261205.9981`, ` MP261205.9981 ` et `MP261205.9981` représentent la même référence.

`FormationRegistration::paymentReferenceFingerprint()` calcule un SHA-256 de cette valeur normalisée. Le modèle renseigne automatiquement `payment_reference_fingerprint` lorsqu’un enregistrement modifie `payment_reference`. Le texte original normalisé reste stocké dans `payment_reference` pour l’examen par l’équipe financière.

## Contrôle avant et pendant l’enregistrement

`FormationRegistration::paymentReferenceIsUsed()` vérifie la référence dans toutes les inscriptions, y compris celles qui ont été supprimées logiquement (`withTrashed()`). Lors de la modification d’un paiement existant, l’identifiant de cette inscription est exclu; cela autorise son propriétaire à corriger ou représenter sa propre référence sans fausse alerte.

La page de paiement effectue ce contrôle pendant la validation Livewire et affiche une erreur sur le champ si la référence est déjà prise. Cette première vérification donne un retour rapide, mais deux paiements simultanés pourraient tous deux passer la validation avant l’écriture. L’index SQL unique `formation_registrations_payment_reference_fingerprint_unique` constitue donc la protection finale contre cette course. L’exception de contrainte est convertie en la même erreur de validation, au lieu d’un écran 500.

## Migration et références déjà présentes

La migration `2026_12_12_091330_add_unique_payment_reference_fingerprint_to_formation_registrations_table` ajoute le fingerprint nullable, calcule les empreintes non ambiguës puis crée l’index unique.

Avant le déploiement, si plusieurs inscriptions historiques ont la même référence après normalisation, la migration laisse leur fingerprint à `null` pour ne supprimer ni modifier les paiements existants. Elles restent toutefois réservées : `paymentReferenceIsUsed()` compare aussi directement la référence historique avec `LOWER(TRIM(payment_reference))`, ce qui bloque toute nouvelle utilisation de ces valeurs. Les empreintes nulles sont permises en plusieurs exemplaires par MySQL, tandis que toute nouvelle référence non vide reçoit son empreinte avant sauvegarde.

Appliquer et vérifier la migration dans la base réellement utilisée par l’application :

```powershell
php artisan migrate --no-interaction
php artisan migrate:status --no-interaction
```

La table `formation_registrations` doit contenir la colonne `payment_reference_fingerprint` et l’index unique `formation_registrations_payment_reference_fingerprint_unique`.

## Fichiers et responsabilités

| Fichier | Responsabilité |
| --- | --- |
| `app/Models/FormationRegistration.php` | Normalisation, empreinte SHA-256, contrôle des références déjà utilisées et mise à jour automatique du fingerprint |
| `resources/views/pages/⚡billing.blade.php` | Validation Livewire, exclusion de l’inscription en cours, transaction et conversion d’une collision SQL en erreur de formulaire |
| `database/migrations/2026_12_12_091330_add_unique_payment_reference_fingerprint_to_formation_registrations_table.php` | Ajout du champ, traitement prudent des anciennes valeurs et index unique |

## Dépannage

Si le formulaire affiche « Cette référence de transaction a déjà été utilisée pour une autre inscription », choisir une référence de transaction distincte et vérifier le reçu du fournisseur de paiement. Si une erreur SQL mentionne `formation_registrations_payment_reference_fingerprint_unique`, vérifier que le code du modèle renseigne le fingerprint et que cette migration a été appliquée dans la même base que celle du serveur web. Ne pas retirer l’index unique : le contrôle de formulaire seul ne protège pas les paiements simultanés.

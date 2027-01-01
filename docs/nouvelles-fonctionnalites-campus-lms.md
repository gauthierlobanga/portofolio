# Fonctionnalités Campus, LMS et conversation GauDev

## Public

Ce guide décrit les fonctionnalités ajoutées à la plateforme GauDev pour les apprenants, formateurs, responsables, administrateurs, employeurs et visiteurs. Il explique où les utiliser, dans quel ordre, quelles données sont enregistrées et quelles intégrations externes restent à configurer.

## 1. Parcours d’apprentissage

### Chapitres et leçons

Les formations utilisent maintenant une structure en trois niveaux :

1. formation;
2. chapitre;
3. leçon.

Les chapitres sont enregistrés dans `formation_chapters`. Chaque chapitre peut être rattaché à une formation ou à un module. Les leçons sont enregistrées dans `formation_lessons` et peuvent contenir :

- un titre;
- un résumé;
- du contenu riche;
- une URL vidéo;
- une durée;
- une transcription;
- des sous-titres;
- des liens de téléchargement;
- une option de contenu gratuit à la prévisualisation;
- un état publié ou suspendu.

Pour créer un chapitre :

1. Ouvrir Filament.
2. Ouvrir **Formations**, puis sélectionner la formation.
3. Ajouter ou modifier les données de chapitre dans l’interface administrée.
4. Affecter le chapitre à toute la formation ou à un module précis.
5. Définir son ordre de présentation.
6. Le publier après vérification.

Pour ajouter une leçon :

1. Choisir le chapitre concerné.
2. Saisir son titre et son slug.
3. Ajouter le résumé affiché dans la liste.
4. Ajouter le contenu riche ou la vidéo.
5. Indiquer la durée en secondes lorsque possible.
6. Ajouter un fichier de transcription ou de sous-titres si disponible.
7. Définir les liens de téléchargement autorisés.
8. Activer la prévisualisation uniquement pour une leçon volontairement gratuite.
9. Publier la leçon.

Dans l’espace d’apprentissage, les apprenants voient les chapitres rattachés à leur module et peuvent ouvrir une leçon avec un clic.

### Progression vidéo

La position du lecteur est enregistrée dans `formation_lesson_progress`.

Le système conserve :

- la durée du média;
- la position exacte en secondes;
- le pourcentage de progression;
- la date de début;
- la dernière consultation;
- la date de fin lorsque environ 90 % du média est atteint.

Pour l’apprenant :

1. Ouvrir une formation autorisée.
2. Choisir un module.
3. Ouvrir une leçon.
4. Lire la vidéo.
5. Fermer la page ou changer de leçon.
6. Revenir sur la leçon : la position est restaurée.

Un changement de position inférieur à la durée enregistrée ne termine pas la leçon. Une progression d’au moins 90 % est considérée comme terminée.

### Signets et notes

Les signets sont conservés dans `formation_lesson_bookmarks`.

Depuis une leçon :

1. Lire la vidéo jusqu’au passage utile.
2. Cliquer sur l’action **Ajouter un signet**.
3. Utiliser le repère affiché au format `MM:SS`.
4. Le système restaure la position du média depuis ce repère.
5. Un autre clic sur le même repère supprime le signet.

Les notes personnelles restent liées au module ou à l’utilisateur. Elles ne sont pas visibles aux autres apprenants sauf dans les espaces explicitement configurés comme partagés.

Pour exporter les notes :

1. Ouvrir les ressources ou la zone de notes.
2. Conserver les notes personnelles dans l’application.
3. Utiliser l’export prévu par votre instance ou une sauvegarde administrateur.

L’export PDF/CSV des notes n’est pas encore proposé comme bouton public. La donnée est conservée dans la base et peut être ajoutée à un export administrateur.

### Progression réelle

La progression principale du module reste calculée à partir des modules validés. La progression granulaire est calculée à partir des leçons. Les deux niveaux sont complémentaires :

- progression du module : jalons pédagogiques;
- progression de leçon : lecture, signets et reprise;
- progression globale : moyenne des modules terminés;
- progression financière ou enregistrée : accès réel à la formation.

### Prévisualisation et achat

Une leçon marquée `is_preview` doit être utilisée pour le contenu visible avant inscription. Une leçon non publiée reste inaccessible. La fiche publique doit afficher :

- les objectifs;
- les prérequis;
- la certification visée;
- les conditions d’obtention;
- le format de formation;
- la durée;
- les places disponibles;
- le prix ou l’accès gratuit.

Étapes recommandées pour publier une formation :

1. Vérifier les informations d’accès.
2. Définir les modules.
3. Définir les prérequis.
4. Créer les chapitres et leçons.
5. Marquer une leçon comme aperçu.
6. Vérifier les évaluations et projets.
7. Publier la formation.
8. Tester l’accès avec un apprenant non inscrit, puis avec un apprenant inscrit.

## 2. PWA mobile

Le fichier `public/manifest.webmanifest` configure l’application installable.

Fonctionnalités disponibles :

- ajout à l’écran d’accueil;
- lancement plein écran;
- couleurs GauDev;
- raccourcis vers les formations et Campus;
- service worker;
- page hors ligne;
- mise en cache des assets publics;
- reprise réseau pour certaines opérations locales.

Sur Android ou Chrome :

1. Ouvrir GauDev sur HTTPS.
2. Ouvrir le menu du navigateur.
3. Choisir **Ajouter à l’écran d’accueil** ou **Installer l’application**.
4. Confirmer l’installation.
5. Ouvrir GauDev depuis l’écran d’accueil.

Sur iOS :

1. Ouvrir GauDev dans Safari.
2. Appuyer sur Partager.
3. Choisir **Sur l’écran d’accueil**.
4. Confirmer.

Le mode hors ligne ne télécharge pas automatiquement toutes les vidéos. Pour l’instant, les assets statiques et la page hors ligne sont mis en cache. Les vidéos, PDF et contenus privés doivent être rendus disponibles explicitement après génération d’un téléchargement officiel.

Fonctionnalités PWA actives :

- icônes 192 × 192, 512 × 512 et maskable;
- bannière d’installation Android avec `beforeinstallprompt`;
- instruction d’installation manuelle sur iOS/Safari;
- bannière de mise à jour après installation d’un nouveau service worker;
- message de reconnexion/hors ligne;
- cache séparé pour les assets statiques;
- exclusion des pages `/dashboard`, `/admin`, `/livewire`, `/api`, `/assessments` et `/paiements`;
- page hors ligne;
- gestion des notifications `push` et clic sur notification;
- reprise automatique des messages Campus conservés dans la file locale.

Le contenu pédagogique privé n’est jamais ajouté au cache navigation par défaut. Un téléchargement hors ligne doit être créé par une action autorisée et une politique explicite de conservation.

Les mises à jour du service worker doivent être déployées après un changement majeur. Le navigateur vérifie ensuite `sw.js` et rafraîchit son cache.

## 3. Cohortes

Les cohortes sont gérées par `CampusCohort` et `CampusCohortMember`.

Une cohorte contient :

- un nom;
- une année académique;
- un semestre;
- une description;
- des dates;
- un état;
- un groupe Campus optionnel;
- des responsables;
- des apprenants.

### Pour un formateur ou responsable

1. Ouvrir `/dashboard/campus`.
2. Sélectionner l’onglet **Cohortes**.
3. Saisir le nom de la promotion.
4. Saisir l’année académique.
5. Saisir le semestre.
6. Cliquer sur **Créer**.
7. Le système ajoute le créateur comme responsable actif.
8. Ajouter les apprenants depuis la gestion liée à la cohorte.

Les rôles disponibles dans `campus_cohort_members` sont `learner` et `responsible`.

Les états possibles sont `draft`, `active`, `completed` ou `archived`. Ils doivent être appliqués comme une décision métier, pas seulement comme une couleur d’interface.

## 4. Sessions académiques

Les sessions sont enregistrées dans `campus_academic_sessions`.

Une session peut représenter :

- un cours;
- un atelier;
- une soutenance;
- un examen;
- une réunion;
- une séance de tutorat.

Elle peut être en présentiel, en ligne ou hybride.

### Planifier une session

1. Ouvrir `/dashboard/campus`.
2. Sélectionner **Sessions**.
3. Vérifier qu’une cohorte existe.
4. Saisir le titre.
5. Saisir le lieu.
6. Saisir la date de début.
7. Saisir la date de fin.
8. Ajouter un lien de visioconférence si nécessaire.
9. Cliquer sur **Planifier**.
10. Les membres actifs de la cohorte reçoivent une ligne de présence enregistrée.

### Utiliser une présence

Le modèle `CampusAcademicAttendance` conserve :

- le statut;
- l’heure d’enregistrement;
- la méthode de présence;
- la justification;
- la date de justification.

Les statuts sont :

- `registered`;
- `present`;
- `absent`;
- `late`;
- `excused`.

Pour marquer une présence :

1. Ouvrir la session concernée.
2. Vérifier l’identité de l’apprenant.
3. Choisir `present`, `late`, `absent` ou `excused`.
4. Ajouter une justification en cas d’absence ou de retard.
5. Verrouiller les présences après la session si nécessaire.

Les appels QR, le check-in géographique et la détection automatique d’absence sont des fondations prévues par le schéma ou à finaliser dans les écrans. Ils ne doivent pas être présentés comme actifs tant qu’un workflow serveur dédié n’a pas été ajouté.

## 5. Rendez-vous avec formateurs

Les rendez-vous utilisent `CampusMeeting`.

Fonctionnalités disponibles :

- demande de rendez-vous;
- choix en ligne, présentiel ou hybride;
- confirmation par formateur;
- lien de visioconférence;
- annulation;
- calendrier Google;
- calendrier Microsoft Outlook;
- compte rendu;
- décisions;
- tâches.

### Demander un rendez-vous

1. Ouvrir `/dashboard/campus`.
2. Sélectionner **Soutien et rendez-vous**.
3. Choisir un formateur.
4. Saisir le motif.
5. Choisir le format.
6. Choisir une date future.
7. Ajouter un message facultatif.
8. Envoyer la demande.

Le système vérifie les plages déjà occupées avant d’accepter la demande. Une demande demandée ou confirmée bloque normalement le créneau pendant une heure par défaut.

### Confirmer ou terminer un rendez-vous

Dans le tableau de bord formateur :

1. Sélectionner l’apprenant.
2. Sélectionner le rendez-vous.
3. Corriger l’horaire si nécessaire.
4. Ajouter le lien de visioconférence.
5. Confirmer le rendez-vous.
6. Après l’échéance, le marquer terminé.
7. Ajouter une note formateur.

Le rendez-vous ne peut pas être annulé après son passage. Il ne peut pas être confirmé dans le passé.

### Ajouter un compte rendu

Les tables `campus_meeting_minutes` et `campus_meeting_tasks` enregistrent :

- le résumé;
- les décisions;
- les prochaines étapes;
- les responsables;
- les échéances;
- l’état de la tâche.

Étapes recommandées :

1. Terminer la séance.
2. Ajouter le compte rendu.
3. Ajouter chaque décision.
4. Assigner les tâches.
5. Définir une échéance.
6. Publier le compte rendu lorsque les parties peuvent le consulter.

## 6. Formation de leçons et évaluation

### Pour l’apprenant

1. Ouvrir une formation inscrite.
2. Cliquer sur **Apprendre**.
3. Sélectionner un module autorisé.
4. Lire les objectifs.
5. Ouvrir les chapitres et leçons.
6. Lire ou regarder le contenu.
7. Ajouter une note personnelle.
8. Ajouter un signet.
9. Remettre un projet.
10. Réaliser les évaluations.
11. Consulter les résultats.

Un prérequis bloque automatiquement le module suivant tant que le module précédent n’est pas validé.

### Pour le formateur

1. Configurer les modules.
2. Définir les prérequis.
3. Lier les compétences.
4. Configurer les objectifs.
5. Ajouter les vidéos.
6. Ajouter les projets.
7. Configurer les évaluations.
8. Publier uniquement lorsque l’accès est vérifié.

## 7. Évaluations professionnelles

La table `assessments` contient maintenant les options suivantes :

- questions randomisées;
- mode sécurisé;
- adaptation;
- retour arrière;
- temps par question;
- taille du pool;
- mode de feedback.

Les questions peuvent contenir :

- une compétence;
- une difficulté;
- un objectif;
- un poids.

### Configurer une évaluation

1. Ouvrir Filament.
2. Aller dans **Évaluations**.
3. Sélectionner la formation ou le module.
4. Définir le titre.
5. Définir la durée.
6. Définir l’ouverture.
7. Définir la clôture.
8. Définir le seuil de réussite.
9. Définir le nombre de tentatives.
10. Activer la randomisation si nécessaire.
11. Activer le mode sécurisé si la formation doit limiter les changements d’onglet.
12. Définir un pool de questions.
13. Ajouter les questions.

### Types de questions

- choix unique;
- choix multiples;
- texte rédigé;
- éditeur de code;
- justification facultative;
- justification obligatoire.

### Passation

L’apprenant :

1. Ouvre l’évaluation autorisée.
2. Lit les consignes.
3. Répond aux questions dans l’ordre.
4. Sauvegarde automatiquement ses réponses.
5. Confirme la soumission.
6. Consulte son score.
7. Consulte le feedback publié.

Si une tentative est abandonnée ou expirée, la finalisation serveur reprend les réponses enregistrées. Le mode sécurisé peut détecter le masquage de page, mais ne constitue pas une surveillance inviolable sur tous les terminaux.

## 8. Banques de questions

`LearningQuestionBank` et `LearningQuestionBankItem` permettent de préparer plusieurs questions par compétence.

Pour utiliser une banque :

1. Créer une banque dans une formation.
2. Affecter une banque au module concerné.
3. Ajouter les questions avec `skill`, `difficulty` et `weight`.
4. Sélectionner un pool aléatoire dans l’évaluation.
5. Vérifier que les questions répondent aux objectifs.

Une banque ne remplace pas l’évaluation elle-même. Elle fournit un stock contrôlé utilisable par plusieurs tentatives.

## 9. Projets professionnels

Les projets peuvent maintenant contenir :

- des livrables obligatoires;
- une rubrique;
- une exigence de dépôt Git;
- un environnement sandbox;
- des critères de notation;
- des tentatives de soumission;
- des corrections;
- des critiques entre pairs.

### Créer une rubrique

1. Créer `ProjectRubric`.
2. Ajouter un titre.
3. Ajouter une description.
4. Ajouter des critères.
5. Affecter une note à chaque critère.
6. Définir un ordre.
7. Affecter la rubrique au projet.

### Pour l’apprenant

1. Ouvrir le projet pratique.
2. Lire les livrables obligatoires.
3. Ajouter l’URL du dépôt si demandée.
4. Téléverser les preuves.
5. Ajouter les notes au formateur.
6. Soumettre.
7. Attendre l’évaluation.
8. Corriger puis resoumettre si nécessaire.

### Pour le formateur

1. Consulter les soumissions.
2. Vérifier les livrables.
3. Appliquer la rubrique.
4. Noter chaque critère.
5. Ajouter une rétroaction.
6. Publier la correction.

## 10. Critiques entre pairs

`LearningPeerReview` conserve :

- le correcteur;
- l’apprenant évalué;
- le projet;
- la soumission;
- la note;
- le commentaire;
- la date de publication.

Procédure :

1. Affecter deux apprenants ou plus.
2. Autoriser la remise du projet.
3. Choisir les soumissions à corriger.
4. Appliquer une anonymisation si nécessaire.
5. Publier la critique après validation humaine.

La critique par un pair est une preuve pédagogique, pas une décision automatique de réussite.

## 11. Dépôts Git

`LearnerRepositoryConnection` conserve les connexions à GitHub, GitLab ou autre fournisseur.

Étapes prévues :

1. Ouvrir le profil apprenant.
2. Choisir le fournisseur.
3. Fournir l’URL autorisée.
4. Connecter un accès avec les scopes minimaux.
5. Ajouter le dépôt au projet.
6. Vérifier la branche, les livrables et la date de remise.

Ne pas enregistrer de jeton Git directement dans un texte libre. Utiliser un secret chiffré ou un fournisseur OAuth officiel.

## 12. Portefeuille apprenant

`LearnerPortfolio` contient le profil public ou privé de l’apprenant.

Les entrées `LearnerPortfolioEntry` peuvent représenter :

- une formation;
- un projet;
- une certification;
- une compétence;
- une expérience;
- une récompense.

Étapes :

1. Ouvrir `/dashboard/campus`.
2. Sélectionner **Portefeuille**.
3. Rédiger l’accroche.
4. Ajouter les projets.
5. Vérifier les preuves.
6. Ajouter les compétences.
7. Choisir une publication publique ou privée.
8. Vérifier le statut Career Ready.

La page publique du portefeuille n’est pas encore créée comme route dédiée. Le modèle est prêt, mais elle doit être reliée à une URL publique avec contrôle d’anonymat.

## 13. Certificats et badges vérifiables

`FormationCertificate` peut contenir :

- un payload QR;
- un payload badge;
- les compétences;
- les critères;
- une date d’expiration;
- une révocation;
- une raison de révocation.

Pour générer un certificat :

1. Vérifier l’inscription approuvée.
2. Vérifier le paiement ou l’accès gratuit.
3. Vérifier les modules requis.
4. Vérifier les évaluations minimales.
5. Vérifier les projets obligatoires.
6. Générer le numéro de certificat.
7. Ajouter les compétences.
8. Ajouter les critères.
9. Publier le certificat.
10. Générer le QR.
11. Générer le PDF.

Pour vérifier un certificat :

1. Scanner le QR.
2. Ouvrir la page publique.
3. Vérifier le numéro.
4. Vérifier l’identité apprenant.
5. Vérifier les dates.
6. Vérifier l’absence de révocation.

Le QR permanent, le PDF numérique complet et l’intégration Open Badges peuvent être générés à partir des colonnes ajoutées. Les modèles sont disponibles, mais des générateurs visuels externes peuvent encore être nécessaires.

## 14. Opportunités de carrière

`CareerOpportunity` contient les offres de stage, emploi, mission ou bénévolat.

Pour publier une opportunité :

1. Ouvrir le module administrateur ou le formulaire autorisé.
2. Saisir le titre.
3. Saisir l’entreprise.
4. Choisir le type.
5. Ajouter la description.
6. Ajouter le lieu.
7. Ajouter le lien de candidature.
8. Ajouter les compétences recherchées.
9. Définir la date de publication.
10. Définir la date d’expiration.

Pour postuler :

1. Ouvrir `/dashboard/campus`.
2. Sélectionner **Carrière**.
3. Choisir une opportunité non expirée.
4. Cliquer sur **Postuler**.
5. Le système crée une candidature unique.
6. Un second clic ne crée pas de doublon.

## 15. Assistant IA Campus

`CampusTutor` fournit un agent pédagogique strict. `PlatformAiRequest` conserve les questions, réponses, citations, état et validation humaine.

États possibles :

- `pending`;
- `human_review`;
- `approved`;
- `failed`;
- `rejected`.

Pour utiliser l’assistant :

1. Ouvrir `/dashboard/campus`.
2. Sélectionner **Assistant Campus**.
3. Poser une question en langage naturel.
4. Envoyer la demande.
5. Une tâche file d’attente traite la demande.
6. La réponse est enregistrée.
7. La réponse passe à `human_review`.
8. Un responsable ou formateur vérifie les citations.
9. Le responsable approuve ou rejette la réponse.

Le job `ProcessCampusAiRequest` appelle l’agent Laravel AI. Les API provider doivent être configurées dans `config/ai.php` et `.env`.

Bonnes pratiques :

- fournir uniquement du contenu vérifié au prompt;
- ne pas demander une décision d’examen automatique;
- ne pas faire approuver un paiement automatiquement;
- conserver une validation humaine;
- ne pas envoyer de données personnelles non nécessaires;
- limiter les citations aux documents accessibles;
- supprimer les questions sensibles selon la politique de conservation.

La transcription d’un message vocal utilise le package Laravel AI `Transcription` si un fournisseur de transcription est configuré. Cette opération n’est pas autonome sans clé API.

## 16. Paiements et transactions

`PaymentTransaction` fournit une couche neutre pour tous les fournisseurs.

Elle conserve :

- le fournisseur;
- la référence fournisseur;
- le modèle de paiement;
- l’ID polymorphique;
- la devise;
- le montant;
- les remboursements;
- l’état;
- les métadonnées;
- la date de paiement;
- la date de remboursement.

Pour intégrer un fournisseur :

1. Configurer les clés dans `.env`.
2. Ajouter le service Stripe, CinetPay, MonCash ou autre.
3. Créer une transaction locale avant la redirection.
4. Vérifier la signature du webhook.
5. Chercher la transaction avec la référence fournisseur.
6. Mettre à jour son état.
7. Autoriser l’inscription uniquement après confirmation.
8. Créer la facture.
9. Envoyer une notification.

La migration contient seulement la fondation. Elle ne remplace pas les vérifications de signature spécifiques à chaque fournisseur.

## 17. Gouvernance et audit

### Audit

`PlatformAuditLog` conserve :

- l’acteur;
- l’utilisateur concerné;
- l’action;
- le type du sujet;
- l’identifiant du sujet;
- un hash d’IP;
- les métadonnées;
- la date.

L’audit doit être utilisé pour :

- vérification Campus;
- modifications de projet;
- présences;
- décisions de réunion;
- validations de paiement;
- révocation de certificat;
- suppression de données;
- export de données;
- changements de rôle.

Il ne doit jamais contenir des mots de passe, clés, jetons ou données de paiement brutes.

### Consentements

`PlatformUserConsent` conserve :

- le membre;
- la finalité;
- l’acceptation;
- la version;
- la date;
- la révocation.

Avant une collecte sensible :

1. Afficher la finalité.
2. Afficher la version du texte.
3. Obtenir l’acceptation.
4. Enregistrer `accepted_at`.
5. Permettre la révocation.
6. Conserver l’audit.

### Export et suppression

Un administrateur ou responsable doit pouvoir :

1. Exporter les données du membre.
2. Vérifier l’identité.
3. Traiter la demande.
4. Conserver une preuve d’export ou de suppression.
5. Effacer les données selon la durée de conservation.
6. Conserver les obligations légales ou comptables nécessaires.

Les demandes de confidentialité Campus existantes peuvent être étendues avec ces tables.

## 18. Sécurité et autorisation

Les actions Livewire doivent toujours :

- vérifier l’utilisateur authentifié;
- vérifier l’e-mail vérifié;
- vérifier le rôle;
- vérifier l’adhésion au groupe;
- vérifier l’inscription à la formation;
- verrouiller les opérations critiques;
- valider les identifiants envoyés par le navigateur;
- utiliser une transaction;
- enregistrer l’audit.

Les identifiants envoyés par Livewire ne sont pas de confiance. Toutes les actions vérifient l’existence du sujet et l’autorisation avant modification.

## 19. Messages, groupes et événements

### Sélection multiple

Dans une conversation privée :

1. Appui long sur un message mobile.
2. Clic droit sur desktop.
3. Sélectionner plusieurs messages.
4. Utiliser Répondre, Épingler, Marquer non lu, Exporter ou Supprimer.
5. Appuyer sur Échap pour quitter.
6. Ctrl+A ou Cmd+A peut sélectionner les messages visibles lorsque le mode est actif.

Les actions groupées doivent respecter les droits d’écriture, de suppression et d’export.

### Réactions

1. Appuyer sur une réaction rapide.
2. Appuyer à nouveau pour retirer.
3. Cliquer sur une autre réaction pour la remplacer.

### Réponse, copie et partage

- Répondre ouvre la citation dans le composeur.
- Copier utilise le presse-papiers.
- Partager utilise le Web Share API si disponible.
- Sinon, le texte est copié.

### Hors ligne

Lorsque le navigateur perd sa connexion :

1. Le texte est conservé localement.
2. Un état hors ligne apparaît.
3. À la reconnexion, les messages sont envoyés automatiquement.
4. Une erreur réseau conserve les éléments non envoyés.

### Sondages

Un sondage peut être :

- choix unique;
- choix multiples;
- classement;
- anonyme;
- obligatoire;
- limité par quorum;
- limité par une date;
- masqué jusqu’à clôture.

Pour créer un sondage :

1. Ouvrir le menu Plus mobile ou les actions de composition desktop.
2. Sélectionner **Sondage**.
3. Saisir la question.
4. Ajouter deux à quatre options.
5. Choisir le mode.
6. Définir les paramètres.
7. Publier.

### Événements

Un événement peut contenir :

- titre;
- description;
- début;
- fin;
- format;
- lieu;
- visioconférence;
- capacité;
- liste d’attente;
- rappel;
- réponses Oui, Peut-être, Non.

Pour créer un événement :

1. Ouvrir la composition.
2. Sélectionner **Événement**.
3. Renseigner les informations.
4. Choisir une date future.
5. Ajouter le lien si nécessaire.
6. Publier.
7. Ajouter au calendrier avec le bouton ICS.

## 20. Page du groupe Campus

Pour corriger l’affichage de couverture :

1. Aller dans l’administration des groupes.
2. Ajouter une image de couverture.
3. L’image doit être stockée sur `local` ou migrée depuis `public`.
4. Ouvrir la page du groupe.
5. La couverture remplit le bandeau avec `object-cover`.
6. Les ressources sont affichées sous le bandeau, pas dans l’image.

Pour une couverture réelle :

1. Exporter une image horizontale.
2. Préférer un ratio proche de 16:9.
3. Vérifier le contraste central.
4. Éviter du texte important sur les bordures.
5. Vérifier le mode sombre.
6. Vérifier la vue mobile.

## 21. Tableaux de bord formateur

Le tableau formateur doit fournir :

- cohortes;
- apprenants à risque;
- soumissions à corriger;
- rendez-vous;
- présences;
- résultats;
- projets;
- certificats;
- alertes IA;
- tâches incomplètes.

Le filtre par cohorte, semestre et statut doit être ajouté dans la vue administrateur. Les compteurs doivent être calculés dans le serveur, pas dans des données inventées côté navigateur.

## 22. Limites actuelles

Les éléments ci-dessous sont fondés dans le schéma ou présents partiellement, mais nécessitent encore des services externes ou des écrans complets :

1. Paiements automatiques Stripe/CinetPay/MonCash.
2. Webhooks de paiement.
3. Fournisseur de visioconférence générant automatiquement les liens.
4. Transcription vocale IA réelle.
5. Synthèse automatique du cours.
6. Génération PDF du certificat.
7. QR code du certificat.
8. Badge Open Badges.
9. Portefeuille public accessible par URL.
10. OAuth GitHub/GitLab complet.
11. Sandbox de projet technique.
12. API publique et webhooks interentreprises.
13. SSO institutionnel.
14. Import/export SCORM.
15. Sauvegarde et restauration automatisées.
16. Génération complète de l’analyse des apprenants à risque.

Ces éléments doivent être traités comme des intégrations professionnelles séparées, pas comme des boutons factices.

## 23. Commandes d’exploitation

Installer les dépendances :

```powershell
composer install
npm install
```

Appliquer les migrations :

```powershell
php artisan migrate --no-interaction
```

Générer les fichiers :

```powershell
npm run build
php artisan view:cache --no-interaction
```

Lancer les tests :

```powershell
php artisan test --compact
php artisan test --compact tests/Feature/CampusCommunicationTest.php
php artisan test --compact tests/Feature/FormationLessonNotesTest.php
php artisan test --compact tests/Feature/CampusGroupConversationTest.php
```

Démarrer le worker de file :

```powershell
php artisan queue:work
```

Démarrer le planificateur :

```powershell
php artisan schedule:work
```

Vérifier les migrations :

```powershell
php artisan migrate:status --no-interaction
```

## 24. Filament Shield et permissions

Toutes les nouvelles ressources LMS, Campus, portefeuille, carrière, paiements, IA et gouvernance disposent maintenant d’une ressource Filament et d’une policy Shield.

Les ressources principales sont :

- chapitres et leçons;
- progression et signets;
- cohortes et membres;
- sessions académiques et présences;
- comptes rendus et tâches de rendez-vous;
- banques de questions;
- portefeuilles;
- crédits et certificats;
- opportunités et candidatures;
- transactions;
- demandes IA;
- journaux d’audit;
- consentements;
- rubriques et critères;
- connexions de dépôts;
- critiques entre pairs;
- disponibilités formateur.

Dans Filament Shield :

1. Ouvrir le panneau administrateur.
2. Ouvrir **Bouclier → Rôles**.
3. Créer ou sélectionner un rôle.
4. Cocher les permissions nécessaires à chaque ressource.
5. Séparer les responsabilités : apprenant, formateur, responsable, administrateur et super-admin.
6. N’accorder aux rôles non administratifs que les permissions nécessaires.

Les permissions sont générées sous forme `ViewAny`, `View`, `Create`, `Update`, `Delete`, `DeleteAny`, `Restore`, `RestoreAny`, `ForceDelete`, `ForceDeleteAny`, `Replicate` et `Reorder`.

Le rôle `super_admin` dispose d’un bypass global via `Gate::before()` dans `AppServiceProvider`. Toute autre autorisation reste contrôlée par les policies et les permissions Shield.

Après ajout d’une nouvelle ressource ou politique :

```powershell
php artisan shield:generate --all --panel=admin --option=policies_and_permissions --no-interaction
php artisan shield:super-admin --user=<uuid-utilisateur> --panel=admin --no-interaction
```

Le seeder `CreateAdminUserSeeder` synchronise les permissions en base puis attribue le rôle `super_admin`. Il ne régénère pas les fichiers PHP de policies pendant un déploiement. Après l’ajout d’une ressource, la génération des policies reste une opération de développement à vérifier et à committer avec le code.

Pour séparer les droits futurs :

- **Formateur** : Cohortes, Sessions, Présences, Rendez-vous, Évaluations, Soumissions, Critiques.
- **Responsable Campus** : Cohortes, Sessions, Présences, Comptes rendus, Annuaires, Projets.
- **Finances** : Transactions, Paiements, Inscriptions, Coupons.
- **IA/Réponse** : Demandes IA, Ressources pédagogiques vérifiées, Validation humaine.
- **Auditeur** : Logs d’audit, Consentements, Certificats, Téléchargements.
- **Super-admin** : Toutes les ressources sans exception.

Ne pas donner à un formateur les permissions des transactions, du rôle super-admin, des journaux d’audit ou des consentements sauf nécessité validée.

## 25. Séquence de déploiement complète

1. Sauvegarder la base.
2. Lire les migrations en attente.
3. Appliquer les migrations pendant une maintenance courte.
4. Vérifier les clés étrangères.
5. Vérifier les fichiers uploadés.
6. Exécuter les tests ciblés.
7. Compiler le frontend.
8. Vider et recompiler les vues.
9. Mettre à jour les permissions.
10. Activer les workers.
11. Activer le planificateur.
12. Tester un apprenant.
13. Tester un formateur.
14. Tester un administrateur.
15. Tester un paiement.
16. Tester une visioconférence.
17. Tester une notification.
18. Tester une suppression de données.
19. Vérifier les backups.
20. Publier.

## 26. Checklist finale

- Les migrations sont toutes appliquées.
- Les vues Blade compilent.
- Les tests ciblés passent.
- Les images sont accessibles.
- Les groupes respectent les droits.
- Les présences sont contrôlées.
- Les rendez-vous ne se chevauchent pas.
- Les évaluations sont programmées.
- Les projets ont une rubrique.
- Les certificats sont vérifiables.
- Les paiements sont confirmés côté serveur.
- L’IA reste limitée et vérifiée.
- Les secrets ne sont pas dans Git.
- Le PWA est installé depuis HTTPS.
- Les workers et planificateurs sont actifs.

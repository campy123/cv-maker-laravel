# Architecture de suppression définitive et conservation financière

## Portée et statut

Ce document décrit l’architecture observée et une conception pour une mission ultérieure. Il n’autorise aucune suppression, anonymisation, purge, migration ou activation de politique. La période commerciale proposée de 30 jours reste **PROPOSÉE — NON ACTIVÉE — VALIDATION JURIDIQUE EN ATTENTE**. Le présent document ne définit aucune obligation légale de conservation.

## État actuel

La Mission 022 a ajouté `users.account_status`, `deletion_requested_at`, `scheduled_deletion_at` et `deletion_completed_at`. Une demande vérifiée par mot de passe passe le compte à `pending_deletion` et ne supprime pas les données. `AccountDeletionPolicy` laisse la politique désactivée par défaut. `accounts:process-expired-deletions --dry-run` est une prévisualisation; le mode normal est bloqué et aucun scheduler/cron ne l’appelle.

La demande bloque les écritures et nouveaux paiements via `EnsureAccountIsActive`. Les comptes en attente peuvent lister/télécharger uniquement les versions admissibles. `ResumeDownloadController` vérifie le propriétaire, le CV, la version et `EligiblePayment`, puis `ResumeVersionSnapshotPresenter` construit les données PDF exclusivement à partir du snapshot. Si une politique activée a expiré, le téléchargement est refusé.

`ResumeVersion` refuse ses mises à jour/suppressions Eloquent. SQLite possède des triggers d’immuabilité. La migration de triggers MySQL existe mais n’a pas été validée sur MySQL 8.4; la MariaDB locale ne vaut pas validation MySQL.

## Inventaire des données et relations

L’inventaire ci-dessous provient des migrations et modèles du dépôt; les tables propres au moteur ou à la configuration d’exploitation peuvent s’y ajouter. La migration Laravel `migrations` suit les lots exécutés.

| Table | Contenu et risques | Relations, suppressions et contraintes |
|---|---|---|
| `users` | Nom, e-mail, vérification, empreinte de mot de passe, jeton remember, dates de compte et rôle. Données personnelles directes. | `email` unique; index sur rôle et statut de compte. Parent des CV et paiements avec `ON DELETE CASCADE`. |
| `resumes` | Titre, langue, template, statut; peut identifier un CV selon son titre. | `user_id` vers `users`, cascade. Parent des tables de contenu, versions et paiements, cascades. |
| `personal_informations` | Nom/prénom, titre professionnel, e-mail, téléphone, adresse, ville/pays, profils web, résumé, photo. Données personnelles directes. | `resume_id` vers CV, cascade. Pas de contrainte d’unicité déclarée sur `resume_id`. |
| `experiences` | Postes, employeurs, lieux, dates et descriptions; souvent identifiants indirects. | `resume_id` vers CV, cascade; ordre `sort_order`. |
| `educations` | Diplômes, établissements, lieux, dates et descriptions. | `resume_id` vers CV, cascade; ordre `sort_order`. |
| `skills` | Compétences, niveaux et catégories. Peuvent contribuer à identifier une personne. | `resume_id` vers CV, cascade; ordre `sort_order`. |
| `languages` | Langues et niveaux. | `resume_id` vers CV, cascade; ordre `sort_order`. |
| `custom_sections` | Titres de sections personnalisées. | `resume_id` vers CV, cascade; ordre `sort_order`. |
| `custom_section_items` | Titres et contenus personnalisés, libres et donc potentiellement personnels. | `custom_section_id` vers section, cascade; ordre `sort_order`. |
| `resume_versions` | Snapshot JSON complet du CV, SHA-256, numéro, source `prepared` ou `legacy_baseline`. Le JSON contient des données personnelles. Un hash ne l’anonymise pas. | `resume_id` vers CV, cascade; uniques `(resume_id, version_number)` et `(resume_id, content_hash)`. FK paiements vers version avec cascade. Modèle protégé contre modification/suppression normale. |
| `payments` | `amount`, `currency`, `provider`, `transaction_id`, statut, dates. La référence du prestataire peut être corrélable et n’est pas automatiquement anonyme. | FK `user_id`, `resume_id`, `resume_version_id`, toutes déclarées en cascade. `transaction_id` unique nullable. L’éligibilité métier impose `paid`, montant exact, XOF et cohérence des relations. |
| `resume_version_paid_guards` (migration MySQL seulement) | Verrou de paiement réussi par version (`resume_version_id`, `payment_id`, date). | Clé primaire version, paiement unique, deux FK en cascade. Table de garde technique, non un registre financier indépendant. |
| `sessions` | Identifiant, `user_id`, IP, agent utilisateur, payload et activité; données personnelles et d’authentification possibles. | `user_id` est nullable/indexé, sans FK déclarée dans la migration. Une finalisation doit traiter les sessions. |
| `password_reset_tokens` | E-mail et token de réinitialisation. Donnée sensible d’authentification. | E-mail clé primaire; pas de FK vers utilisateur. |
| `cache`, `cache_locks` | Valeurs/clefs applicatives pouvant potentiellement contenir des identifiants selon usage. | Clés primaires et expirations indexées; pas de FK utilisateur. |
| `jobs`, `job_batches`, `failed_jobs` | Charges, options, exceptions et payloads susceptibles de contenir des données copiées depuis des jobs. | Tables Laravel sans relation métier déclarée. `failed_jobs.uuid` unique. Politique de purge/expiration opérationnelle à examiner avant une suppression d’identité. |

Index usuels supplémentaires : clés primaires, index implicites des FK Laravel et timestamps. Les migrations de sections ne déclarent pas de contraintes de cohérence métier supplémentaires. La table guard MySQL est conditionnelle au moteur; elle ne doit pas être supposée présente en SQLite.

### Cascades actuelles

```text
users
├── resumes ── personal_informations, experiences, educations,
│              skills, languages, custom_sections ── custom_section_items
│              └── resume_versions
│                  └── payments (resume_version_id)
└── payments
```

Les paiements pointent également directement vers l’utilisateur et le CV. Supprimer un utilisateur ou un CV peut donc effacer CV, contenu, snapshots et paiements liés, y compris des paiements admissibles. Les triggers de suppression directe ne doivent pas être considérés comme une barrière suffisante pour les cascades : la documentation MySQL 8.4 précise que les actions FK en cascade n’activent pas les triggers ([MySQL 8.4 — Foreign Key Constraints](https://dev.mysql.com/doc/refman/8.4/en/create-table-foreign-keys.html)). Les triggers présents exigent donc un test réel isolé et ne remplacent pas une politique explicite de finalisation.

## Paiements et règles d’éligibilité observées

`payments` conserve identifiant interne, propriétaire, CV, version, montant, devise, fournisseur, référence de transaction nullable unique, statut, `paid_at` et timestamps. Les statuts applicatifs sont `pending`, `paid`, `failed`, `cancelled`. Le modèle verrouille la propriété, la version, le montant et la devise; les transitions depuis `paid` sont interdites, et les échecs/annulations sont terminaux.

`EligiblePayment` n’accepte que les lignes `paid`, exactement au prix configuré (1 000 XOF), avec jointures cohérentes entre paiement, version, CV et utilisateur. `EligiblePaymentRevenue` déduplique les revenus par version payée et s’appuie notamment sur `paid_at`. Le modèle Payment exige référence et date lors d’une nouvelle confirmation, mais la requête centrale d’éligibilité ne les vérifie pas explicitement : les lignes historiques admissibles doivent être auditées sans les requalifier arbitrairement.

`legacy_baseline` marque un snapshot de transition créé depuis le contenu courant au moment de la migration. Il ne prouve pas que ce contenu correspond au PDF acheté à l’époque. Une archive financière devra conserver cette provenance/limite, sans transformer le snapshot en preuve historique exacte.

## Deux options de séparation financière

### Option A — Anonymisation de `payments` en place

À l’expiration autorisée, une transaction pourrait extraire/valider d’abord les lignes admissibles puis effacer ou anonymiser les références `user_id`, `resume_id`, `resume_version_id`, les références prestataire et les timestamps non nécessaires selon une règle approuvée. Cela nécessite de rendre les FK nullable ou de retirer certaines contraintes et modifie le sens des paiements conservés.

**Avantages :** schéma conceptuellement plus petit; les rapports peuvent continuer à lire une table unique si leurs définitions sont adaptées.

**Risques/impacts :** les contraintes actuelles sont non-nullables avec cascades; `EligiblePayment` joint obligatoirement les entités personnelles et ne reconnaîtrait plus ces lignes. Les écrans admin et revenus, les liens historiques, la déduplication par version et le lien aux `legacy_baseline` doivent être redéfinis. Un `transaction_id`, un compte auxiliaire, une date précise ou une combinaison rare montant/heure/fournisseur peut rester ré-identifiante. Les paiements échoués/en attente/annulés ne sont pas des revenus admissibles et ne doivent pas être promus en preuves payées. Il faut définir leur suppression séparément.

### Option B — Registre financier indépendant

Conserver `payments` et ses liens pendant la vie normale du compte. À l’étape de finalisation autorisée, copier seulement les faits financiers admissibles, après vérification par `EligiblePayment`, vers un registre minimal indépendant; vérifier copie, unicité et montants dans la transaction, puis supprimer les données CV/snapshots et les relations opérationnelles selon la décision approuvée. Le registre ne doit pas conserver de snapshot PDF. Sa clé de rapprochement ne doit pas pointer vers `users`, `resumes` ou `resume_versions` après finalisation. Les identifiants/références externes conservés ne seront retenus qu’après décision sur leur nécessité et leur caractère identifiant.

**Avantages :** séparation explicite entre preuve financière minimale et contenu personnel; `EligiblePayment` reste inchangé pour les comptes opérationnels; l’archive a des règles d’accès et une rétention distinctes.

**Risques/impacts :** nouvelle table, double écriture ou extraction transactionnelle, versionnement de schéma, reporting distinct, migration/reconciliation des données historiques et risques de traitement partiel. Les paiements `legacy_baseline` demandent une provenance explicite et ne peuvent attester le contenu acheté. Les rapports admin doivent distinguer revenus opérationnels admissibles des archives financières et éviter double comptage entre les deux sources.

### Recommandation

Préférer **Option B**, sous réserve de validation juridique et comptable des champs conservables. Elle sépare plus clairement les snapshots personnels des faits financiers et évite de faire porter à `payments` deux rôles incompatibles. L’archive ne doit pas conserver un lien inverse vers l’identité ou le CV supprimé. Les choix sur référence prestataire, identifiants de transaction, dates exactes, justificatif éventuel, durée d’archive et statistiques doivent être décidés avant schéma/migration.

`EligiblePayment` reste la source d’autorité pour déverrouiller les versions actives. Le registre indépendant ne donne aucun droit de téléchargement. Après finalisation, les anciennes versions ne sont plus servies, même si une preuve financière minimale reste conservée.

### Fondations ajoutées en Mission 024

La table `financial_records` et `FinancialRecordService` fournissent une archive unitaire idempotente des paiements admissibles, sans clé étrangère vers les tables opérationnelles. Elles ne sont pas branchées à une suppression de compte et ne copient aucun historique automatiquement. Voir `docs/FINANCIAL_RECORDS.md` pour les champs, limites de l’empreinte et tests. La recommandation de l’Option B demeure, mais la finalisation de compte, la rétention, les rapports d’archives et l’essai MySQL 8.4 restent à développer/valider.

## Workflow futur de finalisation — à concevoir, non implémenté

1. Vérifier l’identité du dossier, son état `pending_deletion`, la politique explicitement activée, son approbation et l’échéance; rejeter tout compte actif ou non arrivé à échéance.
2. Acquérir un verrou transactionnel sur le compte et un verrou/idempotency key de finalisation. Les lectures verrouillantes `FOR UPDATE` sont utiles à l’intérieur d’une transaction InnoDB; à valider sur le MySQL cible ([MySQL 8.4 — Locking Reads](https://dev.mysql.com/doc/refman/8.4/en/innodb-locking-reads.html)).
3. Calculer les paiements admissibles depuis `EligiblePayment`, marquer les paiements non admissibles comme hors du périmètre d’archive et ne jamais les convertir en paiements réussis.
4. Selon l’architecture approuvée, écrire les entrées minimales du registre indépendant avec clés uniques/idempotentes; vérifier par rapprochement compte des lignes, montant total et références avant toute suppression.
5. Fermer les sessions et jetons associés; supprimer les CV et enfants, versions/snapshots, données de profil et autres traces personnelles identifiées dans cache, jobs et sauvegardes selon leur politique séparée.
6. Écrire une preuve de finalisation minimale (identifiant opaque de dossier, dates, version de procédure, résultat/compteurs, erreurs), sans y recopier nom, e-mail, snapshot ou données d’authentification.
7. Marquer l’état final `deleted` ou `anonymized` seulement lorsque toutes les étapes sont vérifiées. Le statut ne doit pas être écrit si une partie échoue.
8. Rendre chaque étape reprenable sans double archive ni double suppression. Si une opération multi-table ne peut pas être atomique, utiliser étapes persistantes de workflow, clé d’idempotence, contraintes uniques, journal d’erreur sans PII et reprise contrôlée. Prévoir une procédure de rapprochement avant relance.
9. Ne pas compter sur des triggers enfants pour bloquer les suppressions en cascade; les vérifications et garanties doivent porter sur la transaction et le schéma final testés en MySQL.

## Versions PDF et contrôle d’accès

Pendant la période approuvée, continuer à vérifier à chaque requête l’identité authentifiée, la propriété du CV, l’appartenance de la version au CV et `EligiblePayment` (statut, 1 000 XOF, XOF et relations cohérentes). Les identifiants d’URL n’accordent aucun droit. Après échéance, interdire liste et téléchargement; la couche service/middleware doit vérifier la politique, pas seulement masquer un bouton.

À la finalisation, effacer les snapshots contenant des informations personnelles seulement après avoir arrêté l’accès aux PDFs et confirmé la stratégie d’archive. Les anciennes versions `legacy_baseline` ne doivent ni être réécrites, ni être présentées comme exactes historiquement; le traitement futur doit conserver cette provenance dans tout éventuel registre financier.

## Comptes administrateurs

Garder la règle du dernier administrateur actif. Une demande par un administrateur doit être refusée tant qu’elle laisserait zéro administrateur actif. Pour un autre admin, la demande reste auto-initiée, confirmée par mot de passe et soumise au même délai et workflow; aucun admin ordinaire ne reçoit de bouton de suppression d’autrui. Prévoir une procédure d’exploitation séparée pour transfert de responsabilité et accès d’urgence, avec audit, avant d’autoriser la finalisation d’un compte admin.

## Sauvegardes et restauration

Aucun mécanisme applicatif de sauvegarde/restauration n’a été trouvé dans le dépôt. Avant toute finalisation réelle, l’exploitation doit définir des sauvegardes chiffrées, accès minimaux, rétention approuvée, contrôle d’intégrité, restauration d’essai et journalisation.

Un point délicat est la restauration d’une sauvegarde antérieure à une demande exécutée : elle peut faire réapparaître des données effacées. Le workflow de restauration devra rejouer une liste de tombstones/dossiers finalisés avant que l’application ou les exports admin soient accessibles. Cette liste doit elle-même minimiser les identifiants et avoir une protection/rétention approuvée. Tester régulièrement qu’une sauvegarde peut être restaurée sur un environnement isolé et rapprochée sans exposer de données.

## Tests futurs

Prévoir des tests isolés pour comptes actif/en attente/expiré/admin; dernier admin; demandes multiples; comptes sans CV ou avec plusieurs CV; versions normales et `legacy_baseline`; paiements payés admissibles et paiements pending/failed/cancelled ou incohérents; copie et déduplication d’archive; refus de téléchargement avant/après expiration; snapshots et relations pendant une finalisation; erreurs entre étapes et reprise; deux traitements concurrents; accès admin; restauration d’une sauvegarde avec rejouement des finalisations. Les assertions doivent couvrir nombre de lignes, relations, totaux, absence de contenu personnel dans le registre et absence de contenu d’archive dans les snapshots actifs.

Le SQLite peut couvrir les règles de service, mais ne prouve pas les cascades/triggers/index générés InnoDB. Avant déploiement, exécuter les tests de migrations et concurrence dans une base MySQL 8.4 jetable isolée. MariaDB 10.4.32 n’est pas équivalente pour cette validation.

## Décisions requises avant une Mission 024

- Validation juridique/comptable de la durée, du point de départ, des catégories de données et des durées de conservation pertinentes au Mali; aucune durée obligatoire n’est affirmée ici.
- Décision suppression complète versus anonymisation et définition vérifiable de l’anonymisation.
- Décision d’accès aux PDFs après demande, pendant délai et après expiration.
- Champs de preuve financière strictement nécessaires, y compris traitement de références prestataire et données de rapprochement.
- Traitement des paiements non admissibles, incomplets et legacy.
- Besoin de maintenir des statistiques agrégées sans identité et définition de leurs bornes.
- Délais de sauvegarde, restaurations, tombstones et reprise après sinistre.
- Procédure spéciale admins, obligations d’audit et rôles autorisés à exécuter la finalisation.
- Plan de migration des historiques et méthode de vérification des cascades/triggers sur MySQL 8.4.

## Étapes proposées pour une Mission 024

1. Obtenir les décisions juridiques, comptables et commerciales ci-dessus.
2. Valider un schéma détaillé du registre financier indépendant et une matrice champs conservés/supprimés/anonymisés.
3. Revoir les clés étrangères et triggers MySQL avec une base jetable, y compris cascades et échec partiel.
4. Implémenter d’abord le registre, les exports de vérification et les tests sans supprimer de données.
5. Répéter une migration synthétique et un workflow idempotent sur MySQL 8.4 isolé; effectuer restauration d’essai.
6. Faire valider la preuve de rapprochement et la procédure opérationnelle.
7. Dans une mission séparée, demander autorisation explicite avant toute activation ou traitement de données réelles.

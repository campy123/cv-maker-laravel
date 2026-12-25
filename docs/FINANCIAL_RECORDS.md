# Registre financier indépendant

## Statut et portée

`financial_records` est une fondation technique append-only. Cette table ne s’intègre pas au processus de suppression de compte et aucune donnée historique n’est transférée automatiquement. Aucune suppression, anonymisation ou purge n’est déclenchée. La période proposée de 30 jours reste **non activée et soumise à validation juridique**.

Le registre ne donne aucun droit d’accès à un compte, un CV, une version ou un PDF. Les paiements opérationnels et les statistiques existantes restent la source courante; aucun dashboard ne somme le registre.

## Schéma retenu

| Champ | Rôle et justification |
|---|---|
| `id` | Clé technique interne du registre. |
| `record_uuid` | Identifiant opaque du record, généré côté serveur; pas de référence à un utilisateur/CV. Unique. |
| `source_fingerprint` | HMAC-SHA-256 du seul identifiant de paiement opérationnel, avec domaine `cv-maker:financial-record:payment:v1:`. Unique pour l’idempotence; ce n’est ni un hash de données de CV ni une référence étrangère. Il reste un pseudonyme corrélable pour toute personne disposant de la clé et ne doit pas être présenté comme une anonymisation. |
| `amount` | Montant constaté; le service n’accepte que 1 000.00. |
| `currency` | Devise constatée; le service n’accepte que `XOF`. |
| `provider` | Fournisseur déclaré sur le paiement, utile au rapprochement agrégé; taille limitée, aucune charge utile fournisseur copiée. |
| `payment_status` | État financier archivé; la création fixe exclusivement `paid`. |
| `confirmed_at` | Date de confirmation obligatoire pour le registre; l’absence conduit au refus d’archivage. |
| `record_type` | `confirmed_payment` ou `legacy_baseline_payment`, afin de ne pas présenter une baseline comme preuve du contenu PDF historique. |
| `created_at`, `updated_at` | Timestamps Eloquent. `updated_at` ne sera pas modifié après création; il reste présent pour conventions Laravel et devra rester identique à `created_at`. |

Un index `(confirmed_at, record_type)` soutient les futurs rapports. Le registre n’a pas de clé étrangère vers `users`, `resumes`, `resume_versions` ou `payments`.

## Données exclues

Le registre ne copie ni nom, e-mail, téléphone, adresse, IP, contenu CV, snapshot, hash de snapshot, identifiant utilisateur/CV/version, URL PDF, mot de passe, token, référence fournisseur ni données brutes fournisseur. Une référence de transaction peut être identifiante; elle est volontairement omise.

## Admissibilité et confirmation

`FinancialRecordService` appelle le `EligiblePayment` existant dans une transaction. Il ne crée pas de seconde définition concurrente pour statut, montant, devise ou cohérence du propriétaire/CV/version. Il refuse donc les paiements échoués, annulés, en attente, financièrement incorrects ou relationnellement incohérents.

L’archive impose en plus une date `paid_at` non nulle. Cette exigence est une condition de complétude de l’archive; elle ne change pas la définition de revenu opérationnel de `EligiblePayment`. Les lignes historiques admissibles sans date ne sont pas archivables par ce service et devront être rapprochées explicitement. L’absence de `transaction_id` n’empêche pas l’archivage, car la référence est exclue du registre et l’idempotence repose sur l’empreinte HMAC.

Les paiements `legacy_baseline` admissibles reçoivent le type `legacy_baseline_payment`. Cela décrit leur provenance technique seulement; le snapshot de baseline ne prouve pas le contenu historique acheté.

## Idempotence et concurrence

Le service verrouille la ligne paiement dans une transaction, vérifie l’admissibilité et dérive une empreinte HMAC stable depuis sa clé primaire. Une contrainte unique sur `source_fingerprint` est le dernier garde-fou contre une insertion concurrente. Un appel répété renvoie le record déjà présent. Deux paiements distincts ne sont pas confondus en raison du seul montant ou de la devise.

La clé de dérivation est actuellement `config('app.key')`; elle n’est jamais affichée. La rotation de cette clé peut changer l’empreinte et briser la détection des sources déjà archivées. Toute rotation exige une stratégie de continuité (double lecture/écriture ou remappage contrôlé) avant changement. Une future clé dédiée peut être préférable, mais son provisionnement relève de la configuration sécurisée d’exploitation, pas de cette mission.

## Immutabilité et accès

Il n’existe aucune route ou interface d’archivage. Le modèle est guarded, valide les champs financiers à la création et refuse les mises à jour/suppressions Eloquent. La migration ajoute des triggers d’immutabilité SQLite et MySQL pour bloquer aussi les updates/deletes SQL ordinaires. La migration est testée sous SQLite; les triggers MySQL ne sont pas validés sur MySQL 8.4 et ne doivent pas être déclarés compatibles tant qu’un essai isolé réel n’a pas été fait.

Le rollback refuse de supprimer la table si elle contient des enregistrements. Les accès administratifs ordinaires ne peuvent pas muter le registre.

## Paiements et statistiques opérationnels

`payments`, versions, snapshots et rapports ne sont ni modifiés ni alimentés automatiquement. `EligiblePaymentRevenue`, les tableaux admin et analytics restent inchangés. Aucun calcul ne combine `payments` et `financial_records`, ce qui évite le double comptage aujourd’hui.

Le service archive un enregistrement par paiement source confirmé admissible. Une future statistique devra définir si elle compte les transactions archivées ou les versions distinctes historiquement payées; le registre n’a volontairement aucun identifiant/version opératoire pour dédupliquer par version après déliaison. La règle actuelle de revenu par version doit être préservée ou remplacée explicitement et testée avant tout rapport d’archive.

## Utilisation future

Avant une finalisation de compte, une procédure future devra copier les lignes admissibles avec ce service, rapprocher les totaux et identifiants opaques, puis seulement traiter les CV et snapshots selon une politique approuvée. Ce service n’exécute pas cette procédure. Il ne supprime pas l’enregistrement de paiement source et ne permet aucun téléchargement.

Avant toute utilisation en production, il faut décider juridiquement/comptablement : durée, champs justificatifs nécessaires, traitement des transactions sans `paid_at`, paiement simulé vs paiement réel, `legacy_baseline`, stratégie d’empreinte en cas de rotation de clé, rapports, restauration et accès d’audit.

## Compatibilité et tests

Les migrations, index uniques, triggers et règles du service sont couverts par des tests SQLite isolés avec données synthétiques. MySQL 8.4 n’est pas testé; MariaDB 10.4.32 ne remplace pas cette validation. Avant mise en production, exécuter la migration et les tests de transactions/concurrence sur un MySQL 8.4 jetable, avec contrôle des triggers, rollback protégé et réapplication.

# Account lifecycle and deletion requests

## Current behavior

Accounts have `active` and `pending_deletion` states. A signed-in user confirms a deletion request with the current password. The request date is recorded, the account remains in the database, and CVs, resume versions, snapshots, and payments are not deleted. An active administrator cannot request deletion if that would leave no active administrator.

A pending account cannot create or modify CVs, create a version, or initiate a payment. The account holder may sign in to view their own version history and download versions that remain eligible under the existing `EligiblePayment` checks. A pending account can cancel the request from the profile page; the state and request dates are then reset.

## Retention proposal — NOT ACTIVATED

- Proposed commercial retention: **30 days**.
- Status: **PROPOSED — NOT ACTIVATED — LEGAL VALIDATION PENDING**.
- `config/account_lifecycle.php` sets `deletion_policy_enabled` to `false` and `retention_days` to `null`.
- The proposed duration does not schedule deletion while the policy is inactive.
- No scheduler or cron entry is configured.
- No automatic purge runs.
- If a policy is explicitly enabled in a reviewed deployment configuration, the application can calculate a scheduled date and deny paid PDF downloads after that date. This does not itself delete data.

The 30-day period is not represented as a legal requirement or guarantee. Its activation and any legal retention periods require legal and regulatory review in Mali.

## Expired deletion command

`php artisan accounts:process-expired-deletions --dry-run` is a read-only preview. It lists only account IDs and scheduled dates if the policy is explicitly enabled. With the current inactive policy, it reports that no accounts were inspected or modified.

Normal mode is deliberately blocked in this mission, even if the policy setting is enabled. No final deletion/anonymization processor is implemented because financial evidence, paid PDF retention, snapshots, and their foreign keys need a separately approved design. The command is not registered with the scheduler and no cron is configured.

## Financial and snapshot implications

No payment records, snapshots, hashes, or `legacy_baseline` rows are changed by a deletion request. Existing price and payment eligibility rules remain in force. The request temporarily blocks new paid operations while retaining prior eligible downloads when no active expiry policy exists.

Snapshots contain personal data and remain immutable. This document does not authorize keeping complete snapshots indefinitely. A future approved design must decide whether paid PDF access ends at account deletion, how to erase CV content, and what minimal financial evidence may be retained independently.

## Database and restore cautions

The account lifecycle migration adds nullable lifecycle dates and an indexed status column with a default of `active`. It does not delete or rewrite existing users, CVs, versions, snapshots, or payments.

Existing user/CV/payment/version foreign keys cascade on parent deletion. Database triggers against direct child deletion do not make parent cascades safe. MySQL 8.4 runtime compatibility remains unverified; local XAMPP MariaDB is not treated as MySQL validation.

No backup/restore process is defined in this application repository. Before production use, operators must define encrypted backup retention, expiry, access controls, and a restore procedure that reapplies completed erasure requests before restored data is served.

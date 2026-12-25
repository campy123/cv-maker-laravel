# Project overview

## Main application flow

- A registered user creates one or more resumes.
- Resume sections are stored in relational tables linked to the owning resume.
- The builder supports personal information, experience, education, skills, languages, and user-defined sections.
- The selected template is used for preview and PDF rendering.

## Resume versioning

`ResumeVersionService` captures the resume and its related sections, orders repeatable sections deterministically, normalizes the snapshot, serializes it as JSON, and calculates a SHA-256 content fingerprint. Unchanged content reuses an existing snapshot; changed content receives the next version number. The service uses a transaction and row-level locking where supported, with a unique `(resume_id, content_hash)` index as a concurrency guard.

Resume version snapshots are intended to be immutable. The migrations install database-level protections for supported SQLite and MySQL paths. MySQL-specific trigger behavior should still be validated against the exact target MySQL release before production deployment.

## Payment model

The operational payment model is version-specific. The amount and currency are server-defined as `1,000 XOF`. A payment attempt references the user, resume, and exact resume version. Ownership and relationship checks are performed before payment status can unlock a PDF. Duplicate pending attempts are reused, and already-paid versions are not charged again by the version workflow.

`PaymentSimulationService` supports `succeeded`, `failed`, `cancelled`, and `pending` scenarios in `local` and `testing` environments only. The production application does not register the simulation route. There is no live payment-provider SDK or live Wave/Orange Money/Stripe transaction flow in this repository.

## PDF access

PDF downloads are authorized against the authenticated user, the resume, the selected version, and an eligible paid payment for that exact version. The PDF is rendered from the stored version snapshot rather than mutable current resume data, so editing a resume after a purchase does not silently replace the paid content.

## Administration and account lifecycle

The admin route group uses authentication, active-account, and administrator middleware. The current admin area exposes dashboard, user, resume, payment, and analytics pages; the tests include checks that standard users cannot access admin pages and that sensitive authentication fields are not rendered.

Account lifecycle services support active, pending-deletion, and terminal account states, with a cancellation path for pending deletion and a command to process expired deletion requests. Review `ACCOUNT_LIFECYCLE.md` and `docs/ACCOUNT_DELETION_ARCHITECTURE.md` for the detailed policy and operational caveats.

## Financial records foundation

The `financial_records` table and `FinancialRecordService` provide an immutable, privacy-conscious archive foundation using opaque identifiers and keyed fingerprints. Per `docs/FINANCIAL_RECORDS.md`, this archive is deliberately separate from the current payment/reporting flow and is not automatically populated. Retention, reconciliation, key rotation, and legal/accounting policy decisions remain prerequisites for production use.

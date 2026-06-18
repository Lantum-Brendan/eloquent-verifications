## [1.0.0] - 2026-06-18
- Polymorphic verification records attachable to any subject (users, sub-accounts, workspaces) via a verifiable morph
- Owner-scoped through owner-access, with a HasVerifications trait exposing verifications(), latestVerification(), and isVerified()
- Purpose-driven lifecycle (identity, business, address, anything) with a VerificationStatus enum (unverified, pending, approved, rejected)
- State-transition endpoints (approve, reject, reset) that record an audit trail of who changed what and when in metadata history
- External reference and provider fields for linking to KYC providers such as Credflare
- Domain events (VerificationSubmitted, VerificationApproved, VerificationRejected) for the host app to bridge
- Swappable Verification model via the verifications.model config and optional UUID primary keys via verifications.uuids

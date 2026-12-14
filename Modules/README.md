# SIMPASAR feature modules

Each module owns a cohesive business feature: its routes, controllers, views, and
domain code live together. Roles such as admin and merchant are route/middleware
concerns, not module boundaries.

| Module | Feature ownership |
| --- | --- |
| `Auth` | Web/API login, registration, password reset, user model, and API tokens. |
| `Market` | Markets, zones, slots, and their admin/super-admin management. |
| `Merchant` | Merchant profiles and identity verification. |
| `Rental` | Rental requests, approvals, renewals, NPWRD generation, and merchant rental pages. |
| `FacilityReports` | Facility report models, merchant submissions, and admin handling. |
| `Billing` | Tariffs, SKRD, permits, payments, QRIS, signatures, PDF output, and ledger views. |
| `Profile` | Shared profile and password editing. |
| `AccountDeletion` | Account-deletion requests and super-admin decisions. |
| `Administration` | Super-admin user management and audit-log views. |
| `Core` | Shared base model, domain exception, audit logging, dashboard, and private-file delivery. |

`Core` is shared infrastructure; feature-specific code belongs in one of the feature
modules above. Feature views use the module namespace (for example
`rental::pedagang.pengajuan`). Cross-feature model/service dependencies use the owning
module's Composer namespace. Existing schema migrations stay in `database/migrations`
because they create cross-feature tables/constraints and may already be applied; new
feature-specific migrations can live in the owning module when they can be separated
without changing migration history.

Modules are managed by `nwidart/laravel-modules`; create future modules with
`php artisan module:make <Name>`.

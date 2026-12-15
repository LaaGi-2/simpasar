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
| `Billing` | Tariffs, SKRD, permits, Midtrans Snap payments, signatures, PDF output, and ledger views. |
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

## Follow a feature

For example, the rental request flow is:

1. `Modules/Rental/routes/web.php` maps a URL to a controller action.
2. `Modules/Rental/app/Http/Controllers` handles request validation and the web/API response.
3. `Modules/Rental/app/Services/RentalService.php` applies rental rules and database transactions.
4. Models store data and relations; the module's `resources/views` renders the existing page.

New rental requests immediately create an NPWRD and SKRD. Renewal requests are reviewed by the market admin
before a new SKRD is issued.

Web and API registration both use `Modules/Auth/app/Services/MerchantRegistrationService.php` to create the account
and merchant profile; each controller keeps its own response (web login or API token).

Put business rules in the owning module's service, not in Blade views or route files. Reuse another module's
public model or service instead of copying its logic. Add feature tests for complete user workflows and unit tests
for logic that can be tested independently. Add a new migration for schema changes; do not edit a migration that
has already run.

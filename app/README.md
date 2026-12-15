# app/
Laravel application bootstrap and shared adapters: the base HTTP controller and
middleware, console commands, mail, and application providers.

Feature controllers, routes, views, models, and services live together in `Modules/`.
Only cross-feature infrastructure stays in `App\`; see `Modules/README.md` for module
ownership.

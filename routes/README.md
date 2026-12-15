# HTTP route ownership

HTTP routes are loaded from enabled `nwidart/laravel-modules` modules. Keep each
feature's web and API routes in that feature module, beside its controllers and views.
See [Modules/README.md](../Modules/README.md) for the ownership map.

Roles such as `pedagang`, `admin`, and `super_admin` are expressed with middleware
inside feature route files; they do not get separate modules. Module route providers
apply Laravel's `web` or `api` middleware groups. API route files add the `/v1` prefix,
while the provider adds `/api` and the `api.` route-name prefix.

`bootstrap/app.php` keeps console routes in `routes/console.php`. Add modules with
`php artisan module:make <Name>`; the Composer merge plugin loads each module's
`composer.json`. Module enablement is tracked in `modules_statuses.json`.

The JSON API is available under `/api/v1`. Auth routes include registration, login,
password reset, current-user lookup, and token revocation. Authenticated requests use
`Authorization: Bearer <token>`. Browse `php artisan route:list --path=api` for the
complete endpoint list.

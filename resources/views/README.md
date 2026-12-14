# resources/views

Shared Blade resources only: application/guest layouts, the Lucide icon component, and
Laravel's pagination templates. Feature pages live in the owning module's
`resources/views` directory and are referenced through its view namespace (for example
`billing::pdf.skrd`).

The shared layouts use CSS from `public/assets/simpasar.css`; no Vite/npm build is
required.

Authenticated pages opt into the shared Simpasar dashboard styles with the `app`
body class. Keep dashboard tokens and responsive layout rules scoped to `.app` so
the guest/authentication experience remains independent. Feature views should reuse
the shared table, form, button, status, and disclosure styles instead of adding
page-specific color rules. Printable billing documents keep their own print styles.

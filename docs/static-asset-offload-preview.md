# FindUrSch static asset offload preview

Preview branch: `perf-static-asset-offload`

This preview sends cacheable static paths to the matching Cloudflare Pages preview deployment while keeping page routes, authentication, APIs, Livewire actions, Filament and database requests on the Laravel container.

## Static paths sent to Cloudflare Pages

- `/css/*`
- `/images/*` (including the preloader artwork)
- `/brand/*`
- `/js/*`
- `/fonts/*`
- `/vendor/livewire/*`
- `/build/assets/*`
- `/favicon.ico`

The Cloudflare Pages build copies the complete `public/images` directory and emits cache rules in `_headers`. The Vercel catch-all service rewrite remains last so dynamic requests continue to reach Laravel.

## Preview validation

1. Confirm the Cloudflare Pages preview contains `/images/preloader/bookl.webp`, `bookr.webp`, `tassel.webp` and `flag.webp`.
2. Confirm CSS, JS, fonts, Livewire and Vite assets return successfully from the Pages preview.
3. Open the Vercel preview and confirm page navigation, login, school listing, school detail, admin and bulk-import screens still function.
4. Confirm Vercel runtime logs for the preview no longer show static paths being handled by the Laravel container.
5. Do not merge this branch or alter production aliases until preview checks pass.

## Rollback

Revert the preview branch's `vercel.json` change to restore the original all-to-Laravel rewrite. The production branch and production deployment are not changed by this preview work.

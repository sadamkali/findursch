# FindUrSch Android App — Architecture and Website Readiness

**Status:** Architecture approved for planning; Android implementation has not started  
**Target:** Android first  
**Mobile audiences:** Parents / guardians, students (subject to the student-account decision below), and school owners  
**Not in this mobile scope:** Administrator dashboard replacement. Administrators continue using the Next.js web dashboard.  
**System of record:** Existing Laravel application and Supabase PostgreSQL database

## 1. Architecture decision

Build FindUrSch as one platform with separate user experiences sharing the same backend:

- Public website: Laravel 12 + Livewire, in this repository.
- Android application: React Native + Expo + TypeScript, in a future dedicated mobile repository.
- Administrator and school-owner web dashboard: Next.js, in \`sadamkali/findursch-dashboard\`.
- Backend/API: Laravel. It owns authentication, authorization, validation, application rules and all database access.
- Database: existing Supabase PostgreSQL database, accessed by Laravel only.
- Public media: Cloudflare R2 through the existing Laravel media-storage configuration.
- Private school documents: existing private object-storage disk and Laravel-authorized download routes.
- Notifications: Laravel notification/event layer with an Android push delivery integration (Expo Notifications / Firebase Cloud Messaging) added during the mobile implementation phase.

**Do not connect the Android app directly to Supabase PostgreSQL.** The app must call Laravel over HTTPS. Do not place Supabase database credentials, service-role keys, R2 credentials or other server secrets in the Android bundle.

### System context

~~~mermaid
flowchart TD
    WEB[Public website<br/>Laravel + Livewire]
    ANDROID[Future Android app<br/>Expo + React Native]
    DASH[Next.js web dashboard<br/>Admin + school owner]
    API[Laravel API<br/>Versioned mobile contract]
    DB[(Supabase PostgreSQL)]
    R2[(Cloudflare R2)]
    PUSH[Push notification provider]

    WEB --> API
    ANDROID -->|HTTPS + device token| API
    DASH -->|Next.js server-side BFF| API
    API --> DB
    API --> R2
    API --> PUSH
~~~

The website and dashboard remain operational while the mobile API is introduced. The existing dashboard API contract must not be renamed or broken to make room for mobile endpoints.

## 2. Why this stack

Use **React Native + Expo + TypeScript** for Android.

This is a good fit because the dashboard already uses React and TypeScript, while Expo supplies Android builds, development builds, secure device storage integrations and a push-notification API. The app will still be a native Android installable application; it is not a website wrapped in a WebView.

Recommended mobile building blocks, to be selected and installed only when mobile development begins:

- Expo Router for navigation and deep links.
- TanStack Query for server state, caching and request lifecycle.
- Expo SecureStore for authentication secrets.
- Expo Notifications with FCM-backed Android push delivery.
- A small local database/cache for non-sensitive read-only content and deliberate offline support.
- Expo Build / EAS Build for signed Android APK/AAB builds and internal testing, followed by Google Play submission.

Keep the Android application in its own repository. Do not add a React Native project, Android Gradle files, Expo configuration or mobile dependencies to the Laravel website repository during this preparation phase.

## 3. Current-state audit

The following is based on the current repository source and the separate dashboard repository.

| Area | Current state | Mobile readiness |
|---|---|---|
| Public site | Laravel 12 + Livewire | Keep as the website experience |
| Backend | Laravel JSON API and server-side business rules | Reuse; add a versioned mobile contract |
| Database | Supabase PostgreSQL in production | Ready as the existing system of record |
| Media | Media Library defaults to the R2 disk; private school documents use a separate private disk | Reuse; never upload app media to Vercel storage |
| Authentication | Laravel Sanctum and Spatie roles | Good foundation; add device-specific mobile sessions |
| Dashboard | Next.js server-side BFF proxies requests to Laravel | Preserve; it is not the mobile API client |
| API versioning | Existing routes are unversioned | Gap to address before mobile |
| Public discovery API | Search suggestions exist; school listing and detail are currently website responses rather than a complete public JSON API | Gap: add read-only API resources |
| Parent API | Parent account and actions are mainly Livewire/web flows | Gap: add parent JSON endpoints |
| Owner API | Protected owner routes already exist in Laravel | Reuse after endpoint and ownership-policy review |
| Student identity | No separate authenticated student role is currently accepted by the API login flow | Product/data-model decision required |
| API contract tests | Current test inventory does not show a dedicated versioned mobile API contract suite | Add before public mobile beta |

### Existing authentication details that must be respected

- The User model already uses Sanctum's API-token trait.
- Existing API login and registration are designed around the dashboard session flow.
- The current shared session issuer creates a wildcard-ability token named for the dashboard and applies the current dashboard/remember-me expiry rules.
- Dashboard bearer tokens are held by the Next.js server in a host-only, HTTP-only cookie. The browser dashboard forwards requests through its Next.js server route.
- Existing Laravel routes protect admin and owner resources with Sanctum authentication and role middleware.
- The current configuration leaves Sanctum's global expiration unset; the existing login code sets expiry on individual tokens.

**Do not reuse the existing dashboard token issuer as the Android login implementation.** Add a separate mobile-token flow so mobile sessions can be named, listed, limited and revoked per device without changing the dashboard's cookie/session behaviour.

### Existing account-role gap

The current login flow recognises parent, school-owner and administrator access. A review may have a reviewer type of "student", but that does not create a separate student login role or student account model.

Before student accounts are exposed in the Android app, decide whether a student:
1. uses a parent/guardian-managed profile, or
2. receives an independent account with an appropriate guardian relationship and permissions.

Do not assume that a review's student label is sufficient authentication or identity modelling. Define age eligibility, guardian linking/consent, data visibility and account recovery before enabling standalone student accounts.

### Parent verification gap

Parent registration currently creates an active account without setting email verification. Some existing school interaction flows require a verified email before allowing an enquiry or review. The mobile API work must reconcile this so a new account is not able to sign in but then gets blocked from essential actions without a clear verification path. Decide whether verification is by email, phone, or both, and implement it consistently across web and Android.

## 4. API boundary and compatibility rules

### Keep the current dashboard API stable

Keep the current unversioned routes used by the dashboard, including:

- \`/api/auth/*\`
- \`/api/admin/*\`
- \`/api/owner/*\`
- \`/api/registration/options\`
- \`/api/branding/dashboard\`

Do not silently change response payloads, token names, middleware, or route behaviour consumed by \`findursch-dashboard\`.

### Introduce a separate versioned API

Create a new API boundary under:

\`/api/v1/...\`

The first version should be additive and explicitly mobile-ready. Use Laravel API Resources (or equivalent response DTOs) rather than returning Eloquent models directly. That prevents database fields, internal relationships or future schema changes from becoming accidental public contracts.

Proposed endpoint groups:

| Group | Example routes | Access |
|---|---|---|
| Public discovery | \`GET /api/v1/public/school-types\`, \`/schools\`, \`/schools/{slug}\`, \`/filters\` | Public, rate-limited |
| Public content | \`GET /api/v1/public/news\`, \`events\`, \`jobs\`, \`scholarships\` | Public, rate-limited |
| Authentication | \`POST /api/v1/auth/login\`, \`register/parent\`, \`logout\`; \`GET /api/v1/auth/me\` | Public login/register; authenticated session routes |
| Parent / guardian | \`GET/POST /api/v1/parent/saved-schools\`, \`/enquiries\`, \`/reviews\`, \`/profile\` | Parent role + ownership checks |
| Student | Student profile, saved schools and permitted education interactions | Add only after the student-account model is approved |
| School owner | \`GET /api/v1/owner/schools\`, plus profile, admissions, programmes, fees, facilities, media and content resources | School-owner role + per-school ownership policy |

Administrator management stays in the existing web dashboard for this scope. The Android app does not need to reproduce the \`/api/admin/*\` management interface.

### API response contract

Use predictable JSON responses:

- Collections: \`data\`, \`links\` and \`meta\` for pagination.
- Single records: \`data\`.
- Validation failures: HTTP 422 with field-level \`errors\`.
- Unauthenticated: HTTP 401.
- Authenticated but unauthorized: HTTP 403.
- Missing/unpublished resources: HTTP 404.
- Rate limits: HTTP 429 with retry guidance.
- Dates: ISO 8601 with an explicit timezone/UTC offset.
- Currency: numeric UGX amounts plus a currency code; never format a money string as the only machine-readable value.
- Use stable IDs and slugs. Do not use presentation labels as identifiers.

Do not expose private parent/student information, internal moderation notes, owner credentials, private documents, admin-only fields or unpublished school records in public responses. Preserve the public-site rule that exact school fees/application fees are not disclosed where only estimated fee ranges are intended to be public.

### Public school resources

The first API resources should cover:

- School types and counts.
- School directory list with query, type, district, region, curriculum, boarding, admission-open and sort filters.
- School detail including public profile, district/region, curriculum, programmes, facilities, public contacts, estimated fee ranges, public gallery and published posts.
- Regions, districts, curricula and other filter options.
- Published news, events, jobs and scholarships.
- Search suggestions.

Reuse existing query scopes such as \`publiclyVisible()\` and existing business rules. Do not create a second definition of which schools are public.

## 5. Authentication and device security

Use a **dedicated Sanctum token flow for Android devices**, separate from the dashboard token issuer.

Proposed behaviour:

1. Login accepts the current supported account identifier (email or phone), password and a human-readable device name.
2. Laravel checks account status and role on the server.
3. The server issues an individually named Android device token with limited abilities and a per-token expiry.
4. The app stores the token using Expo SecureStore, not ordinary AsyncStorage.
5. Authenticated calls send the token as an HTTPS Bearer token.
6. Logout revokes the current device token.
7. Account security should allow a user to inspect and revoke other active device sessions.
8. Password changes, account suspension and security events must revoke or invalidate sessions according to a defined policy.
9. Every protected action still checks the user's role and resource ownership. Token abilities are an additional restriction, not a replacement for authorization policies.

For the first release, a time-limited Sanctum device token with a clear re-login policy is simpler than introducing a custom refresh-token system. Revisit rotating refresh tokens only if product requirements need longer-lived sessions without periodic sign-in. Do not increase the global Sanctum lifetime to accommodate the mobile app.

For owners with multiple schools, the selected school context is a user-interface convenience only. Laravel must verify ownership on every school-specific request; changing a school ID in the client must never grant access to another owner's school.

For administrator security, retain the existing web-based two-step sign-in and administrator dashboard. Administrative functions are outside this Android release scope.

## 6. Mobile experiences in scope

### Parent / guardian

- Browse and search schools without signing in.
- View public school profiles, estimated fees, admission information and contacts.
- Save schools and manage a shortlist.
- Submit and track admission enquiries.
- Submit and track reviews, subject to verification and moderation rules.
- Follow school updates and relevant news.
- Receive opted-in notifications about enquiry responses and important updates.
- Manage profile, password, privacy and device sessions.

### Student

Student screens depend on the identity decision in Section 3. The app can provide public school discovery and education news to all students without a login. Personalised student accounts, saved records, application tracking or direct messaging must wait until the account/guardian model and permissions are approved.

### School owner

- Switch between schools they are authorised to manage.
- Update school profile and public contact information.
- Manage admissions information, programmes, fee ranges and facilities.
- Upload logo, cover photographs and gallery media to the existing R2-backed media service.
- Manage permitted school news, events, videos and other published content.
- View and respond to school enquiries where the current plan and permissions allow.
- Track verification, publication and moderation status.
- Review subscription information and account details.

Do not invent owner features that are not backed by an existing data model, provider integration or approved business rule. Keep unfinished or unavailable actions out of the app navigation.

## 7. Media, offline use and notifications

### Media

- Public school photographs and logos continue to live in Cloudflare R2.
- Private school documents remain private and are accessed through Laravel-authorized, short-lived download URLs.
- Uploads go through Laravel validation and authorization, or a server-issued short-lived upload authorization if direct-to-R2 upload is later needed.
- Never ship R2 access keys or bucket secrets in the Android app.
- Generate appropriately sized image derivatives and avoid downloading original full-resolution photos for card thumbnails.

### Offline behaviour

Offline support should be deliberate, not an attempt to copy the entire database to a phone.

- Cache public school directory results and public school details with an expiry.
- Cache public news and reference/filter data.
- Clearly show when content is cached and when it was last refreshed.
- Queue only safe user actions for retry, with idempotency protection.
- Do not persist passwords, bearer tokens or private enquiries in ordinary local storage.
- Do not claim an enquiry, review or school-owner update was submitted until the API confirms it.

### Push notifications

Use a device-registration endpoint and store push-device metadata server-side. Notifications should be user-specific, permission-based and tied to actual events: enquiry response, admission updates, school news, events, moderation outcomes and relevant account/security messages.

Do not put private enquiry text, student details or sensitive account information into lock-screen notification payloads. Fetch private details only after the user opens the app and authenticates.

## 8. Testing, observability and release controls

Before the Android beta, add automated API tests for:

- Public school visibility and filtering.
- Public-field allowlists and private-field exclusion.
- Pagination and stable response shape.
- Login, registration, token expiry and token revocation.
- Parent-only saved schools, enquiries and reviews.
- Owner-only access and cross-owner school isolation.
- Student/guardian access once that model is implemented.
- Upload validation and private-document authorization.
- Rate limits and consistent API error responses.
- Existing dashboard login and API flows remaining unchanged.

Record API request IDs, endpoint, status, duration and a non-sensitive account/device identifier. Never log bearer tokens, passwords, full private enquiry payloads or provider secrets.

Use a staging environment and test database before any production migration. Keep production migrations additive and reversible where possible. Do not run schema changes automatically from each Vercel serverless instance.

For the Android release, use internal test builds first, then a closed Google Play testing track, then production after device, security, performance, accessibility and privacy checks.

## 9. Delivery sequence

| Phase | Work | Completion condition |
|---|---|---|
| 0 — Architecture/readiness | This architecture and API contract decision; preserve system boundaries | Recorded in the Laravel repository |
| 1 — API foundation | Versioned route group, response resources, API test conventions, public discovery endpoints | Public directory can be consumed as JSON without changing the website |
| 2 — Authentication | Android device tokens, logout/revocation, verification flow, role checks | Parent and owner sessions are isolated from dashboard sessions |
| 3 — Parent experience APIs | Saved schools, enquiries, reviews, profile and notifications | Parent actions work via API and retain current web rules |
| 4 — Owner experience APIs | School context, profile, admissions, programmes, media and owner content | All access is scoped to owned schools and tested |
| 5 — Student identity | Approve and implement student/guardian data model and permissions | Student access rules are explicit and tested |
| 6 — Android app | Create the separate Expo project and implement role-aware Android journeys | Internal Android build passes acceptance tests |
| 7 — Launch | Device testing, security review, store assets, Play testing and production release | Google Play release approved |

The work should progress in this order, but it does not require the website and dashboard to pause. Additive API work can be delivered incrementally while existing web interfaces continue using their current routes.

## 10. Scope of this preparation change

This change records architecture, constraints and implementation order only.

It does **not**:

- create an Expo/React Native project;
- add Android build files or mobile dependencies;
- change the existing login/token implementation;
- change the existing dashboard API routes;
- add or run database migrations;
- change Supabase, Cloudflare R2, Vercel or production settings;
- deploy anything.

Phase 1 has been started on the android-mobile-readiness review branch: the initial public school discovery API and contract tests are present under /api/v1/public. The branch is not merged into main and is not deployed. Next, review and verify this public API slice, then proceed to dedicated Android device authentication and parent/owner endpoints without changing the existing website or dashboard contract.

## 11. Official technical references

- Laravel Sanctum mobile API authentication, token abilities, expiration and revocation: https://laravel.com/docs/12.x/sanctum
- Expo SecureStore (Android Keystore-backed encrypted storage): https://docs.expo.dev/versions/latest/sdk/securestore/
- Expo Notifications: https://docs.expo.dev/versions/latest/sdk/notifications/
- Expo Build for Android binaries: https://docs.expo.dev/build/introduction/
- Expo development builds: https://docs.expo.dev/develop/development-builds/introduction/

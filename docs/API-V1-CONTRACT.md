# FindUrSch API v1 — Public Discovery Contract

**Status:** Initial public read-only contract, implemented on the android-mobile-readiness review branch  
**Base path:** `/api/v1`  
**Authentication:** Not required for public school discovery  
**Authoritative data source:** Laravel models and the existing Supabase PostgreSQL database

## Compatibility

The v1 API is additive. The current unversioned routes used by the public website and Next.js dashboard remain unchanged. The Android application will use v1 endpoints; dashboard changes are not part of this contract.

## Endpoints added

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/api/v1/public/school-types` | Active school types that currently have publicly visible schools, including public listing counts |
| GET | `/api/v1/public/filters` | Publicly relevant school types, regions, districts and curricula |
| GET | `/api/v1/public/schools` | Paginated public school directory |
| GET | `/api/v1/public/schools/{slug}` | Public school profile |

## School list query parameters

| Parameter | Type | Rules |
|---|---|---|
| `q` | string | Optional search, 100 characters maximum |
| `type` | integer | Active school type ID |
| `district` | integer | District ID |
| `region` | integer | Region ID |
| `curriculum` | integer | Active curriculum ID |
| `boarding` | enum | `day`, `boarding`, `mixed` |
| `admissions_open` | boolean | Filter to schools currently accepting admissions |
| `sort` | enum | `newest`, `featured`, `name`, `rating` |
| `per_page` | integer | 1–50; default 15 |

School list responses use Laravel's paginated JSON resource envelope: `data`, `links`, and `meta`.

## Public visibility and data minimisation

All public school queries use the existing `publiclyVisible()` scope: school status must be active and verification status must be verified. Hidden, draft, rejected, pending, unverified and suspended schools are not returned.

Public resources are explicit allowlists. They do not serialise full Eloquent models. In particular, the API omits owner IDs, moderation notes, rejection reasons, raw custom fields, private documents, application-fee values and internal SEO fields.

Fee fields are exposed only as estimated ranges in UGX (`from`, `to`, `currency`). The exact `application_fee` field is deliberately excluded.

The detail endpoint exposes active academic programmes and facilities, public school contact information, public location information, public school images and the published school profile fields. Detailed admissions information is returned only when the school's active plan is Standard or Premium, matching the current public profile visibility rule. Basic directory cards may still show the public admissions-open indicator. Private owner workspace records are not included.

## Response and error conventions

- List: `data`, `links`, `meta`.
- Single record: `data`.
- Validation error: HTTP 422 with Laravel's `message` and `errors`.
- Missing or unpublished school: HTTP 404.
- Public routes are rate-limited.
- Dates use ISO 8601 or date-only `YYYY-MM-DD` values.
- Fee values are numeric and carry an explicit `UGX` currency code.

## Tests

The feature test suite covers public visibility, search/type filters, maximum page size, filter metadata visibility, hidden detail records, omitted internal fields, and exclusion of exact application-fee values and plan-gated admissions data.

## Deliberately not implemented in this phase

No Android token endpoint, parent write endpoint, owner write endpoint, student identity model, push-token registration, upload API, news/events/jobs/scholarships API, schema migration or mobile project is introduced in this phase. Those require their own contracts and role/ownership tests.


## Implementation status

The initial read-only endpoints in this contract are implemented on the android-mobile-readiness branch and have feature tests committed with them. They are not merged into main and have not been deployed. The remaining parent, student, owner and mobile-authentication contracts are future phases.

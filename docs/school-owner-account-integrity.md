# FindUrSch school-owner account integrity

School owners and parents are distinct account types. The admin API now rejects account-type conversion, scopes the owner and parent endpoints to their own user types, and blocks generic activation while a first-password invitation is pending. Password setup remains the activation path for invited owners.

The migration adds a PostgreSQL trigger to reject changing a school-owner account type while any school record references that account.

## Rollout

This is a source change on a review branch only. Run the feature tests and apply the migration in a disposable database first. Do not run the migration in production until the existing Laravel/Supabase migration-history drift has been reconciled.

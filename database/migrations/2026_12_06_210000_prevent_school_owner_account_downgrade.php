<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('schools')) {
            throw new RuntimeException('The account-type guard requires the users and schools tables.');
        }

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.prevent_school_owner_account_downgrade()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $function$
            BEGIN
                IF OLD.user_type = 'school_owner'
                    AND NEW.user_type IS DISTINCT FROM OLD.user_type
                    AND EXISTS (
                        SELECT 1 FROM public.schools WHERE owner_id = OLD.id
                    )
                THEN
                    RAISE EXCEPTION
                        'Cannot change the account type of school owner % while school records reference this account.',
                        OLD.id
                        USING ERRCODE = '23514';
                END IF;
                RETURN NEW;
            END;
            $function$;

            DROP TRIGGER IF EXISTS users_prevent_school_owner_downgrade ON public.users;

            CREATE TRIGGER users_prevent_school_owner_downgrade
            BEFORE UPDATE OF user_type ON public.users
            FOR EACH ROW
            EXECUTE FUNCTION public.prevent_school_owner_account_downgrade();
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS users_prevent_school_owner_downgrade ON public.users;
            DROP FUNCTION IF EXISTS public.prevent_school_owner_account_downgrade();
        SQL);
    }
};

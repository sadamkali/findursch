<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->where('key', 'font_display')->update([
            'value' => 'Plus Jakarta Sans', 'type' => 'string',
            'group' => 'branding', 'label' => 'Display Font',
        ]);
        DB::table('settings')->where('key', 'font_body')->update([
            'value' => 'Inter', 'type' => 'string',
            'group' => 'branding', 'label' => 'Body Font',
        ]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'font_display')->where('value', 'Plus Jakarta Sans')->update([
            'value' => 'DM Serif Display',
        ]);
    }
};

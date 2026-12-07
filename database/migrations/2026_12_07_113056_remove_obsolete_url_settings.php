<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The storefront and dashboard are served by one app now, so links are built with route()/url().
     */
    public function up(): void
    {
        DB::table('settings')->whereIn('key', ['storefront_url', 'dashboard_url'])->delete();
    }

    public function down(): void
    {
        //
    }
};

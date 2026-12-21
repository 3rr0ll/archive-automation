<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('google_search_console_accounts', function (Blueprint $table): void {
            $table->unsignedInteger('property_count')->nullable()->after('is_active');
            $table->unsignedInteger('domain_count')->nullable()->after('property_count');
            $table->unsignedInteger('property_limit')->nullable()->after('domain_count');
            $table->timestamp('properties_synced_at')->nullable()->after('property_limit');
        });
    }

    public function down(): void
    {
        Schema::table('google_search_console_accounts', function (Blueprint $table): void {
            $table->dropColumn([
                'property_count',
                'domain_count',
                'property_limit',
                'properties_synced_at',
            ]);
        });
    }
};

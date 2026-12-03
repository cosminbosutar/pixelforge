<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Correct amounts saved with the original cents-to-nanodollars conversion. */
    public function up(): void
    {
        // The previous conversion multiplied every cost by exactly 100.
        DB::statement('UPDATE generations SET estimated_nanos = estimated_nanos / 100, provider_nanos = provider_nanos / 100, charged_nanos = charged_nanos / 100');
    }

    /** The corrected billing amounts must not be reverted. */
    public function down(): void
    {
        // Reversing this would overcharge generations created after the fix.
    }
};

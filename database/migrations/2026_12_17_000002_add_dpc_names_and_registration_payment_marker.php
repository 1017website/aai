<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->string('dpc_one', 150)->nullable();
            $table->string('dpc_two', 150)->nullable();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->boolean('registration_payment')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('registration_payment');
        });

        Schema::table('memberships', function (Blueprint $table) {
            $table->dropColumn(['dpc_one', 'dpc_two']);
        });
    }
};

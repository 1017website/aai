<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('staff')->default(false);
        });

        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('legacy_id')->nullable()->unique();
            $table->string('stage')->default('screen')->index();
            $table->string('nia', 80)->nullable()->unique();
            $table->uuid('card_token')->nullable()->unique();
            $table->date('expires_on')->nullable();
            $table->boolean('directory_visible')->default(false);
            $table->string('city', 100)->nullable();
            $table->date('oath_on')->nullable();
            $table->string('oath_location')->nullable();
            $table->string('office')->nullable();
            $table->string('reference_one')->nullable();
            $table->string('reference_two')->nullable();
            $table->string('photo')->nullable();
            $table->string('identity')->nullable();
            $table->string('diploma')->nullable();
            $table->string('oath_document')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('membership_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending');
            $table->string('proof');
            $table->text('note')->nullable();
            $table->date('expires_on')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('category');
            $table->string('image');
            $table->string('summary');
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publications');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('memberships');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('staff'));
    }
};

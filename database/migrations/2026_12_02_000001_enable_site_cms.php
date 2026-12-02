<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_contents', function (Blueprint $table) {
            $table->string('key', 80)->primary();
            $table->json('data');
            $table->timestamps();
        });

        Schema::table('publications', function (Blueprint $table) {
            $table->boolean('is_published')->default(true);
            $table->boolean('is_starter')->default(false);
            $table->json('sections')->nullable();
            $table->string('alt')->nullable();
            $table->softDeletes();
        });

        foreach (array_reverse(config('aai_content.articles')) as $article) {
            DB::table('publications')->insertOrIgnore([
                'slug' => $article['slug'],
                'title' => $article['title'],
                'category' => $article['category'],
                'image' => $article['image'],
                'alt' => $article['alt'],
                'summary' => $article['summary'],
                'body' => implode("\n\n", array_column($article['sections'], 1)),
                'sections' => json_encode($article['sections'], JSON_THROW_ON_ERROR),
                'is_published' => true,
                'is_starter' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('publications')->where('is_starter', true)->delete();
        Schema::table('publications', function (Blueprint $table) {
            $table->dropColumn(['is_published', 'is_starter', 'sections', 'alt', 'deleted_at']);
        });
        Schema::dropIfExists('site_contents');
    }
};

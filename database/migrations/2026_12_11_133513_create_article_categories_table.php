<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kategori lama (dulu enum) yang disalin menjadi data. */
    private const DEFAULTS = [
        'tips-belanja' => 'Tips belanja',
        'inspirasi' => 'Inspirasi',
        'panduan-produk' => 'Panduan produk',
        'kabar-toko' => 'Kabar toko',
    ];

    public function up(): void
    {
        Schema::create('article_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('slug', 80)->unique();
            $table->timestamps();
        });

        $now = now();

        foreach (self::DEFAULTS as $slug => $name) {
            DB::table('article_categories')->insert([
                'name' => $name,
                'slug' => $slug,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('articles', function (Blueprint $table) {
            $table->foreignId('article_category_id')
                ->nullable()
                ->after('slug')
                ->constrained('article_categories')
                ->restrictOnDelete();
        });

        // Hubungkan artikel lama ke kategorinya berdasarkan nilai enum yang tersimpan.
        foreach (self::DEFAULTS as $slug => $name) {
            $id = DB::table('article_categories')->where('slug', $slug)->value('id');

            DB::table('articles')->where('category', $slug)->update(['article_category_id' => $id]);
        }

        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('category', 30)->default('tips-belanja')->after('slug')->index();
        });

        foreach (DB::table('article_categories')->get() as $category) {
            DB::table('articles')
                ->where('article_category_id', $category->id)
                ->update(['category' => substr($category->slug, 0, 30)]);
        }

        Schema::table('articles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('article_category_id');
        });

        Schema::dropIfExists('article_categories');
    }
};

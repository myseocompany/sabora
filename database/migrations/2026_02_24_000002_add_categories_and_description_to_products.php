<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name');
            $table->string('description')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
            $table->index(['tenant_id', 'created_at']);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedBigInteger('category_id')->nullable()->after('branch_id');
            $table->string('description')->nullable()->after('name');
            $table->index(['tenant_id', 'category_id']);
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('products', function (Blueprint $table): void {
                $table->foreign('category_id')->references('id')->on('categories')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropForeign(['category_id']);
            });
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex(['tenant_id', 'category_id']);
            $table->dropColumn(['category_id', 'description']);
        });

        Schema::dropIfExists('categories');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Names and texts are `{ru, tg}` JSON, prices are whole somoni.
     */
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $this->catalogColumns($table);
            $table->unsignedInteger('price');
            $table->boolean('is_highlighted')->default(false);
            $table->json('tagline');
            $table->json('description');
            $table->json('features');
        });

        Schema::create('extras', function (Blueprint $table) {
            $this->catalogColumns($table);
            $table->unsignedInteger('price');
            $table->json('description');
            $table->json('why')->nullable();
        });

        Schema::create('extra_package', function (Blueprint $table) {
            $table->foreignId('extra_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->primary(['extra_id', 'package_id']);
        });

        Schema::create('districts', function (Blueprint $table) {
            $this->catalogColumns($table);
        });

        Schema::create('mosques', function (Blueprint $table) {
            $this->catalogColumns($table);
            $table->foreignId('district_id')->constrained();
            $table->unsignedSmallInteger('janaza_offset_minutes')->default(0);
        });

        Schema::create('cemeteries', function (Blueprint $table) {
            $this->catalogColumns($table);
            $table->string('zone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cemeteries');
        Schema::dropIfExists('mosques');
        Schema::dropIfExists('districts');
        Schema::dropIfExists('extra_package');
        Schema::dropIfExists('extras');
        Schema::dropIfExists('packages');
    }

    private function catalogColumns(Blueprint $table): void
    {
        $table->id();
        $table->string('slug')->unique();
        $table->json('name');
        $table->unsignedSmallInteger('position')->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    }
};

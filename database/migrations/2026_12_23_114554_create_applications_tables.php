<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Prices are whole somoni, frozen at the moment they are agreed.
     */
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->string('public_id')->unique();
            $table->string('status')->index();
            $table->string('source');
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('gender');
            $table->string('age_group');
            $table->date('died_on')->nullable();
            $table->string('died_at_time', 5)->nullable();

            $table->string('pickup_location');
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedTinyInteger('floor')->nullable();
            $table->boolean('has_lift')->default(false);

            $table->dateTime('janaza_at')->nullable()->index();
            $table->string('janaza_prayer')->nullable();
            $table->foreignId('mosque_id')->nullable()->constrained();
            $table->foreignId('cemetery_id')->nullable()->constrained();
            $table->boolean('has_plot')->default(false);

            $table->foreignId('package_id')->constrained();
            $table->unsignedInteger('package_price');
            $table->unsignedInteger('total');
            $table->text('wishes')->nullable();

            $table->string('contact_name');
            $table->string('contact_phone');
            $table->string('contact_relation')->nullable();

            $table->string('cancel_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('application_extra', function (Blueprint $table) {
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('extra_id')->constrained();
            $table->unsignedInteger('price');
            $table->primary(['application_id', 'extra_id']);
        });

        Schema::create('application_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('application_status_changes');
        Schema::dropIfExists('application_extra');
        Schema::dropIfExists('applications');
    }
};

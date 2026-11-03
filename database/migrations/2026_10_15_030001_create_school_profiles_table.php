<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('school_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->default('MTs SA Raudhotut Tholibin Kembaran');
            $table->string('official_name', 200)->default('MTsS SA Raudhotut Tholibin Kembaran');
            $table->string('npsn', 20)->default('20363426');
            $table->string('school_status', 50)->default('Swasta');
            $table->date('founded_date')->nullable()->default('2010-10-20');
            $table->string('logo', 255)->nullable();
            $table->text('address');
            $table->string('email', 150);
            $table->string('phone', 30);
            $table->string('service_hours', 150);
            $table->json('social_links')->nullable();
            $table->text('welcome_message');
            $table->string('headmaster_name', 150);
            $table->string('headmaster_photo', 255)->nullable();
            $table->text('history');
            $table->text('vision');
            $table->text('mission');
            $table->string('org_structure_image', 255)->nullable();
            $table->string('accreditation', 10)->default('B');
            $table->string('accreditation_sk', 100)->nullable()->default('137/BAP-SM/X/2014');
            $table->string('treasurer_name', 150);
            $table->text('ppdb_requirements');
            $table->text('ppdb_flow');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_profiles');
    }
};

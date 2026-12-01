<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->insertOrIgnore([
            'role_name' => 'Dokter Radiologi',
        ]);

        Schema::create('radiology_types', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name', 150)->unique();
            $table->string('modality', 50);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('radiology_orders', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('exam_number', 32)->unique();
            $table->unsignedInteger('consultation_id');
            $table->integer('patient_id');
            $table->integer('referring_doctor_id');
            $table->unsignedInteger('radiology_type_id');
            $table->integer('requested_by_user_id');
            $table->integer('scheduled_by_user_id')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->text('clinical_notes')->nullable();
            $table->string('status', 32)->default('Menunggu konfirmasi');
            $table->timestamps();

            $table->foreign('consultation_id', 'fk_radiology_orders_consultation')
                ->references('id')
                ->on('doctor_consultations')
                ->restrictOnDelete();
            $table->foreign('patient_id', 'fk_radiology_orders_patient')
                ->references('id')
                ->on('patient_profiles')
                ->restrictOnDelete();
            $table->foreign('referring_doctor_id', 'fk_radiology_orders_referring_doctor')
                ->references('id')
                ->on('doctors')
                ->restrictOnDelete();
            $table->foreign('radiology_type_id', 'fk_radiology_orders_type')
                ->references('id')
                ->on('radiology_types')
                ->restrictOnDelete();
            $table->foreign('requested_by_user_id', 'fk_radiology_orders_requested_by')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
            $table->foreign('scheduled_by_user_id', 'fk_radiology_orders_scheduled_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
            $table->index(['status', 'scheduled_at'], 'idx_radiology_orders_queue');
            $table->index(['patient_id', 'created_at'], 'idx_radiology_orders_patient');
        });

        Schema::create('radiology_examinations', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('radiology_order_id')->unique();
            $table->integer('verified_by_user_id');
            $table->timestamp('patient_verified_at');
            $table->integer('performed_by_user_id')->nullable();
            $table->text('examination_notes')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->foreign('radiology_order_id', 'fk_radiology_examinations_order')
                ->references('id')
                ->on('radiology_orders')
                ->restrictOnDelete();
            $table->foreign('verified_by_user_id', 'fk_radiology_examinations_verified_by')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
            $table->foreign('performed_by_user_id', 'fk_radiology_examinations_performed_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });

        Schema::create('radiology_results', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('radiology_examination_id')->unique();
            $table->text('description');
            $table->text('conclusion');
            $table->integer('drafted_by_doctor_id')->nullable();
            $table->integer('drafted_by_user_id')->nullable();
            $table->integer('validated_by_doctor_id')->nullable();
            $table->integer('validated_by_user_id')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->foreign('radiology_examination_id', 'fk_radiology_results_examination')
                ->references('id')
                ->on('radiology_examinations')
                ->restrictOnDelete();
            $table->foreign('drafted_by_doctor_id', 'fk_radiology_results_drafted_doctor')
                ->references('id')
                ->on('doctors')
                ->nullOnDelete();
            $table->foreign('drafted_by_user_id', 'fk_radiology_results_drafted_user')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
            $table->foreign('validated_by_doctor_id', 'fk_radiology_results_validated_doctor')
                ->references('id')
                ->on('doctors')
                ->nullOnDelete();
            $table->foreign('validated_by_user_id', 'fk_radiology_results_validated_user')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });

        Schema::create('radiology_images', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('radiology_examination_id');
            $table->string('storage_path', 255)->unique();
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedInteger('file_size');
            $table->integer('uploaded_by_user_id');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('radiology_examination_id', 'fk_radiology_images_examination')
                ->references('id')
                ->on('radiology_examinations')
                ->restrictOnDelete();
            $table->foreign('uploaded_by_user_id', 'fk_radiology_images_uploaded_by')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
            $table->index(['radiology_examination_id', 'created_at'], 'idx_radiology_images_exam');
        });

        DB::table('radiology_types')->insertOrIgnore([
            ['name' => 'Rontgen umum', 'modality' => 'X-Ray', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Ultrasonografi', 'modality' => 'USG', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'CT Scan', 'modality' => 'CT', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'MRI', 'modality' => 'MRI', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('radiology_images');
        Schema::dropIfExists('radiology_results');
        Schema::dropIfExists('radiology_examinations');
        Schema::dropIfExists('radiology_orders');
        Schema::dropIfExists('radiology_types');

        DB::table('roles')
            ->where('role_name', 'Dokter Radiologi')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('users')
                    ->whereColumn('users.role_id', 'roles.id');
            })
            ->delete();
    }
};

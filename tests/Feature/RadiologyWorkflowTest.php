<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RadiologyWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('roles', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('role_name')->unique();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('role_id');
            $table->string('email')->unique();
            $table->string('password_hash');
            $table->boolean('is_active')->default(true);
        });
        Schema::create('patient_profiles', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('medical_record_number')->nullable();
            $table->string('national_id')->nullable();
            $table->string('full_name');
            $table->string('phone_number')->nullable();
            $table->string('gender', 1)->nullable();
            $table->date('birth_date')->nullable();
            $table->text('address')->nullable();
        });
        Schema::create('departments', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
        });
        Schema::create('doctors', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('department_id');
            $table->string('full_name');
            $table->string('specialization')->nullable();
        });
        Schema::create('doctor_schedules', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('doctor_id');
            $table->string('day_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('quota_limit');
        });
        Schema::create('appointments', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('booking_code')->unique();
            $table->unsignedInteger('patient_id');
            $table->unsignedInteger('doctor_schedule_id');
            $table->date('appointment_date');
            $table->unsignedInteger('queue_number');
            $table->text('initial_complaint')->nullable();
            $table->string('consultation_type')->default('In-Person');
            $table->string('status');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('doctor_consultations', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('appointment_id')->unique();
            $table->unsignedInteger('patient_id');
            $table->unsignedInteger('doctor_id');
            $table->text('diagnosis');
            $table->text('treatment_plan');
            $table->string('disposition')->nullable();
            $table->unsignedInteger('referral_department_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('inpatient_nursing_treatments', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('patient_id');
            $table->string('treatment_name');
            $table->text('notes')->nullable();
            $table->unsignedInteger('recorded_by_user_id');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('radiology_types', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name')->unique();
            $table->string('modality');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('radiology_orders', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('exam_number')->unique();
            $table->unsignedInteger('consultation_id');
            $table->unsignedInteger('patient_id');
            $table->unsignedInteger('referring_doctor_id');
            $table->unsignedInteger('radiology_type_id');
            $table->unsignedInteger('requested_by_user_id');
            $table->unsignedInteger('scheduled_by_user_id')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->text('clinical_notes')->nullable();
            $table->string('status');
            $table->timestamps();
        });
        Schema::create('radiology_examinations', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('radiology_order_id')->unique();
            $table->unsignedInteger('verified_by_user_id');
            $table->timestamp('patient_verified_at');
            $table->unsignedInteger('performed_by_user_id')->nullable();
            $table->text('examination_notes')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('radiology_results', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('radiology_examination_id')->unique();
            $table->text('description');
            $table->text('conclusion');
            $table->unsignedInteger('drafted_by_doctor_id')->nullable();
            $table->unsignedInteger('drafted_by_user_id')->nullable();
            $table->unsignedInteger('validated_by_doctor_id')->nullable();
            $table->unsignedInteger('validated_by_user_id')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
        Schema::create('radiology_images', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('radiology_examination_id');
            $table->string('storage_path')->unique();
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedInteger('file_size');
            $table->unsignedInteger('uploaded_by_user_id');
            $table->timestamp('created_at')->useCurrent();
        });

        DB::table('roles')->insert([
            ['role_name' => 'Admin'],
            ['role_name' => 'Perawat'],
            ['role_name' => 'Dokter'],
            ['role_name' => 'Dokter Radiologi'],
        ]);
    }

    public function test_radiology_workflow_enforces_roles_and_publishes_results_to_the_referring_doctor(): void
    {
        Storage::fake('local');
        $admin = $this->createUser('Admin');
        $nurse = $this->createUser('Perawat');
        $referringDoctor = $this->createUser('Dokter');
        $radiologist = $this->createUser('Dokter Radiologi');
        $referringDoctorId = $this->createDoctor($referringDoctor, 'Dr. Pengirim');
        $radiologistId = $this->createDoctor($radiologist, 'Dr. Radiologi');
        $patientId = DB::table('patient_profiles')->insertGetId([
            'medical_record_number' => 'RM-000001',
            'full_name' => 'Pasien Radiologi',
            'gender' => 'P',
            'birth_date' => '1990-01-01',
            'address' => 'Jalan Sehat',
        ]);
        $scheduleId = DB::table('doctor_schedules')->insertGetId([
            'doctor_id' => $referringDoctorId,
            'day_of_week' => 'Senin',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'quota_limit' => 20,
        ]);
        $appointmentId = DB::table('appointments')->insertGetId([
            'booking_code' => 'REG-000001',
            'patient_id' => $patientId,
            'doctor_schedule_id' => $scheduleId,
            'appointment_date' => Carbon::today()->toDateString(),
            'queue_number' => 1,
            'initial_complaint' => 'Batuk berkepanjangan',
            'status' => 'Completed',
        ]);
        $consultationId = DB::table('doctor_consultations')->insertGetId([
            'appointment_id' => $appointmentId,
            'patient_id' => $patientId,
            'doctor_id' => $referringDoctorId,
            'diagnosis' => 'Batuk berkepanjangan',
            'treatment_plan' => 'Pemeriksaan penunjang',
            'disposition' => 'Rawat Jalan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $typeId = DB::table('radiology_types')->insertGetId([
            'name' => 'Rontgen Thorax',
            'modality' => 'X-Ray',
            'is_active' => true,
        ]);
        $orderId = DB::table('radiology_orders')->insertGetId([
            'exam_number' => 'RAD-'.now()->format('Ymd').'-00000001',
            'consultation_id' => $consultationId,
            'patient_id' => $patientId,
            'referring_doctor_id' => $referringDoctorId,
            'radiology_type_id' => $typeId,
            'requested_by_user_id' => $referringDoctor->id,
            'clinical_notes' => 'Evaluasi paru.',
            'status' => 'Menunggu konfirmasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('staff.radiology.dashboard'))
            ->assertOk()
            ->assertSeeText('Dashboard Radiologi')
            ->assertSeeText('Dashboard Utama')
            ->assertSeeText('RAD-'.now()->format('Ymd').'-00000001');
        $this->actingAs($referringDoctor)
            ->get(route('staff.radiology.dashboard'))
            ->assertForbidden();
        $this->actingAs($nurse)
            ->post(route('staff.radiology.orders.schedule', $orderId), [
                'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('staff.radiology.orders.schedule', $orderId), [
                'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('staff.radiology.orders.show', $orderId));
        $this->assertDatabaseHas('radiology_orders', ['id' => $orderId, 'status' => 'Terjadwal']);

        $this->actingAs($admin)
            ->post(route('staff.radiology.orders.queue', $orderId))
            ->assertRedirect(route('staff.radiology.orders.show', $orderId));
        $this->assertDatabaseHas('radiology_orders', ['id' => $orderId, 'status' => 'Menunggu pemeriksaan']);
        $this->actingAs($admin)
            ->get(route('staff.radiology.orders.show', $orderId))
            ->assertOk()
            ->assertSeeText('Jadwal dan Antrean')
            ->assertSeeText('Pasien Radiologi');

        $this->actingAs($nurse)
            ->post(route('staff.radiology.orders.verify', $orderId), ['patient_identifier' => 'RM-000002'])
            ->assertSessionHasErrors('patient_identifier');
        $this->assertDatabaseHas('radiology_orders', ['id' => $orderId, 'status' => 'Menunggu pemeriksaan']);

        $this->actingAs($nurse)
            ->post(route('staff.radiology.orders.verify', $orderId), ['patient_identifier' => 'RM-000001'])
            ->assertRedirect(route('staff.radiology.orders.show', $orderId));
        $this->assertDatabaseHas('radiology_orders', ['id' => $orderId, 'status' => 'Sedang diperiksa']);
        $this->actingAs($nurse)
            ->get(route('staff.radiology.orders.show', $orderId))
            ->assertOk()
            ->assertSeeText('Selesaikan pemeriksaan');

        $this->actingAs($nurse)
            ->post(route('staff.radiology.orders.interpretation', $orderId), [
                'description' => 'Deskripsi tidak sah',
                'conclusion' => 'Kesimpulan tidak sah',
            ])
            ->assertForbidden();

        $this->actingAs($nurse)
            ->post(route('staff.radiology.orders.complete', $orderId), [
                'examination_notes' => 'Pemeriksaan selesai.',
                'images' => [UploadedFile::fake()->createWithContent(
                    'rontgen.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/fZUAAAAASUVORK5CYII='),
                )],
            ])
            ->assertRedirect(route('staff.radiology.orders.show', $orderId));
        $this->assertDatabaseHas('radiology_orders', ['id' => $orderId, 'status' => 'Selesai diperiksa']);
        $image = DB::table('radiology_images')->first();

        $this->actingAs($referringDoctor)
            ->get(route('staff.radiology.images.show', $image->id))
            ->assertNotFound();

        $this->actingAs($radiologist)
            ->post(route('staff.radiology.orders.interpretation', $orderId), [
                'description' => 'Lapangan paru dalam batas normal.',
                'conclusion' => 'Tidak tampak kelainan radiologis akut.',
            ])
            ->assertRedirect(route('staff.radiology.orders.show', $orderId));
        $this->assertDatabaseHas('radiology_orders', ['id' => $orderId, 'status' => 'Menunggu interpretasi']);
        $this->actingAs($radiologist)
            ->get(route('staff.radiology.orders.show', $orderId))
            ->assertOk()
            ->assertSeeText('Validasi dan terbitkan');

        $this->actingAs($radiologist)
            ->post(route('staff.radiology.orders.publish', $orderId))
            ->assertRedirect(route('staff.radiology.orders.show', $orderId));
        $this->assertDatabaseHas('radiology_orders', ['id' => $orderId, 'status' => 'Hasil diterbitkan']);
        $this->assertDatabaseHas('radiology_results', [
            'validated_by_doctor_id' => $radiologistId,
            'validated_by_user_id' => $radiologist->id,
        ]);

        $this->actingAs($referringDoctor)
            ->get(route('staff.radiology.images.show', $image->id))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($referringDoctor)
            ->get(route('staff.medical-records.show', $patientId))
            ->assertOk()
            ->assertSeeText('Hasil pemeriksaan radiologi')
            ->assertSeeText('Tidak tampak kelainan radiologis akut.')
            ->assertSeeText('Dr. Radiologi');
    }

    public function test_admin_can_manage_radiology_types_but_nurses_cannot(): void
    {
        $admin = $this->createUser('Admin');
        $nurse = $this->createUser('Perawat');

        $this->actingAs($admin)
            ->post(route('staff.radiology.types.store'), [
                'name' => 'Ultrasonografi Abdomen',
                'modality' => 'USG',
                'description' => 'Pemeriksaan abdomen.',
            ])
            ->assertRedirect(route('staff.radiology.types.index'));
        $type = DB::table('radiology_types')->where('name', 'Ultrasonografi Abdomen')->first();

        $this->actingAs($admin)
            ->get(route('staff.radiology.types.index'))
            ->assertOk()
            ->assertSee('value="Ultrasonografi Abdomen"', false);
        $this->actingAs($nurse)
            ->patch(route('staff.radiology.types.availability', $type->id))
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('staff.radiology.types.availability', $type->id))
            ->assertRedirect(route('staff.radiology.types.index'));
        $this->assertDatabaseHas('radiology_types', ['id' => $type->id, 'is_active' => false]);
    }

    private function createUser(string $roleName): User
    {
        $roleId = DB::table('roles')->where('role_name', $roleName)->value('id');
        $userId = DB::table('users')->insertGetId([
            'role_id' => $roleId,
            'email' => strtolower(str_replace(' ', '-', $roleName)).'-'.bin2hex(random_bytes(4)).'@example.com',
            'password_hash' => Hash::make('password123'),
            'is_active' => true,
        ]);

        return User::query()->findOrFail($userId);
    }

    private function createDoctor(User $user, string $name): int
    {
        $departmentId = DB::table('departments')->insertGetId(['name' => 'Radiologi']);

        return DB::table('doctors')->insertGetId([
            'user_id' => $user->id,
            'department_id' => $departmentId,
            'full_name' => $name,
            'specialization' => 'Radiologi',
        ]);
    }
}

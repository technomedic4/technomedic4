<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MedicalRecordWorkflowTest extends TestCase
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
            $table->string('phone_number')->nullable();
            $table->string('password_hash');
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('patient_profiles', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('medical_record_number')->nullable();
            $table->string('national_id', 16)->nullable();
            $table->string('full_name');
            $table->string('phone_number', 20)->nullable();
            $table->string('emergency_contact', 20)->nullable();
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
            $table->text('examination_findings')->nullable();
            $table->text('treatment_plan');
            $table->string('disposition', 20)->nullable();
            $table->unsignedInteger('referral_department_id')->nullable();
            $table->text('referral_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('inpatient_nursing_treatments', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('admission_id');
            $table->unsignedInteger('patient_id');
            $table->string('treatment_name', 150);
            $table->text('notes')->nullable();
            $table->unsignedInteger('recorded_by_user_id');
            $table->unsignedInteger('bill_item_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('inpatient_admissions', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('patient_id');
            $table->unsignedInteger('appointment_id')->nullable();
            $table->string('room_number', 30)->nullable();
            $table->string('bed_number', 30)->nullable();
            $table->text('admission_reason');
            $table->timestamp('admitted_at');
            $table->timestamp('discharged_at')->nullable();
            $table->timestamp('doctor_discharge_approved_at')->nullable();
        });

        Schema::create('patient_care_updates', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('patient_id');
            $table->unsignedInteger('inpatient_admission_id')->nullable();
            $table->string('update_status')->nullable();
            $table->decimal('temperature_celsius', 4, 1)->nullable();
            $table->string('blood_pressure', 15)->nullable();
            $table->unsignedSmallInteger('pulse_rate')->nullable();
            $table->unsignedSmallInteger('respiratory_rate')->nullable();
            $table->unsignedTinyInteger('oxygen_saturation')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('laboratory_orders', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('patient_id');
            $table->text('requested_tests');
            $table->text('clinical_notes')->nullable();
            $table->string('status', 20)->default('Pending');
            $table->text('results')->nullable();
            $table->text('result_notes')->nullable();
            $table->timestamp('resulted_at')->nullable();
        });

        Schema::create('laboratory_results', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('laboratory_order_id');
            $table->string('parameter_name');
            $table->string('result_value');
            $table->string('unit')->nullable();
            $table->string('reference_range')->nullable();
            $table->string('interpretation')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
        });

        Schema::create('radiology_types', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('modality');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('radiology_orders', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('exam_number');
            $table->unsignedInteger('consultation_id');
            $table->unsignedInteger('patient_id');
            $table->unsignedInteger('referring_doctor_id');
            $table->unsignedInteger('radiology_type_id');
            $table->unsignedInteger('requested_by_user_id');
            $table->timestamp('scheduled_at')->nullable();
            $table->string('status');
        });

        Schema::create('radiology_examinations', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('radiology_order_id');
        });

        Schema::create('radiology_results', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('radiology_examination_id');
            $table->text('description');
            $table->text('conclusion');
            $table->unsignedInteger('validated_by_doctor_id')->nullable();
            $table->timestamp('published_at')->nullable();
        });

        Schema::create('radiology_images', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('radiology_examination_id');
            $table->string('original_name');
        });

        Schema::create('prescriptions', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('consultation_id');
            $table->unsignedInteger('patient_id');
            $table->unsignedInteger('doctor_id');
            $table->unsignedInteger('bill_id');
            $table->timestamp('dispensed_at')->nullable();
        });

        Schema::create('prescription_items', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('prescription_id');
            $table->string('medicine_name');
            $table->string('strength')->nullable();
            $table->string('dosage_form')->nullable();
            $table->string('unit');
            $table->unsignedInteger('quantity');
            $table->string('dosage');
            $table->text('instructions');
        });

        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function test_receptionist_can_search_for_a_patient_and_open_their_medical_record(): void
    {
        $user = $this->createUser('Resepsionis');
        $patientId = $this->createPatient('Maya Pasien', 'RM-00000042');
        [$doctorId, $scheduleId] = $this->createDoctorSchedule('Dr. Farid');
        $appointmentId = $this->createAppointment($patientId, $scheduleId, 'Completed', 'Demam 3 hari');

        $referralDepartmentId = DB::table('departments')->insertGetId(['name' => 'Kardiologi']);

        DB::table('doctor_consultations')->insert([
            'appointment_id' => $appointmentId,
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
            'diagnosis' => 'Infeksi saluran pernapasan atas',
            'treatment_plan' => 'Istirahat dan obat sesuai kebutuhan.',
            'disposition' => 'Rawat Jalan',
            'referral_department_id' => $referralDepartmentId,
            'notes' => 'Kontrol kembali jika tidak membaik.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('staff.medical-records.index', ['search' => 'RM-00000042']))
            ->assertOk()
            ->assertSeeText('Maya Pasien')
            ->assertSeeText('RM-00000042');

        $this->actingAs($user)
            ->get(route('staff.medical-records.show', $patientId))
            ->assertOk()
            ->assertSeeText('Maya Pasien')
            ->assertSeeText('Infeksi saluran pernapasan atas')
            ->assertSeeText('Rawat Jalan')
            ->assertSeeText('Kardiologi');
    }

    public function test_doctor_can_view_nursing_treatments_for_only_the_selected_patient(): void
    {
        $doctor = $this->createUser('Dokter');
        $nurse = $this->createUser('Perawat');
        $patientId = $this->createPatient('Maya Pasien', 'RM-00000042');
        $otherPatientId = $this->createPatient('Pasien Lain', 'RM-00000043');

        DB::table('inpatient_nursing_treatments')->insert([
            [
                'admission_id' => 1,
                'patient_id' => $patientId,
                'treatment_name' => 'Perawatan luka',
                'notes' => 'Luka dibersihkan dan ditutup perban.',
                'recorded_by_user_id' => $nurse->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'admission_id' => 2,
                'patient_id' => $otherPatientId,
                'treatment_name' => 'Tindakan pasien lain',
                'notes' => 'Catatan pasien lain.',
                'recorded_by_user_id' => $nurse->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($doctor)
            ->get(route('staff.medical-records.show', $patientId))
            ->assertOk()
            ->assertSeeText('Riwayat tindakan perawat')
            ->assertSeeText('Perawatan luka')
            ->assertSeeText('Luka dibersihkan dan ditutup perban.')
            ->assertSeeText($nurse->email)
            ->assertDontSeeText('Tindakan pasien lain')
            ->assertDontSeeText('Catatan pasien lain.');
    }

    public function test_staff_can_view_and_download_a_medical_record_pdf(): void
    {
        $staff = $this->createUser('Resepsionis');
        $patientId = $this->createPatient('Maya Pasien', 'RM-00000042');
        [$doctorId, $scheduleId] = $this->createDoctorSchedule('Dr. Farid');
        $appointmentId = $this->createAppointment($patientId, $scheduleId, 'Completed', 'Demam sejak kemarin');

        $consultationId = DB::table('doctor_consultations')->insertGetId([
            'appointment_id' => $appointmentId,
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
            'diagnosis' => 'Infeksi saluran pernapasan',
            'examination_findings' => 'Tenggorokan sedikit kemerahan.',
            'treatment_plan' => 'Istirahat dan kontrol bila belum membaik.',
            'disposition' => 'Rawat Jalan',
            'notes' => 'Kondisi stabil.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $prescriptionId = DB::table('prescriptions')->insertGetId([
            'consultation_id' => $consultationId,
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
            'bill_id' => 1,
        ]);
        DB::table('prescription_items')->insert([
            'prescription_id' => $prescriptionId,
            'medicine_name' => 'Paracetamol',
            'strength' => '500 mg',
            'dosage_form' => 'Tablet',
            'unit' => 'tablet',
            'quantity' => 10,
            'dosage' => '3 kali sehari',
            'instructions' => 'Diminum sesudah makan.',
        ]);
        $admissionId = DB::table('inpatient_admissions')->insertGetId([
            'patient_id' => $patientId,
            'admission_reason' => 'Observasi lanjutan',
            'admitted_at' => now(),
        ]);
        DB::table('patient_care_updates')->insert([
            'patient_id' => $patientId,
            'inpatient_admission_id' => $admissionId,
            'update_status' => 'Stabil',
            'temperature_celsius' => 36.8,
            'blood_pressure' => '120/80',
            'pulse_rate' => 72,
            'respiratory_rate' => 16,
            'oxygen_saturation' => 98,
            'notes' => 'Pasien beristirahat.',
            'created_at' => now(),
        ]);
        DB::table('inpatient_nursing_treatments')->insert([
            'admission_id' => $admissionId,
            'patient_id' => $patientId,
            'treatment_name' => 'Pemeriksaan tanda vital',
            'recorded_by_user_id' => $staff->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $laboratoryOrderId = DB::table('laboratory_orders')->insertGetId([
            'patient_id' => $patientId,
            'requested_tests' => 'Pemeriksaan darah',
            'result_notes' => 'Hasil dalam batas wajar.',
            'resulted_at' => now(),
        ]);
        DB::table('laboratory_results')->insert([
            'laboratory_order_id' => $laboratoryOrderId,
            'parameter_name' => 'Hemoglobin',
            'result_value' => '13.5',
            'unit' => 'g/dL',
            'reference_range' => '12-16',
            'interpretation' => 'Normal',
            'sort_order' => 1,
        ]);

        $this->actingAs($staff)
            ->get(route('staff.medical-records.report', $patientId))
            ->assertOk()
            ->assertSeeText('RINGKASAN REKAM MEDIS PASIEN')
            ->assertSeeText('Keluhan utama')
            ->assertSeeText('Tenggorokan sedikit kemerahan.')
            ->assertSeeText('Paracetamol')
            ->assertSeeText('Pemeriksaan tanda vital')
            ->assertSeeText('Hemoglobin');

        $viewPdf = $this->actingAs($staff)
            ->get(route('staff.medical-records.pdf', $patientId))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        self::assertStringContainsString('inline', $viewPdf->headers->get('content-disposition'));
        self::assertStringStartsWith('%PDF-', $viewPdf->getContent());

        $downloadPdf = $this->actingAs($staff)
            ->get(route('staff.medical-records.pdf.download', $patientId))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        self::assertStringContainsString('attachment', $downloadPdf->headers->get('content-disposition'));
        self::assertStringStartsWith('%PDF-', $downloadPdf->getContent());
    }

    public function test_mobile_patient_can_view_or_download_only_their_medical_record_pdf(): void
    {
        $patientUser = $this->createUser('Pasien');
        $patientId = $this->createPatient('Maya Pasien', 'RM-00000042');
        DB::table('patient_profiles')->where('id', $patientId)->update(['user_id' => $patientUser->id]);
        $otherPatientId = $this->createPatient('Pasien Lain', 'RM-00000043');
        $token = $patientUser->createToken('test-mobile')->plainTextToken;

        $this->withToken($token)
            ->getJson("/api/v1/patients/{$patientId}/medical-records")
            ->assertOk()
            ->assertJsonPath('data.medical_record_pdf.view_url', route(
                'api.v1.patients.medical-records.pdf',
                ['patient' => $patientId],
            ))
            ->assertJsonPath('data.medical_record_pdf.download_url', route(
                'api.v1.patients.medical-records.pdf',
                ['patient' => $patientId, 'download' => 1],
            ));

        $viewPdf = $this->withToken($token)
            ->get("/api/v1/patients/{$patientId}/medical-records/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        self::assertStringContainsString('inline', $viewPdf->headers->get('content-disposition'));
        self::assertStringStartsWith('%PDF-', $viewPdf->getContent());

        $downloadPdf = $this->withToken($token)
            ->get("/api/v1/patients/{$patientId}/medical-records/pdf?download=1")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        self::assertStringContainsString('attachment', $downloadPdf->headers->get('content-disposition'));
        self::assertStringStartsWith('%PDF-', $downloadPdf->getContent());

        $this->withToken($token)
            ->get("/api/v1/patients/{$otherPatientId}/medical-records/pdf")
            ->assertNotFound();
    }

    private function createUser(string $roleName): User
    {
        $roleId = DB::table('roles')->where('role_name', $roleName)->value('id')
            ?? DB::table('roles')->insertGetId(['role_name' => $roleName]);

        $userId = DB::table('users')->insertGetId([
            'role_id' => $roleId,
            'email' => strtolower($roleName).'-'.bin2hex(random_bytes(4)).'@example.com',
            'phone_number' => '081234567890',
            'password_hash' => Hash::make('password123'),
            'is_active' => true,
            'created_at' => now(),
        ]);

        return User::query()->findOrFail($userId);
    }

    private function createPatient(string $name, string $mrn = 'RM-00000001'): int
    {
        return DB::table('patient_profiles')->insertGetId([
            'user_id' => null,
            'medical_record_number' => $mrn,
            'national_id' => '3201010101010001',
            'full_name' => $name,
            'phone_number' => '081200011122',
            'emergency_contact' => '081200011123',
            'gender' => 'P',
            'birth_date' => '1995-01-15',
            'address' => 'Jl. Melati No. 5',
        ]);
    }

    private function createDoctorSchedule(string $doctorName): array
    {
        $departmentId = DB::table('departments')->insertGetId(['name' => 'Umum']);
        $doctorId = DB::table('doctors')->insertGetId([
            'user_id' => 1,
            'department_id' => $departmentId,
            'full_name' => $doctorName,
        ]);
        $scheduleId = DB::table('doctor_schedules')->insertGetId([
            'doctor_id' => $doctorId,
            'day_of_week' => 'Senin',
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'quota_limit' => 10,
        ]);

        return [$doctorId, $scheduleId];
    }

    private function createAppointment(int $patientId, int $scheduleId, string $status, string $complaint): int
    {
        return DB::table('appointments')->insertGetId([
            'booking_code' => 'BK-'.uniqid(),
            'patient_id' => $patientId,
            'doctor_schedule_id' => $scheduleId,
            'appointment_date' => now()->toDateString(),
            'queue_number' => 1,
            'initial_complaint' => $complaint,
            'consultation_type' => 'In-Person',
            'status' => $status,
            'created_at' => now(),
        ]);
    }
}

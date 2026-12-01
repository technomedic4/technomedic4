<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Support\MedicalRecordPdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class MedicalRecordController extends Controller
{
    public function pdf(int $patient, MedicalRecordPdf $medicalRecordPdf): Response
    {
        return $medicalRecordPdf->response($patient);
    }

    public function report(int $patient, MedicalRecordPdf $medicalRecordPdf): View
    {
        return view('staff.medical-records.report', $medicalRecordPdf->data($patient));
    }

    public function downloadPdf(int $patient, MedicalRecordPdf $medicalRecordPdf): Response
    {
        return $medicalRecordPdf->response($patient, true);
    }

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));

        $patients = DB::table('patient_profiles')
            ->select(['id', 'medical_record_number', 'full_name', 'national_id', 'phone_number', 'gender'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('medical_record_number', 'like', '%'.$search.'%')
                        ->orWhere('national_id', 'like', '%'.$search.'%')
                        ->orWhere('phone_number', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('full_name')
            ->paginate(15)
            ->withQueryString();

        return view('staff.medical-records.index', compact('patients', 'search'));
    }

    public function show(int $patient): View
    {
        $patientRecord = DB::table('patient_profiles')
            ->where('id', $patient)
            ->first();

        abort_if($patientRecord === null, 404, 'Pasien tidak ditemukan.');

        $query = DB::table('appointments as appointments')
            ->join('doctor_schedules as schedules', 'schedules.id', '=', 'appointments.doctor_schedule_id')
            ->join('doctors', 'doctors.id', '=', 'schedules.doctor_id')
            ->join('departments', 'departments.id', '=', 'doctors.department_id')
            ->where('appointments.patient_id', $patient)
            ->select([
                'appointments.id',
                'appointments.booking_code',
                'appointments.appointment_date',
                'appointments.queue_number',
                'appointments.status',
                'appointments.initial_complaint',
                'appointments.consultation_type',
                'doctors.full_name as doctor_name',
                'departments.name as department_name',
                'schedules.start_time',
            ]);

        if (Schema::hasTable('doctor_consultations')) {
            $query->leftJoin('doctor_consultations as consultations', 'consultations.appointment_id', '=', 'appointments.id')
                ->leftJoin('departments as referral_departments', 'referral_departments.id', '=', 'consultations.referral_department_id')
                ->addSelect([
                    'consultations.diagnosis',
                    'consultations.treatment_plan',
                    'consultations.disposition',
                    'referral_departments.name as referral_department_name',
                    'consultations.notes',
                    'consultations.created_at as consultation_created_at',
                ]);
        }

        $records = $query
            ->orderByDesc('appointments.appointment_date')
            ->orderByDesc('appointments.id')
            ->get();

        $nursingTreatments = DB::table('inpatient_nursing_treatments as treatments')
            ->leftJoin('users', 'users.id', '=', 'treatments.recorded_by_user_id')
            ->where('treatments.patient_id', $patient)
            ->select([
                'treatments.treatment_name',
                'treatments.notes',
                'treatments.created_at',
                'users.email as recorded_by',
            ])
            ->orderByDesc('treatments.created_at')
            ->orderByDesc('treatments.id')
            ->get();

        $radiologyOrders = DB::table('radiology_orders as orders')
            ->join('radiology_examinations as examinations', 'examinations.radiology_order_id', '=', 'orders.id')
            ->join('radiology_results as results', 'results.radiology_examination_id', '=', 'examinations.id')
            ->join('radiology_types as types', 'types.id', '=', 'orders.radiology_type_id')
            ->join('doctors as referring_doctors', 'referring_doctors.id', '=', 'orders.referring_doctor_id')
            ->join('doctors as validating_doctors', 'validating_doctors.id', '=', 'results.validated_by_doctor_id')
            ->where('orders.patient_id', $patient)
            ->where('orders.status', 'Hasil diterbitkan')
            ->whereNotNull('results.published_at')
            ->select([
                'orders.id',
                'orders.exam_number',
                'orders.scheduled_at',
                'types.name as examination_name',
                'types.modality',
                'referring_doctors.full_name as referring_doctor_name',
                'validating_doctors.full_name as validating_doctor_name',
                'results.description',
                'results.conclusion',
                'results.published_at',
            ])
            ->orderByDesc('results.published_at')
            ->get();
        $radiologyImages = DB::table('radiology_images as images')
            ->join('radiology_examinations as examinations', 'examinations.id', '=', 'images.radiology_examination_id')
            ->whereIn('examinations.radiology_order_id', $radiologyOrders->pluck('id'))
            ->select([
                'examinations.radiology_order_id',
                'images.id',
                'images.original_name',
            ])
            ->orderBy('images.id')
            ->get()
            ->groupBy('radiology_order_id');

        return view('staff.medical-records.show', [
            'patient' => $patientRecord,
            'records' => $records,
            'nursingTreatments' => $nursingTreatments,
            'radiologyOrders' => $radiologyOrders,
            'radiologyImages' => $radiologyImages,
        ]);
    }
}

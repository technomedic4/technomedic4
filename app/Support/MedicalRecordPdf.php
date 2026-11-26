<?php

namespace App\Support;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class MedicalRecordPdf
{
    public function data(int $patientId): array
    {
        $patient = DB::table('patient_profiles')->where('id', $patientId)->first();
        abort_if($patient === null, 404, 'Pasien tidak ditemukan.');

        $consultations = DB::table('appointments as appointments')
            ->join('doctor_consultations as consultations', 'consultations.appointment_id', '=', 'appointments.id')
            ->join('doctor_schedules as schedules', 'schedules.id', '=', 'appointments.doctor_schedule_id')
            ->join('doctors', 'doctors.id', '=', 'schedules.doctor_id')
            ->join('departments', 'departments.id', '=', 'doctors.department_id')
            ->leftJoin('departments as referral_departments', 'referral_departments.id', '=', 'consultations.referral_department_id')
            ->where('appointments.patient_id', $patientId)
            ->where('appointments.status', 'Completed')
            ->select([
                'appointments.appointment_date',
                'appointments.booking_code',
                'appointments.consultation_type',
                'appointments.initial_complaint',
                'doctors.full_name as doctor_name',
                'departments.name as department_name',
                'consultations.diagnosis',
                'consultations.examination_findings',
                'consultations.treatment_plan',
                'consultations.disposition',
                'consultations.referral_reason',
                'consultations.notes',
                'referral_departments.name as referral_department_name',
            ])
            ->orderByDesc('appointments.appointment_date')
            ->orderByDesc('appointments.id')
            ->get();

        $admissions = DB::table('inpatient_admissions')
            ->where('patient_id', $patientId)
            ->select([
                'room_number',
                'bed_number',
                'admission_reason',
                'admitted_at',
                'discharged_at',
                'doctor_discharge_approved_at',
            ])
            ->orderByDesc('admitted_at')
            ->get();

        $careUpdates = DB::table('patient_care_updates')
            ->where('patient_id', $patientId)
            ->select([
                'inpatient_admission_id',
                'update_status',
                'temperature_celsius',
                'blood_pressure',
                'pulse_rate',
                'respiratory_rate',
                'oxygen_saturation',
                'notes',
                'created_at',
            ])
            ->orderByDesc('created_at')
            ->get();

        $nursingTreatments = DB::table('inpatient_nursing_treatments as treatments')
            ->leftJoin('users', 'users.id', '=', 'treatments.recorded_by_user_id')
            ->where('treatments.patient_id', $patientId)
            ->select([
                'treatments.treatment_name',
                'treatments.notes',
                'treatments.created_at',
                'users.email as recorded_by',
            ])
            ->orderByDesc('treatments.created_at')
            ->orderByDesc('treatments.id')
            ->get();

        $laboratoryOrders = DB::table('laboratory_orders')
            ->where('patient_id', $patientId)
            ->select([
                'id',
                'requested_tests',
                'clinical_notes',
                'status',
                'results',
                'result_notes',
                'resulted_at',
            ])
            ->orderByDesc('resulted_at')
            ->orderByDesc('id')
            ->get();

        $laboratoryResults = DB::table('laboratory_results as results')
            ->join('laboratory_orders as orders', 'orders.id', '=', 'results.laboratory_order_id')
            ->where('orders.patient_id', $patientId)
            ->select([
                'orders.id as laboratory_order_id',
                'results.parameter_name',
                'results.result_value',
                'results.unit',
                'results.reference_range',
                'results.interpretation',
            ])
            ->orderByDesc('orders.resulted_at')
            ->orderBy('results.sort_order')
            ->get();

        $prescriptions = DB::table('prescriptions as prescriptions')
            ->join('doctor_consultations as consultations', 'consultations.id', '=', 'prescriptions.consultation_id')
            ->join('appointments', 'appointments.id', '=', 'consultations.appointment_id')
            ->join('prescription_items as items', 'items.prescription_id', '=', 'prescriptions.id')
            ->where('prescriptions.patient_id', $patientId)
            ->where('appointments.status', 'Completed')
            ->select([
                'appointments.appointment_date',
                'items.medicine_name',
                'items.strength',
                'items.dosage_form',
                'items.unit',
                'items.quantity',
                'items.dosage',
                'items.instructions',
                'prescriptions.dispensed_at',
            ])
            ->orderByDesc('appointments.appointment_date')
            ->orderByDesc('items.id')
            ->get();

        return compact(
            'patient',
            'consultations',
            'admissions',
            'careUpdates',
            'nursingTreatments',
            'laboratoryOrders',
            'laboratoryResults',
            'prescriptions',
        );
    }

    public function response(int $patientId, bool $download = false): Response
    {
        $data = $this->data($patientId);
        $pdf = Pdf::loadView('pdf.medical-record', $data)->setPaper('a4');

        $filename = 'rekam-medis-'.Str::slug(
            $data['patient']->medical_record_number ?: $data['patient']->full_name,
        ).'.pdf';

        return $download ? $pdf->download($filename) : $pdf->stream($filename);
    }
}

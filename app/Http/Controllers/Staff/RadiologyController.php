<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Support\HospitalStaffRole;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class RadiologyController extends Controller
{
    private const STATUSES = [
        'Menunggu konfirmasi',
        'Terjadwal',
        'Menunggu pemeriksaan',
        'Sedang diperiksa',
        'Selesai diperiksa',
        'Menunggu interpretasi',
        'Hasil diterbitkan',
        'Dibatalkan',
    ];

    public function index(Request $request): View
    {
        return $this->listing($request, 'all', null);
    }

    public function requests(Request $request): View
    {
        return $this->listing($request, 'requests', ['Menunggu konfirmasi']);
    }

    public function queue(Request $request): View
    {
        return $this->listing($request, 'queue', ['Terjadwal', 'Menunggu pemeriksaan']);
    }

    public function examinations(Request $request): View
    {
        return $this->listing($request, 'examinations', ['Sedang diperiksa', 'Selesai diperiksa']);
    }

    public function results(Request $request): View
    {
        return $this->listing($request, 'results', ['Menunggu interpretasi', 'Hasil diterbitkan']);
    }

    public function history(Request $request): View
    {
        return $this->listing($request, 'history', [
            'Selesai diperiksa',
            'Menunggu interpretasi',
            'Hasil diterbitkan',
            'Dibatalkan',
        ]);
    }

    private function listing(Request $request, string $section, ?array $sectionStatuses): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ]);
        $search = trim($validated['search'] ?? '');
        $status = $validated['status'] ?? '';

        $orders = $this->ordersQuery();
        if ($sectionStatuses !== null) {
            $orders->whereIn('radiology_orders.status', $sectionStatuses);
        }
        if ($status !== '') {
            $orders->where('radiology_orders.status', $status);
        }
        if ($search !== '') {
            $orders->where(function ($query) use ($search): void {
                $query->where('patients.full_name', 'like', '%'.$search.'%')
                    ->orWhere('patients.medical_record_number', 'like', '%'.$search.'%')
                    ->orWhere('radiology_orders.exam_number', 'like', '%'.$search.'%')
                    ->orWhere('radiology_types.name', 'like', '%'.$search.'%');
            });
        }

        $orders = $orders
            ->orderByRaw("CASE radiology_orders.status WHEN 'Menunggu konfirmasi' THEN 0 WHEN 'Terjadwal' THEN 1 WHEN 'Menunggu pemeriksaan' THEN 2 WHEN 'Sedang diperiksa' THEN 3 WHEN 'Selesai diperiksa' THEN 4 WHEN 'Menunggu interpretasi' THEN 5 WHEN 'Hasil diterbitkan' THEN 6 ELSE 7 END")
            ->orderBy('radiology_orders.scheduled_at')
            ->orderByDesc('radiology_orders.created_at')
            ->paginate(15)
            ->withQueryString();

        $statistics = DB::table('radiology_orders')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'Menunggu konfirmasi' THEN 1 ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN status IN ('Terjadwal', 'Menunggu pemeriksaan') THEN 1 ELSE 0 END) as scheduled")
            ->selectRaw("SUM(CASE WHEN status IN ('Sedang diperiksa', 'Selesai diperiksa') THEN 1 ELSE 0 END) as examinations")
            ->selectRaw("SUM(CASE WHEN status = 'Menunggu interpretasi' THEN 1 ELSE 0 END) as interpretation")
            ->first();

        $roleName = DB::table('roles')
            ->where('id', $request->user()->role_id)
            ->value('role_name');

        return view('staff.radiology.index', [
            'orders' => $orders,
            'statistics' => $statistics,
            'search' => $search,
            'status' => $status,
            'section' => $section,
            'roleName' => $roleName,
            'statuses' => self::STATUSES,
        ]);
    }

    public function show(Request $request, int $orderId): View
    {
        $order = $this->ordersQuery()
            ->leftJoin('radiology_examinations as examinations', 'examinations.radiology_order_id', '=', 'radiology_orders.id')
            ->leftJoin('radiology_results as results', 'results.radiology_examination_id', '=', 'examinations.id')
            ->where('radiology_orders.id', $orderId)
            ->select([
                'radiology_orders.*',
                'patients.full_name as patient_name',
                'patients.medical_record_number',
                'patients.gender',
                'patients.birth_date',
                'radiology_types.name as examination_name',
                'radiology_types.modality',
                'referring_doctors.full_name as referring_doctor_name',
                'examinations.id as examination_id',
                'examinations.verified_by_user_id',
                'examinations.performed_by_user_id',
                'examinations.examination_notes',
                'examinations.patient_verified_at',
                'examinations.started_at',
                'examinations.completed_at',
                'results.id as result_id',
                'results.description as result_description',
                'results.conclusion as result_conclusion',
                'results.validated_by_doctor_id',
                'results.validated_by_user_id',
                'results.validated_at',
                'results.published_at',
            ])
            ->first();
        abort_if($order === null, 404);

        $images = $order->examination_id === null
            ? collect()
            : DB::table('radiology_images')
                ->where('radiology_examination_id', $order->examination_id)
                ->orderBy('created_at')
                ->get();
        $roleName = DB::table('roles')
            ->where('id', $request->user()->role_id)
            ->value('role_name');

        return view('staff.radiology.show', compact('order', 'images', 'roleName'));
    }

    public function schedule(Request $request, int $orderId): RedirectResponse
    {
        $validated = $request->validate([
            'scheduled_at' => ['required', 'date', 'after_or_equal:now'],
        ]);

        DB::transaction(function () use ($request, $orderId, $validated): void {
            $order = DB::table('radiology_orders')->where('id', $orderId)->lockForUpdate()->first();
            abort_if($order === null, 404);
            $this->requireStatus($order->status, ['Menunggu konfirmasi']);

            DB::table('radiology_orders')->where('id', $orderId)->update([
                'scheduled_at' => $validated['scheduled_at'],
                'scheduled_by_user_id' => $request->user()->id,
                'status' => 'Terjadwal',
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('staff.radiology.orders.show', $orderId)->with('success', 'Jadwal pemeriksaan berhasil disimpan.');
    }

    public function addToQueue(int $orderId): RedirectResponse
    {
        $this->changeStatus($orderId, ['Terjadwal'], 'Menunggu pemeriksaan');

        return redirect()->route('staff.radiology.orders.show', $orderId)->with('success', 'Pasien berhasil dimasukkan ke antrean pemeriksaan.');
    }

    public function cancel(int $orderId): RedirectResponse
    {
        DB::transaction(function () use ($orderId): void {
            $order = DB::table('radiology_orders')->where('id', $orderId)->lockForUpdate()->first();
            abort_if($order === null, 404);
            $this->requireStatus($order->status, array_diff(self::STATUSES, ['Hasil diterbitkan', 'Dibatalkan']));
            DB::table('radiology_orders')->where('id', $orderId)->update([
                'status' => 'Dibatalkan',
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('staff.radiology.orders.show', $orderId)->with('success', 'Permintaan pemeriksaan dibatalkan.');
    }

    public function verifyPatient(Request $request, int $orderId): RedirectResponse
    {
        $validated = $request->validate([
            'patient_identifier' => ['required', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($request, $orderId, $validated): void {
            $order = DB::table('radiology_orders')
                ->join('patient_profiles as patients', 'patients.id', '=', 'radiology_orders.patient_id')
                ->where('radiology_orders.id', $orderId)
                ->lockForUpdate()
                ->select([
                    'radiology_orders.status',
                    'radiology_orders.id',
                    'patients.full_name',
                    'patients.medical_record_number',
                ])
                ->first();
            abort_if($order === null, 404);
            $this->requireStatus($order->status, ['Menunggu pemeriksaan']);

            $expectedIdentifier = $order->medical_record_number ?: $order->full_name;
            if (mb_strtolower(trim($validated['patient_identifier'])) !== mb_strtolower(trim($expectedIdentifier))) {
                throw ValidationException::withMessages([
                    'patient_identifier' => 'Identitas pasien tidak sesuai dengan data permintaan.',
                ]);
            }

            DB::table('radiology_examinations')->insert([
                'radiology_order_id' => $orderId,
                'verified_by_user_id' => $request->user()->id,
                'patient_verified_at' => now(),
                'performed_by_user_id' => $request->user()->id,
                'started_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('radiology_orders')->where('id', $orderId)->update([
                'status' => 'Sedang diperiksa',
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('staff.radiology.orders.show', $orderId)->with('success', 'Identitas pasien terverifikasi. Pemeriksaan dapat dimulai.');
    }

    public function completeExamination(Request $request, int $orderId): RedirectResponse
    {
        $validated = $request->validate([
            'examination_notes' => ['required', 'string', 'max:5000'],
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:20480'],
        ]);
        $storedPaths = [];

        try {
            DB::transaction(function () use ($request, $orderId, $validated, &$storedPaths): void {
                $order = DB::table('radiology_orders')->where('id', $orderId)->lockForUpdate()->first();
                abort_if($order === null, 404);
                $this->requireStatus($order->status, ['Sedang diperiksa']);

                $examination = DB::table('radiology_examinations')
                    ->where('radiology_order_id', $orderId)
                    ->first();
                abort_if($examination === null, 404);

                foreach ($validated['images'] as $image) {
                    $path = $image->store('radiology', 'local');
                    if ($path === false) {
                        throw new RuntimeException('Gambar radiologi gagal disimpan ke penyimpanan privat.');
                    }
                    $storedPaths[] = $path;

                    DB::table('radiology_images')->insert([
                        'radiology_examination_id' => $examination->id,
                        'storage_path' => $path,
                        'original_name' => $image->getClientOriginalName(),
                        'mime_type' => $image->getMimeType() ?? 'application/octet-stream',
                        'file_size' => $image->getSize(),
                        'uploaded_by_user_id' => $request->user()->id,
                        'created_at' => now(),
                    ]);
                }

                DB::table('radiology_examinations')->where('id', $examination->id)->update([
                    'performed_by_user_id' => $request->user()->id,
                    'examination_notes' => $validated['examination_notes'],
                    'completed_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('radiology_orders')->where('id', $orderId)->update([
                    'status' => 'Selesai diperiksa',
                    'updated_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        return redirect()->route('staff.radiology.orders.show', $orderId)->with('success', 'Pemeriksaan dan gambar berhasil disimpan.');
    }

    public function saveInterpretation(Request $request, int $orderId): RedirectResponse
    {
        $validated = $request->validate([
            'description' => ['required', 'string', 'max:10000'],
            'conclusion' => ['required', 'string', 'max:5000'],
        ]);
        $doctorId = DB::table('doctors')->where('user_id', $request->user()->id)->value('id');
        abort_if($doctorId === null, 403, 'Akun dokter radiologi belum terhubung ke profil dokter.');

        DB::transaction(function () use ($request, $orderId, $validated, $doctorId): void {
            $order = DB::table('radiology_orders')->where('id', $orderId)->lockForUpdate()->first();
            abort_if($order === null, 404);
            $this->requireStatus($order->status, ['Selesai diperiksa', 'Menunggu interpretasi']);

            $examinationId = DB::table('radiology_examinations')->where('radiology_order_id', $orderId)->value('id');
            abort_if($examinationId === null, 404);
            abort_unless(
                DB::table('radiology_images')->where('radiology_examination_id', $examinationId)->exists(),
                422,
                'Gambar pemeriksaan belum tersedia untuk diinterpretasikan.',
            );

            $resultValues = [
                'description' => $validated['description'],
                'conclusion' => $validated['conclusion'],
                'drafted_by_doctor_id' => $doctorId,
                'drafted_by_user_id' => $request->user()->id,
                'validated_by_doctor_id' => null,
                'validated_by_user_id' => null,
                'validated_at' => null,
                'published_at' => null,
                'updated_at' => now(),
            ];
            $resultExists = DB::table('radiology_results')
                ->where('radiology_examination_id', $examinationId)
                ->exists();
            if ($resultExists) {
                DB::table('radiology_results')
                    ->where('radiology_examination_id', $examinationId)
                    ->update($resultValues);
            } else {
                DB::table('radiology_results')->insert([
                    ...$resultValues,
                    'radiology_examination_id' => $examinationId,
                    'created_at' => now(),
                ]);
            }
            DB::table('radiology_orders')->where('id', $orderId)->update([
                'status' => 'Menunggu interpretasi',
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('staff.radiology.orders.show', $orderId)->with('success', 'Draf deskripsi dan kesimpulan tersimpan. Validasi masih diperlukan sebelum hasil diterbitkan.');
    }

    public function publishResult(Request $request, int $orderId): RedirectResponse
    {
        $doctorId = DB::table('doctors')->where('user_id', $request->user()->id)->value('id');
        abort_if($doctorId === null, 403, 'Akun dokter radiologi belum terhubung ke profil dokter.');

        DB::transaction(function () use ($request, $orderId, $doctorId): void {
            $order = DB::table('radiology_orders')->where('id', $orderId)->lockForUpdate()->first();
            abort_if($order === null, 404);
            $this->requireStatus($order->status, ['Menunggu interpretasi']);

            $examinationId = DB::table('radiology_examinations')->where('radiology_order_id', $orderId)->value('id');
            abort_if($examinationId === null, 404);
            $result = DB::table('radiology_results')
                ->where('radiology_examination_id', $examinationId)
                ->lockForUpdate()
                ->first();
            abort_if($result === null || trim($result->description) === '' || trim($result->conclusion) === '', 422);

            DB::table('radiology_results')->where('id', $result->id)->update([
                'validated_by_doctor_id' => $doctorId,
                'validated_by_user_id' => $request->user()->id,
                'validated_at' => now(),
                'published_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('radiology_orders')->where('id', $orderId)->update([
                'status' => 'Hasil diterbitkan',
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('staff.radiology.orders.show', $orderId)->with('success', 'Hasil radiologi tervalidasi dan telah diterbitkan.');
    }

    public function image(Request $request, int $imageId): BinaryFileResponse
    {
        $image = DB::table('radiology_images as images')
            ->join('radiology_examinations as examinations', 'examinations.id', '=', 'images.radiology_examination_id')
            ->join('radiology_orders as orders', 'orders.id', '=', 'examinations.radiology_order_id')
            ->where('images.id', $imageId)
            ->select(['images.*', 'orders.status'])
            ->first();
        abort_if($image === null, 404);

        $roleName = DB::table('roles')->where('id', $request->user()->role_id)->value('role_name');
        if ($roleName === HospitalStaffRole::Doctor->value && $image->status !== 'Hasil diterbitkan') {
            abort(404);
        }

        $path = Storage::disk('local')->path($image->storage_path);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => $image->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function types(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');
        $types = DB::table('radiology_types')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('modality', 'like', '%'.$search.'%');
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('staff.radiology.types', compact('types', 'search'));
    }

    public function storeType(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:radiology_types,name'],
            'modality' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        DB::table('radiology_types')->insert([
            ...$validated,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('staff.radiology.types.index')->with('success', 'Jenis pemeriksaan radiologi berhasil ditambahkan.');
    }

    public function updateType(Request $request, int $typeId): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('radiology_types', 'name')->ignore($typeId)],
            'modality' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $updated = DB::table('radiology_types')->where('id', $typeId)->update([
            ...$validated,
            'updated_at' => now(),
        ]);
        abort_if($updated === 0 && ! DB::table('radiology_types')->where('id', $typeId)->exists(), 404);

        return redirect()->route('staff.radiology.types.index')->with('success', 'Jenis pemeriksaan radiologi berhasil diperbarui.');
    }

    public function toggleType(int $typeId): RedirectResponse
    {
        $type = DB::table('radiology_types')->where('id', $typeId)->first();
        abort_if($type === null, 404);
        DB::table('radiology_types')->where('id', $typeId)->update([
            'is_active' => ! $type->is_active,
            'updated_at' => now(),
        ]);

        return redirect()->route('staff.radiology.types.index')->with('success', 'Status jenis pemeriksaan berhasil diperbarui.');
    }

    private function ordersQuery(): Builder
    {
        return DB::table('radiology_orders')
            ->join('patient_profiles as patients', 'patients.id', '=', 'radiology_orders.patient_id')
            ->join('radiology_types', 'radiology_types.id', '=', 'radiology_orders.radiology_type_id')
            ->join('doctors as referring_doctors', 'referring_doctors.id', '=', 'radiology_orders.referring_doctor_id')
            ->select([
                'radiology_orders.*',
                'patients.full_name as patient_name',
                'patients.medical_record_number',
                'radiology_types.name as examination_name',
                'radiology_types.modality',
                'referring_doctors.full_name as referring_doctor_name',
            ]);
    }

    /**
     * @param  list<string>  $allowedStatuses
     */
    private function requireStatus(string $currentStatus, array $allowedStatuses): void
    {
        if (! in_array($currentStatus, $allowedStatuses, true)) {
            throw ValidationException::withMessages([
                'status' => 'Status permintaan telah berubah atau tindakan ini tidak sesuai alur pemeriksaan.',
            ]);
        }
    }

    private function changeStatus(int $orderId, array $fromStatuses, string $toStatus): void
    {
        DB::transaction(function () use ($orderId, $fromStatuses, $toStatus): void {
            $order = DB::table('radiology_orders')->where('id', $orderId)->lockForUpdate()->first();
            abort_if($order === null, 404);
            $this->requireStatus($order->status, $fromStatuses);
            DB::table('radiology_orders')->where('id', $orderId)->update([
                'status' => $toStatus,
                'updated_at' => now(),
            ]);
        });
    }
}

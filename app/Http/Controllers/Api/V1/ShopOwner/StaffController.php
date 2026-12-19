<?php

namespace App\Http\Controllers\Api\V1\ShopOwner;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ShopOwner\StaffUpsertRequest;
use App\Http\Resources\Api\V1\StaffResource;
use App\Models\Shop;
use App\Models\ShopStaff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StaffController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $shop = $this->authenticatedShop($request);

        $staff = $shop->staff()
            ->with('services')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,

            'data' => [
                'staff' => StaffResource::collection(
                    $staff
                )->resolve($request),
            ],
        ]);
    }

    public function store(
        StaffUpsertRequest $request
    ): JsonResponse {
        $shop = $this->authenticatedShop($request);

        $data = $request->validated();

        $staff = DB::transaction(
            function () use ($shop, $data): ShopStaff {
                $lockedShop = Shop::query()
                    ->whereKey($shop->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $staff = $lockedShop->staff()->create([
                    'name' => $data['name'],
                    'position' => $data['position'] ?? null,
                    'is_active' => $data['is_active'],
                ]);

                $staff->services()->sync(
                    $data['service_ids']
                );

                return $staff->load('services');
            },
            3
        );

        return response()->json([
            'success' => true,

            'message' => 'Staff member added successfully.',

            'data' => [
                'staff' => (
                    new StaffResource($staff)
                )->resolve($request),
            ],
        ], 201);
    }

    public function update(
        StaffUpsertRequest $request,
        string $staff
    ): JsonResponse {
        $shop = $this->authenticatedShop($request);

        $data = $request->validated();

        $updatedStaff = DB::transaction(
            function () use ($shop, $staff, $data): ShopStaff {
                $lockedShop = Shop::query()
                    ->whereKey($shop->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $ownedStaff = $lockedShop->staff()
                    ->whereKey($staff)
                    ->lockForUpdate()
                    ->firstOrFail();

                $ownedStaff->update([
                    'name' => $data['name'],
                    'position' => $data['position'] ?? null,
                    'is_active' => $data['is_active'],
                ]);

                $ownedStaff->services()->sync(
                    $data['service_ids']
                );

                return $ownedStaff->load('services');
            },
            3
        );

        return response()->json([
            'success' => true,

            'message' => 'Staff member updated successfully.',

            'data' => [
                'staff' => (
                    new StaffResource($updatedStaff)
                )->resolve($request),
            ],
        ]);
    }

    public function destroy(
        Request $request,
        string $staff
    ): JsonResponse {
        $shop = $this->authenticatedShop($request);

        DB::transaction(
            function () use ($shop, $staff): void {
                $lockedShop = Shop::query()
                    ->whereKey($shop->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $ownedStaff = $lockedShop->staff()
                    ->whereKey($staff)
                    ->lockForUpdate()
                    ->firstOrFail();

                $hasOutstandingAppointments =
                    $ownedStaff->appointments()
                        ->whereIn('status', [
                            AppointmentStatus::Pending->value,
                            AppointmentStatus::Confirmed->value,
                        ])
                        ->exists();

                if ($hasOutstandingAppointments) {
                    throw ValidationException::withMessages([
                        'staff' =>
                            'This staff member has pending or confirmed appointments. Mark them unavailable first and resolve their existing appointments before removing them.',
                    ]);
                }

                $ownedStaff->update([
                    'is_active' => false,
                ]);

                $ownedStaff->delete();
            },
            3
        );

        return response()->json([
            'success' => true,

            'message' => 'Staff member removed successfully.',
        ]);
    }

    private function authenticatedShop(
        Request $request
    ): Shop {
        return $request->user()
            ->shop()
            ->firstOrFail();
    }
}
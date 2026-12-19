<?php

namespace App\Services\Appointments;

use App\Models\Appointment;
use App\Models\ShopStaff;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class StaffBookingPolicy
{
    public static function eligibleIds(
        int $shopId,
        int $serviceId
    ): array {
        return ShopStaff::query()
            ->where('shop_id', $shopId)
            ->where('is_active', true)
            ->whereHas(
                'services',
                fn (Builder $query) => $query
                    ->where('services.id', $serviceId)
                    ->where('services.shop_id', $shopId)
            )
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public static function requireEligible(
        int $shopId,
        int $serviceId,
        int $staffId,
        bool $lock = false
    ): ShopStaff {
        $query = ShopStaff::query()
            ->whereKey($staffId)
            ->where('shop_id', $shopId)
            ->where('is_active', true);

        if ($lock) {
            $query->lockForUpdate();
        }

        $staff = $query->first();

        $qualified = false;

        if ($staff !== null) {
            $services = $staff->services()
                ->where('services.id', $serviceId)
                ->where('services.shop_id', $shopId);

            if ($lock) {
                $services->lockForUpdate();
            }

            $qualified = $services->first() !== null;
        }

        if ($staff === null || ! $qualified) {
            throw ValidationException::withMessages([
                'staff_id' =>
                    'The selected staff member is unavailable or cannot perform this service.',
            ]);
        }

        return $staff;
    }

    public static function availableIds(
        array $eligibleIds,
        Collection $appointments,
        CarbonImmutable $startsAt,
        CarbonImmutable $endsAt
    ): array {
        $start = $startsAt->format('H:i:s');

        $end = $endsAt->format('H:i:s');

        $busy = [];

        foreach ($appointments as $appointment) {
            if (
                $appointment->starts_at >= $end
                ||
                $appointment->ends_at <= $start
            ) {
                continue;
            }

            // Legacy appointments without assigned staff
            // block the whole shop.

            if ($appointment->staff_id === null) {
                return [];
            }

            $busy[] = (int) $appointment->staff_id;
        }

        return array_values(
            array_diff($eligibleIds, $busy)
        );
    }

    public static function conflictQuery(
        int $shopId,
        ?int $staffId
    ): Builder {
        $query = Appointment::query()
            ->where('shop_id', $shopId);

        if ($staffId !== null) {
            $query->where(
                fn (Builder $q) => $q
                    ->where('staff_id', $staffId)
                    ->orWhereNull('staff_id')
            );
        }

        return $query;
    }

    public static function assertAssignedStaffAvailable(
        Appointment $appointment,
        bool $lock = false
    ): void {
        if ($appointment->staff_id !== null) {
            self::requireEligible(
                (int) $appointment->shop_id,
                (int) $appointment->service_id,
                (int) $appointment->staff_id,
                $lock
            );
        }
    }
}

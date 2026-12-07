<?php

namespace App\Support;

enum HospitalStaffRole: string
{
    case Admin = 'Admin';
    case Receptionist = 'Resepsionis';
    case Nurse = 'Perawat';
    case Doctor = 'Dokter';
    case RadiologyDoctor = 'Dokter Radiologi';
    case Finance = 'Keuangan';
    case Pharmacy = 'Farmasi';
    case Laboratory = 'Laboratorium';

    /**
     * @return list<self>
     */
    public static function accountManagementRoles(): array
    {
        return [
            self::Doctor,
            self::RadiologyDoctor,
            self::Nurse,
            self::Laboratory,
            self::Finance,
            self::Pharmacy,
        ];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $role): string => $role->value,
            self::cases(),
        );
    }
}

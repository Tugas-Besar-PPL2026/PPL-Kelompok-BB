<?php

namespace Tests\Browser\PBI08;

use App\Enums\VerificationStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class Pbi08TestHelper
{
    public static function makeUser(string $email, string $name, string $role = 'umkm'): User
    {
        $data = [
            'name'     => $name,
            'password' => Hash::make('password123'),
        ];

        if (Schema::hasColumn('users', 'role')) {
            $data['role'] = $role;
        }

        $user = User::firstOrCreate(['email' => $email], $data);

        if (Schema::hasColumn('users', 'role') && $user->role !== $role) {
            $user->update(['role' => $role]);
        }

        return $user;
    }

    public static function statusValue(string $key): string
    {
        $map = [
            'pending'  => ['pend', 'wait', 'menunggu'],
            'verified' => ['verif', 'approv', 'terverifikasi'],
            'rejected' => ['reject', 'declin', 'ditolak'],
        ];

        $keywords = $map[$key] ?? [$key];

        if (enum_exists(VerificationStatus::class)) {
            foreach (VerificationStatus::cases() as $case) {
                $val = $case instanceof \BackedEnum ? $case->value : $case->name;
                $haystack = strtolower($case->name . ' ' . $val);
                foreach ($keywords as $kw) {
                    if (str_contains($haystack, $kw)) {
                        return $val;
                    }
                }
            }
        }

        return $key;
    }

    public static function upsertUmkmProfile(
        User $owner,
        string $businessName = 'Sweet Crumbs Bakery',
        string $statusKey = 'pending',
        ?string $rejectionReason = null,
        bool $verified = false,
        string $nib = '1234567890123'
    ): void {
        $profileData = [
            'user_id'        => $owner->id,
            'business_name'  => $businessName,
            'business_field' => 'Kuliner & Minuman',
            'description'    => 'Bakery rumahan untuk pengujian Sweet Crumbs Bakery.',
            'contact_phone'  => '+62 812-9876-5432',
            'city'           => 'Bandung',
            'address'        => 'Jl. Cisitu Indah No. 8',
            'nib'            => $nib,
        ];

        foreach (['verification_status', 'status_verifikasi', 'status'] as $statusCol) {
            if (Schema::hasColumn('umkm_profiles', $statusCol)) {
                $profileData[$statusCol] = self::statusValue($statusKey);
            }
        }

        if (Schema::hasColumn('umkm_profiles', 'rejection_reason')) {
            $profileData['rejection_reason'] = $rejectionReason;
        }

        if (Schema::hasColumn('umkm_profiles', 'verified_at')) {
            $profileData['verified_at'] = $verified ? now() : null;
        }

        if (Schema::hasColumn('umkm_profiles', 'updated_at')) {
            $profileData['updated_at'] = now();
        }

        if (DB::table('umkm_profiles')->where('user_id', $owner->id)->exists()) {
            DB::table('umkm_profiles')->where('user_id', $owner->id)->update($profileData);
        } else {
            if (Schema::hasColumn('umkm_profiles', 'created_at')) {
                $profileData['created_at'] = now();
            }
            DB::table('umkm_profiles')->insert($profileData);
        }
    }
}
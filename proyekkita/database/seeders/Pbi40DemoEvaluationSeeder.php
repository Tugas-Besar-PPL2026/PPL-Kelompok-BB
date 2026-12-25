<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class Pbi40DemoEvaluationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $now = now();

            // 1. User Kandidat: Maddie Elordi
            $candidateUserId = DB::table('users')
                ->where('email', 'maddie.elordi@example.test')
                ->value('id');

            if (!$candidateUserId) {
                $candidateUserId = DB::table('users')->insertGetId([
                    'name' => 'Maddie Elordi',
                    'email' => 'maddie.elordi@example.test',
                    'password' => Hash::make('password123'),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 2. User UMKM: Sweet Crumbs Bakery
            $umkmUserId = DB::table('users')
                ->where('email', 'sweetcrumbs@example.test')
                ->value('id');

            if (!$umkmUserId) {
                $umkmUserId = DB::table('users')->insertGetId([
                    'name' => 'Sweet Crumbs Bakery',
                    'email' => 'sweetcrumbs@example.test',
                    'password' => Hash::make('password123'),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 3. candidate_profiles
            $candidateProfileId = DB::table('candidate_profiles')
                ->where('user_id', $candidateUserId)
                ->value('id');

            if (!$candidateProfileId) {
                $candidateProfileId = DB::table('candidate_profiles')->insertGetId([
                    'user_id' => $candidateUserId,
                    'full_name' => 'Maddie Elordi',
                    'university' => 'Telkom University',
                    'major' => 'Sistem Informasi',
                    'city' => 'Bandung',
                    'headline' => 'Brand & UI/UX Candidate',
                    'summary' => 'Membantu UMKM menyusun identitas visual, kemasan, dan aset kampanye.',
                ]);
            }

            // 4. umkm_profiles
            $umkmProfileId = DB::table('umkm_profiles')
                ->where('user_id', $umkmUserId)
                ->value('id');

            if (!$umkmProfileId) {
                $umkmData = [
                    'user_id' => $umkmUserId,
                    'business_name' => 'Sweet Crumbs Bakery',
                    'business_field' => 'Kuliner & Bakery',
                    'city' => 'Bandung',
                    'description' => 'Bakery artisan untuk pastry, cake, dan hampers.',
                ];
                if (Schema::hasColumn('umkm_profiles', 'verification_status')) {
                    $umkmData['verification_status'] = 'verified';
                }
                $umkmProfileId = DB::table('umkm_profiles')->insertGetId($umkmData);
            }

            $categoryId = DB::table('categories')->value('id') ?? DB::table('project_categories')->value('id');

            $items = [
                [
                    'title' => 'Desain Packaging Box Pastry & Stiker',
                    'period' => '15 Nov – 6 Des 2026',
                    'rating' => 5,
                    'comment' => 'Packaging-nya clean dan on-brand banget, ukuran die-cut pas buat box croissant. Revisi warna juga cepat.',
                ],
                [
                    'title' => 'Foto Katalog Menu & Seasonal Campaign',
                    'period' => '1 Okt – 28 Okt 2026',
                    'rating' => 5,
                    'comment' => 'Tone fotonya konsisten dan bikin produk kelihatan appetizing. File siap pakai buat katalog WhatsApp & IG.',
                ],
                [
                    'title' => 'Template Feed Promo & Loyalty Card',
                    'period' => '10 Agu – 30 Agu 2026',
                    'rating' => 4,
                    'comment' => 'Layout rapi dan gampang di-edit tim kami, cuma delivery draft pertama sempat mundur sehari.',
                ],
            ];

            foreach ($items as $i => $item) {
                // 5. projects
                $projectId = DB::table('projects')
                    ->where('umkm_profile_id', $umkmProfileId)
                    ->where('title', $item['title'])
                    ->value('id');

                if (!$projectId) {
                    $projectPayload = [
                        'umkm_profile_id' => $umkmProfileId,
                        'title' => $item['title'],
                        'description' => 'Proyek ' . $item['title'] . ' untuk Sweet Crumbs Bakery (' . $item['period'] . ').',
                        'expected_output' => 'File siap cetak & aset digital',
                        'quota' => 1,
                        'total_compensation' => 1500000,
                        'status' => 'completed',
                        'published_at' => $now->copy()->subMonths(3 - $i),
                    ];
                    if ($categoryId && Schema::hasColumn('projects', 'category_id')) {
                        $projectPayload['category_id'] = $categoryId;
                    }
                    $projectId = DB::table('projects')->insertGetId($projectPayload);
                }

                // 6. agreements (jika tabel ada)
                $agreementId = null;
                if (Schema::hasTable('agreements')) {
                    $agreementId = DB::table('agreements')
                        ->where('project_id', $projectId)
                        ->value('id');

                    if (!$agreementId) {
                        $agreementPayload = [
                            'project_id' => $projectId,
                        ];
                        if (Schema::hasColumn('agreements', 'candidate_profile_id')) {
                            $agreementPayload['candidate_profile_id'] = $candidateProfileId;
                        }
                        if (Schema::hasColumn('agreements', 'status')) {
                            $agreementPayload['status'] = 'completed';
                        }
                        if (Schema::hasColumn('agreements', 'created_at')) {
                            $agreementPayload['created_at'] = $now->copy()->subMonths(3 - $i);
                        }
                        if (Schema::hasColumn('agreements', 'updated_at')) {
                            $agreementPayload['updated_at'] = $now->copy()->subMonths(3 - $i);
                        }
                        $agreementId = DB::table('agreements')->insertGetId($agreementPayload);
                    }
                }

                // 7. evaluations (tanpa updated_at)
                if ($agreementId) {
                    $exists = DB::table('evaluations')
                        ->where('agreement_id', $agreementId)
                        ->where('reviewer_id', $umkmUserId)
                        ->where('reviewee_id', $candidateUserId)
                        ->exists();

                    if (!$exists) {
                        DB::table('evaluations')->insert([
                            'agreement_id' => $agreementId,
                            'reviewer_id' => $umkmUserId,
                            'reviewee_id' => $candidateUserId,
                            'rating' => $item['rating'],
                            'comment' => $item['comment'],
                            'created_at' => $now->copy()->subMonths(3 - $i),
                        ]);
                    }
                }
            }
        });
    }
}
<?php

namespace Database\Seeders;

use App\Enums\AgreementStatus;
use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Models\Agreement;
use App\Models\Application;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;

class PembayaranDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([MasterDataSeeder::class, DemoSeeder::class]);

        $kandidat = User::where('email', 'kandidat@proyekkita.test')->firstOrFail();
        $project = Project::where('title', 'Redesain Katalog Digital & Label Kemasan')->firstOrFail();

        $application = Application::firstOrCreate(
            ['project_id' => $project->id, 'candidate_profile_id' => $kandidat->candidateProfile->id],
            ['message' => 'Saya berpengalaman mendesain label kemasan UMKM dan siap membantu.', 'status' => ApplicationStatus::Accepted]
        );

        $agreement = Agreement::firstOrCreate(['application_id' => $application->id], [
            'scope' => 'Redesain label kemasan dan katalog digital',
            'deliverables' => 'Label 3 SKU dan katalog 8 halaman',
            'deadline' => now()->addDays(30),
            'total_compensation' => 2500000,
            'revision_limit' => 2,
            'status' => AgreementStatus::Active,
        ]);

        $term = $project->paymentTerms()->where('term_number', 1)->firstOrFail();

        Payment::firstOrCreate(['agreement_id' => $agreement->id, 'payment_term_id' => $term->id], [
            'amount' => $term->amount,
            'status' => PaymentStatus::Paid,
            'paid_at' => now()->toDateString(),
            'reference_number' => 'TRX-DEMO-001',
        ]);
    }
}
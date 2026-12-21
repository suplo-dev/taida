<?php

namespace Tests\Feature\Api;

use App\Enums\CertificateStatus;
use App\Enums\UserRole;
use App\Models\Certificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CertificateApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_matches_exact_number_or_partial_company_name(): void
    {
        Certificate::factory()->create(['certificate_number' => 'ABC-ISO-2026-001', 'company_name' => 'ABC GARMENT CO., LTD.']);
        Certificate::factory()->create(['certificate_number' => 'XYZ-1', 'company_name' => 'Other Corp']);

        $this->getJson('/api/v1/certificates?q=ABC-ISO-2026-001')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.companyName', 'ABC GARMENT CO., LTD.');

        $this->getJson('/api/v1/certificates?q=garment')
            ->assertJsonCount(1, 'data');

        // Số chứng chỉ phải khớp đúng, không khớp một phần.
        $this->getJson('/api/v1/certificates?q=ABC-ISO')->assertJsonCount(0, 'data');
    }

    public function test_drafts_are_never_returned_and_short_terms_return_nothing(): void
    {
        Certificate::factory()->draft()->create(['certificate_number' => 'DRAFT-1', 'company_name' => 'Hidden Co']);

        $this->getJson('/api/v1/certificates?q=Hidden')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/certificates?q=H')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/certificates/standards')->assertJsonCount(0, 'data');
    }

    public function test_like_wildcards_in_the_term_are_literal(): void
    {
        Certificate::factory()->create(['company_name' => 'Some Company']);

        $this->getJson('/api/v1/certificates?q=%25%25')->assertJsonCount(0, 'data');
    }

    public function test_standard_filter_and_standards_list(): void
    {
        Certificate::factory()->create(['company_name' => 'Acme', 'standard' => 'ISO 9001:2015']);
        Certificate::factory()->create(['company_name' => 'Acme Two', 'standard' => 'ISO 14001:2015']);

        $this->getJson('/api/v1/certificates?q=Acme&standard='.urlencode('ISO 14001:2015'))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.standard', 'ISO 14001:2015');

        $this->getJson('/api/v1/certificates/standards')
            ->assertExactJson(['data' => ['ISO 14001:2015', 'ISO 9001:2015']]);
    }

    public function test_an_expired_certificate_reads_as_expired_but_revoked_wins(): void
    {
        Certificate::factory()->create(['company_name' => 'Late Co', 'expiry_date' => now()->subDay()]);
        Certificate::factory()->create([
            'company_name' => 'Late Revoked Co',
            'expiry_date' => now()->subDay(),
            'status' => CertificateStatus::Revoked,
        ]);

        $this->getJson('/api/v1/certificates?q=Late Co')->assertJsonPath('data.0.status', 'expired');
        $this->getJson('/api/v1/certificates?q=Revoked')->assertJsonPath('data.0.status', 'revoked');
    }

    public function test_admin_can_create_update_and_attach_a_file(): void
    {
        Storage::fake('public');
        $editor = User::factory()->create(['role' => UserRole::Editor]);

        $upload = $this->actingAs($editor)
            ->postJson('/api/v1/admin/certificates/upload', ['file' => UploadedFile::fake()->create('cert.pdf', 100, 'application/pdf')])
            ->assertCreated();

        $path = $upload->json('data.file_path');
        Storage::disk('public')->assertExists($path);

        $created = $this->actingAs($editor)->postJson('/api/v1/admin/certificates', [
            'certificate_number' => 'ABC-1',
            'company_name' => 'ABC',
            'standard' => 'ISO 9001:2015',
            'issuing_organization' => 'ABC Certification',
            'issue_date' => '2026-10-01',
            'expiry_date' => '2027-10-01',
            'status' => 'verified',
            'file_path' => $path,
            'file_name' => 'cert.pdf',
        ])->assertCreated();

        $id = $created->json('data.id');

        // Gỡ file khỏi hồ sơ thì file bị xoá khỏi đĩa.
        $this->actingAs($editor)->putJson("/api/v1/admin/certificates/{$id}", [
            ...Certificate::find($id)->only(['certificate_number', 'company_name', 'standard', 'issuing_organization']),
            'issue_date' => '2026-10-01',
            'status' => 'verified',
            'file_path' => null,
        ])->assertOk();

        Storage::disk('public')->assertMissing($path);
    }

    public function test_validation_rejects_duplicate_number_bad_dates_and_foreign_paths(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        Certificate::factory()->create(['certificate_number' => 'DUP-1']);

        $this->actingAs($editor)->postJson('/api/v1/admin/certificates', [
            'certificate_number' => 'DUP-1',
            'company_name' => 'X',
            'standard' => 'S',
            'issuing_organization' => 'O',
            'issue_date' => '2026-10-01',
            'expiry_date' => '2026-01-01',
            'status' => 'verified',
            'file_path' => '../.env',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['certificate_number', 'expiry_date', 'file_path']);
    }

    public function test_only_admins_can_delete_and_guests_cannot_manage(): void
    {
        $certificate = Certificate::factory()->create();
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->getJson('/api/v1/admin/certificates')->assertUnauthorized();
        $this->actingAs($editor)->deleteJson("/api/v1/admin/certificates/{$certificate->id}")->assertForbidden();
        $this->actingAs($admin)->deleteJson("/api/v1/admin/certificates/{$certificate->id}")->assertNoContent();
    }
}

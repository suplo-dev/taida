<?php

namespace Database\Factories;

use App\Enums\CertificateStatus;
use App\Models\Certificate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Certificate>
 */
class CertificateFactory extends Factory
{
    protected $model = Certificate::class;

    public function definition(): array
    {
        $issued = fake()->dateTimeBetween('-1 year', '-1 month');

        return [
            'certificate_number' => strtoupper(fake()->unique()->bothify('???-ISO-####-###')),
            'company_name' => strtoupper(fake()->company()),
            'standard' => fake()->randomElement(['ISO 9001:2015', 'ISO 14001:2015', 'ISO 45001:2018']),
            'issuing_organization' => 'ABC Certification',
            'issue_date' => $issued,
            'expiry_date' => (clone $issued)->modify('+3 years'),
            'status' => CertificateStatus::Verified,
            'verification_source' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => CertificateStatus::Draft]);
    }
}

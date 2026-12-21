<?php

namespace App\Http\Resources\Admin;

use App\Models\Certificate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Certificate
 */
class AdminCertificateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'certificate_number' => $this->certificate_number,
            'company_name' => $this->company_name,
            'standard' => $this->standard,
            'issuing_organization' => $this->issuing_organization,
            'issue_date' => $this->issue_date->toDateString(),
            'expiry_date' => $this->expiry_date?->toDateString(),
            'status' => $this->status->value,
            'effective_status' => $this->effectiveStatus()->value,
            'file_path' => $this->file_path,
            'file_name' => $this->file_name,
            'file_url' => $this->file_url,
            'verification_source' => $this->verification_source,
        ];
    }
}

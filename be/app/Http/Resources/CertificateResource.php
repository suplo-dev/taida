<?php

namespace App\Http\Resources;

use App\Models\Certificate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Chứng chỉ như người tra cứu thấy trên web.
 *
 * @mixin Certificate
 */
class CertificateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'certificateNumber' => $this->certificate_number,
            'companyName' => $this->company_name,
            'standard' => $this->standard,
            'issuingOrganization' => $this->issuing_organization,
            'issueDate' => $this->issue_date->toDateString(),
            'expiryDate' => $this->expiry_date?->toDateString(),
            'status' => $this->effectiveStatus()->value,
            'verificationSource' => $this->verification_source,
            'fileUrl' => $this->file_url,
            'fileName' => $this->file_name,
        ];
    }
}

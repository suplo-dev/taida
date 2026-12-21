<?php

namespace App\Http\Requests\Admin;

use App\Enums\CertificateStatus;
use App\Models\Certificate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CertificateRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $certificate = $this->route('certificate');

        return [
            'certificate_number' => [
                'required', 'string', 'max:100',
                Rule::unique('certificates', 'certificate_number')->ignore($certificate),
            ],
            'company_name' => ['required', 'string', 'max:255'],
            'standard' => ['required', 'string', 'max:255'],
            'issuing_organization' => ['required', 'string', 'max:255'],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'status' => ['required', Rule::enum(CertificateStatus::class)],
            // Chỉ nhận đường dẫn do chính endpoint upload trả về: `file_path`
            // sau này bị đem đi xoá, nên không được trỏ ra ngoài thư mục này.
            'file_path' => ['nullable', 'string', 'max:255', 'regex:#^'.Certificate::FILE_DIRECTORY.'/[A-Za-z0-9._-]+$#'],
            'file_name' => ['nullable', 'string', 'max:255'],
            'verification_source' => ['nullable', 'string', 'max:255'],
        ];
    }
}

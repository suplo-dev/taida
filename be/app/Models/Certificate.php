<?php

namespace App\Models;

use App\Enums\CertificateStatus;
use Database\Factories\CertificateFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Certificate extends Model
{
    /** @use HasFactory<CertificateFactory> */
    use HasFactory;

    /** Thư mục (trên disk public) chứa file chứng chỉ. */
    public const FILE_DIRECTORY = 'certificates';

    protected $fillable = [
        'certificate_number', 'company_name', 'standard', 'issuing_organization',
        'issue_date', 'expiry_date', 'status', 'file_path', 'file_name', 'verification_source',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'expiry_date' => 'date',
            'status' => CertificateStatus::class,
        ];
    }

    /** Chứng chỉ được công khai trên web (mọi trạng thái trừ nháp). */
    public function scopePublic(Builder $query): void
    {
        $query->where('status', '!=', CertificateStatus::Draft->value);
    }

    /**
     * Trạng thái người đọc thấy: một chứng chỉ "đã xác minh" nhưng quá hạn thì
     * hiển thị là hết hạn mà biên tập viên không phải nhớ đổi tay. Thu hồi
     * luôn thắng — hết hạn không làm nhẹ đi một chứng chỉ đã bị thu hồi.
     */
    public function effectiveStatus(): CertificateStatus
    {
        if ($this->status === CertificateStatus::Verified
            && $this->expiry_date !== null
            && $this->expiry_date->endOfDay()->isPast()) {
            return CertificateStatus::Expired;
        }

        return $this->status;
    }

    protected function fileUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->file_path
            ? Storage::disk('public')->url($this->file_path)
            : null,
        );
    }
}

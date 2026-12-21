<?php

namespace App\Enums;

enum CertificateStatus: string
{
    /** Chưa công khai: không xuất hiện khi tra cứu trên web. */
    case Draft = 'draft';
    case Verified = 'verified';
    case Expired = 'expired';
    case Revoked = 'revoked';

    /** Trạng thái mà người tra cứu được phép thấy. */
    public function isPublic(): bool
    {
        return $this !== self::Draft;
    }
}

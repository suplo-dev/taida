<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CertificateResource;
use App\Models\Certificate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tra cứu chứng chỉ công khai. Không đi qua ContentCache: kết quả phụ thuộc
 * vào từ khoá người gõ, và một chứng chỉ vừa bị thu hồi phải biến mất ngay.
 */
class CertificateController extends Controller
{
    private const MAX_RESULTS = 20;

    private const MIN_TERM_LENGTH = 2;

    /**
     * Khớp đúng số chứng chỉ, hoặc gần đúng tên công ty. Không có từ khoá thì
     * không trả gì — trang này để kiểm chứng một hồ sơ, không để duyệt danh sách.
     */
    public function index(Request $request): JsonResponse
    {
        $term = trim($request->string('q')->toString());

        if (mb_strlen($term) < self::MIN_TERM_LENGTH) {
            return response()->json(['data' => []]);
        }

        $certificates = Certificate::query()
            ->public()
            ->where(fn (Builder $query) => $query
                ->where('certificate_number', $term)
                ->orWhere('company_name', 'like', '%'.$this->escapeLike($term).'%'))
            ->when($request->filled('standard'), fn (Builder $query) => $query
                ->where('standard', $request->string('standard')->toString()))
            ->orderBy('company_name')
            ->orderByDesc('issue_date')
            ->limit(self::MAX_RESULTS)
            ->get();

        return CertificateResource::collection($certificates)->response();
    }

    /** Các tiêu chuẩn đang có chứng chỉ công khai, cho ô "Loại chứng chỉ". */
    public function standards(): JsonResponse
    {
        $standards = Certificate::query()
            ->public()
            ->distinct()
            ->orderBy('standard')
            ->pluck('standard');

        return response()->json(['data' => $standards]);
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}

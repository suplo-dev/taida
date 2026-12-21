<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CertificateFileRequest;
use App\Http\Requests\Admin\CertificateRequest;
use App\Http\Resources\Admin\AdminCertificateResource;
use App\Models\Certificate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CertificateController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $term = trim($request->string('q')->toString());

        $certificates = Certificate::query()
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->string('status')))
            ->when($request->filled('standard'), fn (Builder $query) => $query->where('standard', $request->string('standard')))
            ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $match) => $match
                ->where('certificate_number', 'like', '%'.addcslashes($term, '\\%_').'%')
                ->orWhere('company_name', 'like', '%'.addcslashes($term, '\\%_').'%')))
            ->latest('id')
            ->paginate($request->integer('per_page', 20));

        return AdminCertificateResource::collection($certificates);
    }

    public function show(Certificate $certificate): AdminCertificateResource
    {
        return AdminCertificateResource::make($certificate);
    }

    public function store(CertificateRequest $request): JsonResponse
    {
        $certificate = Certificate::create($request->validated());

        return AdminCertificateResource::make($certificate)
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    public function update(CertificateRequest $request, Certificate $certificate): AdminCertificateResource
    {
        $oldFile = $certificate->file_path;

        $certificate->update($request->validated());

        // File bị thay hoặc gỡ khỏi hồ sơ thì xoá luôn khỏi đĩa.
        if ($oldFile && $oldFile !== $certificate->file_path) {
            Storage::disk('public')->delete($oldFile);
        }

        return AdminCertificateResource::make($certificate->fresh());
    }

    public function destroy(Certificate $certificate): JsonResponse
    {
        if ($certificate->file_path) {
            Storage::disk('public')->delete($certificate->file_path);
        }

        $certificate->delete();

        return response()->json(status: JsonResponse::HTTP_NO_CONTENT);
    }

    /**
     * Lưu file và trả đường dẫn để form đính vào hồ sơ khi bấm Lưu — nên một
     * lần tải lên rồi bỏ dở sẽ để lại file mồ côi, giống thư viện ảnh.
     */
    public function upload(CertificateFileRequest $request): JsonResponse
    {
        $file = $request->file('file');
        $name = Str::random(24).'.'.$file->getClientOriginalExtension();

        $path = $file->storeAs(Certificate::FILE_DIRECTORY, $name, 'public');

        return response()->json(['data' => [
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_url' => Storage::disk('public')->url($path),
        ]], JsonResponse::HTTP_CREATED);
    }
}

<?php

use App\Enums\CertificateStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table): void {
            $table->id();
            $table->string('certificate_number', 100)->unique();
            $table->string('company_name');
            $table->string('standard');
            $table->string('issuing_organization');
            $table->date('issue_date');
            $table->date('expiry_date')->nullable();
            $table->string('status', 20)->default(CertificateStatus::Draft->value);
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('verification_source')->nullable();
            $table->timestamps();

            $table->index('company_name');
            $table->index(['status', 'standard']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};

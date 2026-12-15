<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $isSQLite = config('database.default') === 'sqlite' || config('database.connections.sqlite.driver') === 'sqlite';

        if (Schema::hasTable('supplier_legal_documents')) {
            if (! $isSQLite) {
                Schema::table('supplier_legal_documents', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('supplier_id');
                });
            }
            Schema::dropIfExists('supplier_legal_documents');
        }

        if (Schema::hasTable('procurement_requests') && Schema::hasColumn('procurement_requests', 'supplier_id')) {
            if (! $isSQLite) {
                Schema::table('procurement_requests', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('supplier_id');
                    $table->dropColumn('supplier_id');
                });
            }
        }

        Schema::dropIfExists('supplier_legal_documents');
        if (! $isSQLite) {
            Schema::dropIfExists('suppliers');
        }
        Schema::dropIfExists('generated_documents');
    }

    public function down(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('company_name');
            $table->string('pic_name');
            $table->string('email');
            $table->string('phone', 20);
            $table->text('address');
            $table->string('npwp', 30);
            $table->string('nib', 50);
            $table->string('director_name');
            $table->string('director_nik', 16);
            $table->string('director_npwp', 30)->nullable();
            $table->string('director_phone', 20)->nullable();
            $table->text('director_address')->nullable();
            $table->string('commissioner_name')->nullable();
            $table->string('commissioner_nik', 16)->nullable();
            $table->text('commissioner_address')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('supplier_legal_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $table->string('document_type', 50);
            $table->string('document_number', 100)->nullable();
            $table->date('document_date')->nullable();
            $table->string('notary_name')->nullable();
            $table->string('issuer')->nullable();
            $table->string('valid_until', 100)->nullable();
            $table->timestamps();
        });

        Schema::table('procurement_requests', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
        });

        Schema::create('generated_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_request_id')->constrained('procurement_requests')->cascadeOnDelete();
            $table->string('document_type', 30);
            $table->string('file_path');
            $table->string('download_token', 64)->unique()->nullable();
            $table->timestamp('generated_at')->useCurrent();
        });
    }
};

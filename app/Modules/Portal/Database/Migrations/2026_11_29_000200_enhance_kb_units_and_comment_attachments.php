<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penambahan kolom basis pengetahuan pada FAQ, metadata operasional unit layanan,
 * serta relasi lampiran pada komentar tiket.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portal.faqs', function (Blueprint $table) {
            $table->string('slug', 140)->nullable()->unique()->after('service_unit_id');
            $table->boolean('is_featured')->default(false)->after('is_active');
            $table->unsignedSmallInteger('sort_order')->default(0)->after('is_featured');
            $table->jsonb('reference_links')->nullable()->after('sort_order');
            $table->string('attachment_path', 512)->nullable()->after('reference_links');
            $table->string('attachment_name', 255)->nullable()->after('attachment_path');
            $table->string('attachment_mime', 64)->nullable()->after('attachment_name');
            $table->unsignedInteger('attachment_size')->nullable()->after('attachment_mime');
            $table->unsignedInteger('view_count')->default(0)->after('attachment_size');
            $table->unsignedInteger('helpful_count')->default(0)->after('view_count');
            $table->unsignedInteger('not_helpful_count')->default(0)->after('helpful_count');
        });

        Schema::table('portal.service_units', function (Blueprint $table) {
            $table->text('description')->nullable()->after('department_prodi');
            $table->string('operational_hours', 128)->nullable()->after('description');
            $table->string('location', 128)->nullable()->after('operational_hours');
            $table->string('contact_info', 128)->nullable()->after('location');
        });

        Schema::table('portal.ticket_attachments', function (Blueprint $table) {
            $table->foreignId('comment_id')
                ->nullable()
                ->after('ticket_id')
                ->constrained('portal.ticket_comments')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('portal.ticket_attachments', function (Blueprint $table) {
            $table->dropForeign(['comment_id']);
            $table->dropColumn('comment_id');
        });

        Schema::table('portal.service_units', function (Blueprint $table) {
            $table->dropColumn([
                'description',
                'operational_hours',
                'location',
                'contact_info',
            ]);
        });

        Schema::table('portal.faqs', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn([
                'slug',
                'is_featured',
                'sort_order',
                'reference_links',
                'attachment_path',
                'attachment_name',
                'attachment_mime',
                'attachment_size',
                'view_count',
                'helpful_count',
                'not_helpful_count',
            ]);
        });
    }
};

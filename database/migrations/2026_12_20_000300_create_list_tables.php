<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The lists that pages take their cards from: vacancies, certificates and logos (BUILD-PLAN.md, "Database"), and the
// private store for files that are never public (certificate PDFs now, CVs and attachments in Phase 4).
//
// A list entry changes the website when it is saved, without Publish (docs/decisions.md, "Superseded"), so it has one
// version only, not a draft and a published copy. Its fields are columns named as in docs/content-model.md, in
// snake_case; lists, pictures and long text are JSON written and read in PHP, never queried with database JSON
// functions. The definitions are app/Cms/Entries/*.php. Ids are ULIDs like every content id, because sections choose
// entries by id.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vacancies', function (Blueprint $table) {
            $table->char('id', 26)->primary();
            // "Apply now" chooses the role by it. A vacancy in the bin keeps it, so a visitor who still has the old
            // form open never applies for another job (docs/decisions.md, "Lists, files and settings").
            $table->string('key', 120)->collation('utf8mb4_bin')->unique();
            $table->string('title', 200);
            $table->string('department', 40);
            $table->string('location', 120)->nullable();
            $table->string('type', 120)->nullable();
            $table->text('summary')->nullable();
            $table->mediumText('responsibilities')->nullable();
            $table->mediumText('requirements')->nullable();
            $table->mediumText('description')->nullable();
            // draft, open or closed. An open role also closes by itself at the end of its closing date, UK time.
            $table->string('status', 10)->default('draft');
            $table->date('closing_date')->nullable();
            $table->unsignedInteger('sort_order')->default(100);
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();

            $table->index(['status', 'sort_order']);
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->char('id', 26)->primary();
            $table->string('title', 200);
            $table->string('subtitle', 200)->nullable();
            $table->string('standard_code', 100)->nullable();
            // iso, security or commitment
            $table->string('kind', 20);
            // A picture of Pictures & files with its description and focus point here: { file, alt, focalX, focalY }.
            $table->text('badge')->nullable();
            // The certificate itself, in the private store: kept for sending verified copies, never shown publicly.
            $table->char('certificate_file_id', 26)->nullable();
            $table->string('issuer', 200)->nullable();
            $table->text('summary')->nullable();
            $table->date('valid_until')->nullable();
            // draft or live
            $table->string('status', 10)->default('draft');
            $table->unsignedInteger('sort_order')->default(100);
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();

            $table->index(['status', 'sort_order']);
        });

        Schema::create('logos', function (Blueprint $table) {
            $table->char('id', 26)->primary();
            $table->string('title', 200);
            // client, partner or framework
            $table->string('kind', 20);
            // As the certificate's badge. Partners may have none: they show as a pill with their name.
            $table->text('image')->nullable();
            // draft or live
            $table->string('status', 10)->default('draft');
            $table->unsignedInteger('sort_order')->default(100);
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();

            $table->index(['status', 'sort_order']);
        });

        // Files that are never public: certificate PDFs, and from Phase 4 CVs and attachments. They live in the private
        // store (data/storage/app/private/files/), outside the document root, and only signed-in admins get them.
        Schema::create('private_files', function (Blueprint $table) {
            $table->char('id', 26)->primary();
            // certificate, cv or attachment
            $table->string('purpose', 20);
            $table->string('name', 200);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('bytes');
            $table->char('sha256', 64)->index();
            // Inside the private store, such as "files/01J…/certificate.pdf".
            $table->string('path', 255);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('private_files');
        Schema::dropIfExists('logos');
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('vacancies');
    }
};

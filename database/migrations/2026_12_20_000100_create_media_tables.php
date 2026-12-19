<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Pictures & files: public pictures, drawings (SVG), PDFs and videos (docs/decisions.md, "Pictures and files").
// Replacing a file adds a version and keeps the id, so every page that uses it shows the new one. Versions are only
// added, so the current one is the highest.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->char('id', 26)->primary();
            $table->string('kind', 10);
            $table->string('name', 200);
            $table->string('alt', 300)->default('');
            $table->string('caption', 300)->nullable();
            $table->unsignedTinyInteger('focal_x')->default(50);
            $table->unsignedTinyInteger('focal_y')->default(50);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('media_versions', function (Blueprint $table) {
            $table->id();
            $table->char('media_id', 26);
            $table->unsignedInteger('version');
            $table->string('mime_type', 60);
            $table->unsignedBigInteger('bytes');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->char('sha256', 64)->index();
            // The file name in the public address, without the width and extension of a picture.
            $table->string('public_name', 120);
            $table->string('extension', 8);
            // The WebP widths of a picture, as JSON written and read in PHP.
            $table->text('widths')->nullable();
            // Pictures and drawings keep their original in the private store; PDFs and videos are public as uploaded.
            $table->string('original_path', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['media_id', 'version']);
            $table->foreign('media_id')->references('id')->on('media');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_versions');
        Schema::dropIfExists('media');
    }
};

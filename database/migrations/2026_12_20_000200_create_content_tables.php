<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Pages and the other documents, the saves already applied, the versions that were live, redirects and search
// (BUILD-PLAN.md, "Database"). Content is JSON written and read in PHP, never queried with the database's JSON
// functions, so MySQL and MariaDB behave the same. Addresses compare in exact case (utf8mb4_bin), because
// /Software-services and /software-services are different addresses.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->char('id', 26)->primary();
            // page, service, policy, menu, site, wording, recipients
            $table->string('kind', 20)->index();
            // The address without its slash ("contact"; the home page is "home", drawn at "/"). Visitors are found by
            // live_slug only; the editor works on draft_slug. Empty for what has no page of its own.
            $table->string('draft_slug', 200)->collation('utf8mb4_bin')->nullable()->index();
            $table->string('live_slug', 200)->collation('utf8mb4_bin')->nullable();
            $table->longText('draft');
            $table->longText('published')->nullable();
            $table->unsignedSmallInteger('schema_version')->default(1);
            // Goes up with every saved change, by anybody. published_version is the draft version that went live.
            $table->unsignedInteger('draft_version')->default(1);
            $table->unsignedInteger('published_version')->nullable();
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamp('changed_at')->nullable();
            $table->unsignedBigInteger('published_by')->nullable();
            $table->timestamp('published_at')->nullable();
            // The bin.
            $table->timestamp('deleted_at')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            // One owner per live address: the live address, empty once the document is in the bin, so a binned page
            // frees its address.
            $table->string('live_slug_owner', 200)->collation('utf8mb4_bin')
                ->storedAs('IF(deleted_at IS NULL, live_slug, NULL)')->unique();
        });

        // A save that was applied, with its answer, so that a save sent again after a lost answer is applied once.
        // Rows older than a day are removed when the document is saved.
        Schema::create('applied_saves', function (Blueprint $table) {
            $table->id();
            $table->char('document_id', 26);
            $table->string('batch', 40);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->longText('answer');
            $table->timestamp('created_at')->nullable()->index();

            $table->unique(['document_id', 'batch']);
            $table->foreign('document_id')->references('id')->on('documents')->cascadeOnDelete();
        });

        // A copy of what went live, at every publish and restore, for History.
        Schema::create('revisions', function (Blueprint $table) {
            $table->id();
            $table->char('document_id', 26);
            $table->string('kind', 20);
            // publish, restore, import
            $table->string('reason', 20);
            $table->string('slug', 200)->collation('utf8mb4_bin')->nullable();
            $table->string('title', 200);
            $table->longText('content');
            $table->unsignedInteger('draft_version');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['document_id', 'id']);
            $table->foreign('document_id')->references('id')->on('documents')->cascadeOnDelete();
        });

        // An old address that leads on with a 301. It points to the page, not to an address, so it never makes a chain.
        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_slug', 200)->collation('utf8mb4_bin')->unique();
            $table->char('document_id', 26)->nullable();
            // A file of the website or an https:// address, for the redirects admins add (Phase 6).
            $table->string('target', 2000)->nullable();
            // import, address, deleted, manual
            $table->string('reason', 10);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index('document_id');
        });

        // What search finds: one row per live document, and later one per vacancy and certificate, tied to the page
        // that shows it. Rebuilt in full by GoLive at every live change.
        Schema::create('search_index', function (Blueprint $table) {
            $table->id();
            $table->char('document_id', 26)->index();
            $table->string('kind', 20);
            $table->string('slug', 200)->collation('utf8mb4_bin');
            $table->string('title', 200);
            $table->text('description');
            $table->mediumText('body');
            $table->date('closes_on')->nullable();
        });
    }
};

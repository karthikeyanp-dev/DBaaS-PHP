<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// What visitors send through the four forms, the emails each one sends, and the audit log (BUILD-PLAN.md, architecture
// 4 and 6). JSON is stored and read in PHP, never queried with database JSON functions.
return new class extends Migration
{
    public function up(): void
    {
        // One form as it came in, in the words the visitor saw (field, label and answer), so that it can still be read
        // after a label or a choice has changed. The visitor's network address is not stored.
        Schema::create('submissions', function (Blueprint $table) {
            $table->char('id', 26)->primary();
            // contact, quote, certificate-request or cv: fixed by the address the form was sent to.
            $table->string('kind', 20);
            // new or handled; for a CV new, reviewing or closed (Phase 6 changes them).
            $table->string('status', 12)->default('new');
            $table->string('name', 200);
            $table->string('email', 254);
            // A list of {field, label, value}, in the order of the form; empty answers, the file and the tick box left out.
            $table->mediumText('answers');
            // The words next to the tick box and what ticking it meant: consent, or that the details are accurate.
            $table->text('ticked_words')->nullable();
            $table->string('ticked_means', 10)->nullable();
            // The CV or attachment, in the private store.
            $table->char('private_file_id', 26)->nullable();
            // The page it was sent from, as a path without query string.
            $table->string('page', 300)->collation('utf8mb4_bin')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('notes_version')->default(0);
            $table->timestamps();

            $table->index('created_at');
            $table->index(['kind', 'status']);
        });

        // One email of a submission: to the team or to the visitor. Tried at once after the answer has gone out, then by
        // cron every minute with longer waits between tries, for one day.
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->char('submission_id', 26)->index();
            // team or visitor
            $table->string('recipient', 10);
            $table->string('to_address', 254);
            // waiting, sent, failed (given up after a day of tries) or skipped (its words were emptied before it went)
            $table->string('state', 10)->default('waiting');
            $table->unsignedSmallInteger('tries')->default(0);
            $table->timestamp('next_try_at')->nullable();
            // While one process is sending it, so that no other sends it twice.
            $table->timestamp('locked_until')->nullable();
            // What went wrong last, without the address or anything the visitor typed.
            $table->string('last_error', 200)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['state', 'next_try_at']);
        });

        // What admins did that must be traceable: a file of a form opened, enquiries deleted (Phase 6). Ids and numbers
        // only, never names, email addresses, notes or what was searched for.
        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->string('action', 40);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('target', 40)->nullable();
            $table->text('details')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['action', 'created_at']);
            $table->index('target');
        });
    }
};

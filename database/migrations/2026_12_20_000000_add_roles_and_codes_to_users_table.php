<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Admins and editors, switching people off without deleting them, and the authenticator app (docs/decisions.md,
// "Sign-in and people"). Migrations only add.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('editor')->after('password');
            $table->timestamp('switched_off_at')->nullable()->after('role');
            // Encrypted by the model, so it is longer than the secret itself.
            $table->text('app_authentication_secret')->nullable()->after('switched_off_at');
        });
    }
};

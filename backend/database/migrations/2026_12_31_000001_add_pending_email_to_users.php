<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Troca de e-mail: o novo só vale depois de confirmado pelo link (ADR 0018)
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('pending_email')->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn('pending_email');
        });
    }
};

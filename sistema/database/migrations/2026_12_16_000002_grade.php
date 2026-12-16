<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void { Schema::table('users', fn (Blueprint $t) => $t->json('grade')->nullable()); } // {"1": [[8,12],[13,19]]}; vazio = horário da clínica
    public function down(): void { Schema::table('users', fn (Blueprint $t) => $t->dropColumn('grade')); }
};

<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    // Só o total de repetições que a câmera contou. Nenhuma imagem é guardada.
    public function up(): void { Schema::table('treinos', fn (Blueprint $t) => $t->unsignedSmallInteger('camera')->default(0)); }
    public function down(): void { Schema::table('treinos', fn (Blueprint $t) => $t->dropColumn('camera')); }
};

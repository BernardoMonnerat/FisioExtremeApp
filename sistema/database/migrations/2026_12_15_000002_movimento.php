<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('medidas', function (Blueprint $t) {
            $t->id(); $t->foreignId('cliente_id')->constrained(); $t->string('movimento', 20); $t->string('lado', 1)->default('d');
            $t->unsignedSmallInteger('graus'); $t->string('modo', 10)->default('manual'); // sensor = celular encostado no corpo; manual = boneco ajustado pelo cliente
            $t->timestamps(); $t->index(['cliente_id', 'movimento', 'lado', 'created_at']);
        });
        Schema::table('treinos', fn (Blueprint $t) => $t->boolean('leve')->default(false));
        Schema::table('clientes', function (Blueprint $t) { $t->timestamp('objetivo_em')->nullable(); $t->foreignId('objetivo_por')->nullable()->constrained('users'); });
    }
    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $t) { $t->dropConstrainedForeignId('objetivo_por'); $t->dropColumn('objetivo_em'); });
        Schema::table('treinos', fn (Blueprint $t) => $t->dropColumn('leve'));
        Schema::dropIfExists('medidas');
    }
};

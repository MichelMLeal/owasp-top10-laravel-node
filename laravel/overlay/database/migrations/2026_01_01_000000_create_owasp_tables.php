<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->unsignedInteger('total');
            $table->string('status')->default('pendente');
            $table->timestamps();
        });

        Schema::create('reservas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->integer('quantidade');
            $table->timestamps();
        });

        Schema::create('contas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('saldo');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contas');
        Schema::dropIfExists('reservas');
        Schema::dropIfExists('pedidos');
    }
};

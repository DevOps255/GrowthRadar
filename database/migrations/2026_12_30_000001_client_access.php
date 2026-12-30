<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // site_id vide = agence. Cascade : un client supprimé avec son site ne devient jamais "agence".
        Schema::table('users', fn (Blueprint $t) => $t->foreignId('site_id')->nullable()->constrained()->cascadeOnDelete());
    }
};

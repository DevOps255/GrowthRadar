<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('leads', function (Blueprint $t) {
            $t->id(); $t->string('kind', 10); $t->string('name', 100); $t->string('email', 150);
            $t->text('message'); $t->timestamp('created_at')->useCurrent();
        });
    }
};

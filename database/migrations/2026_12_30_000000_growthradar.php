<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('sites', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('url'); $t->uuid('key')->unique(); $t->timestamps();
        });
        Schema::create('audits', function (Blueprint $t) {
            $t->id(); $t->foreignId('site_id')->constrained()->cascadeOnDelete();
            $t->string('status')->default('en attente'); $t->integer('pages')->default(0);
            $t->integer('perf')->nullable(); $t->jsonb('issues')->nullable(); $t->timestamps();
        });
        Schema::create('events', function (Blueprint $t) {
            $t->id(); $t->foreignId('site_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20); $t->text('page'); $t->string('source')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }
};

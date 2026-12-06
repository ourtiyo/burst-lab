<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('address')->nullable();
            $t->timestamps();
        });
        Schema::create('leaves', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->date('start_date');
            $t->date('end_date');
            $t->string('type', 20);
            $t->timestamps();
        });
        Schema::create('attendances', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->date('date');
            $t->string('type', 3);                 // in | out
            $t->timestamp('recorded_at');
            $t->decimal('latitude', 10, 7);
            $t->decimal('longitude', 10, 7);
            $t->string('client_key', 100);         // kunci idempotensi dari perangkat
            $t->string('photo_raw')->nullable();
            $t->string('photo_path')->nullable();
            $t->string('photo_hash', 64)->nullable();
            $t->string('photo_status', 10)->default('pending');
            $t->timestamps();
        });
        Schema::create('user_notifications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('sender_id');
            $t->string('title');
            $t->text('body');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
        Schema::create('announcements', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('unit_id')->nullable();
            $t->string('title');
            $t->text('body');
            $t->timestamps();
        });
        Schema::create('data_versions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('key', 30);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('mobile_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('action', 50);
            $t->json('payload');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_logs');
        Schema::dropIfExists('data_versions');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('user_notifications');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('leaves');
        Schema::dropIfExists('units');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $t) {
            $t->index(['user_id', 'date', 'type'], 'att_user_date_type');
            $t->index('client_key', 'att_client_key');
        });
        Schema::table('leaves', fn (Blueprint $t) => $t->index(['user_id', 'start_date', 'end_date'], 'leave_user_range'));
        Schema::table('user_notifications', fn (Blueprint $t) => $t->index(['user_id', 'created_at'], 'notif_user_created'));
        Schema::table('data_versions', fn (Blueprint $t) => $t->index(['user_id', 'key'], 'ver_user_key'));
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $t) {
            $t->dropIndex('att_user_date_type');
            $t->dropIndex('att_client_key');
        });
        Schema::table('leaves', fn (Blueprint $t) => $t->dropIndex('leave_user_range'));
        Schema::table('user_notifications', fn (Blueprint $t) => $t->dropIndex('notif_user_created'));
        Schema::table('data_versions', fn (Blueprint $t) => $t->dropIndex('ver_user_key'));
    }
};

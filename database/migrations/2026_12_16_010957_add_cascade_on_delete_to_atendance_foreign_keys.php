<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 休憩情報の外部キーにCASCADEを設定
        Schema::table('breaks', function (Blueprint $table) {
            $table->dropForeign(['attendance_record_id']);

            $table->foreign('attendance_record_id')
                ->references('id')
                ->on('attendance_records')
                ->cascadeOnDelete();
        });

        // 修正申請の外部キーにCASCADEを設定
        Schema::table('attendance_correct_requests', function (Blueprint $table) {
            $table->dropForeign(['attendance_record_id']);

            $table->foreign('attendance_record_id')
                ->references('id')
                ->on('attendance_records')
                ->cascadeOnDelete();
        });

        // 修正申請の休憩情報の外部キーにCASCADEを設定
        Schema::table('attendance_correct_request_breaks', function (Blueprint $table) {
            $table->dropForeign('acr_breaks_request_id_fk');

            $table->foreign('attendance_correct_request_id', 'acr_breaks_request_id_fk')
                ->references('id')
                ->on('attendance_correct_requests')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 外部キー情報を元に戻す
        Schema::table('breaks', function (Blueprint $table) {
            $table->dropForeign(['attendance_record_id']);

            $table->foreign('attendance_record_id')
                ->references('id')
                ->on('attendance_records');
        });


        // 修正申請の外部キーを元に戻す
        Schema::table('attendance_correct_requests', function (Blueprint $table) {
            $table->dropForeign(['attendance_record_id']);

            $table->foreign('attendance_record_id')
                ->references('id')
                ->on('attendance_records');
        });

        // 修正申請の休憩情報の外部キーを元に戻す
        Schema::table('attendance_correct_request_breaks', function (Blueprint $table) {
            $table->dropForeign('acr_breaks_request_id_fk');

            $table->foreign('attendance_correct_request_id', 'acr_breaks_request_id_fk')
                ->references('id')
                ->on('attendance_correct_requests');
        });
    }
};

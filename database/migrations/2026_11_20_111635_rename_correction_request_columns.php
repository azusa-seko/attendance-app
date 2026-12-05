
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('attendance_correction_requests', function (Blueprint $table) {
            $table->renameColumn('date', 'new_date');
            $table->renameColumn('requested_clock_in', 'new_clock_in');
            $table->renameColumn('requested_clock_out', 'new_clock_out');
            $table->renameColumn('status', 'approval_status');
            $table->renameColumn('created_at', 'application_date');
        });

        Schema::table('attendance_correction_request_breaks', function (Blueprint $table) {
            $table->renameColumn('break_start', 'break_in');
            $table->renameColumn('break_end', 'break_out');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance_correction_request_breaks', function (Blueprint $table) {
            $table->renameColumn('break_in', 'break_start');
            $table->renameColumn('break_out', 'break_end');
        });

        Schema::table('attendance_correction_requests', function (Blueprint $table) {
            $table->renameColumn('application_date', 'created_at');
            $table->renameColumn('approval_status', 'status');
            $table->renameColumn('new_clock_out', 'requested_clock_out');
            $table->renameColumn('new_clock_in', 'requested_clock_in');
            $table->renameColumn('new_date', 'date');
        });
    }
};

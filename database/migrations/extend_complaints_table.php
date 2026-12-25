<?php

use App\Models\Complaint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Migrations run in file name order, so this name must sort after create_complaints_table.
return new class extends Migration {
    public function up(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->string('tracking_id', 20)->nullable()->unique();
            $table->string('category_other', 150)->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
        });

        Schema::create('complaint_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30);
            $table->text('reason');
            $table->timestamps();
        });

        // Give complaints submitted before this change a tracking ID and a starting history.
        foreach (DB::table('complaints')->orderBy('id')->get() as $complaint) {
            DB::table('complaints')->where('id', $complaint->id)->update([
                'tracking_id' => Complaint::newTrackingId(substr((string) $complaint->created_at, 0, 4)),
            ]);

            DB::table('complaint_updates')->insert([
                'complaint_id' => $complaint->id,
                'status' => 'Pending',
                'reason' => Complaint::RECEIVED_REASON,
                'created_at' => $complaint->created_at,
                'updated_at' => $complaint->created_at,
            ]);

            if ($complaint->status !== 'Pending') {
                DB::table('complaint_updates')->insert([
                    'complaint_id' => $complaint->id,
                    'status' => $complaint->status,
                    'reason' => 'No reason was recorded for this change.',
                    'created_at' => $complaint->updated_at,
                    'updated_at' => $complaint->updated_at,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_updates');

        Schema::table('complaints', function (Blueprint $table) {
            $table->dropUnique(['tracking_id']);
            $table->dropColumn(['tracking_id', 'category_other', 'attachment_path', 'attachment_name']);
        });
    }
};

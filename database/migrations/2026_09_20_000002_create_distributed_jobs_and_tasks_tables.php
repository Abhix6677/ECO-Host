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
        Schema::create('distributed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('job_uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->string('execution_mode')->default('distributed'); // 'normal', 'distributed', 'hybrid'
            $table->string('payload_type')->default('command'); // 'command', 'batch_script', 'dask_task', 'ray_task', 'service_component'
            $table->longText('raw_command');
            $table->string('status')->default('queued'); // 'queued', 'scheduling', 'running', 'completed', 'failed', 'cancelled'
            $table->float('required_cpu')->default(1.0);
            $table->integer('required_ram_mb')->default(256);
            $table->string('target_os')->nullable(); // 'linux', 'windows', 'android_termux', or null for any
            $table->json('target_tags')->nullable();
            $table->string('batch_strategy')->default('fan_out_combine'); // 'fan_out_combine', 'pipeline', 'map_reduce', 'broadcast', 'round_robin'
            $table->integer('total_tasks')->default(1);
            $table->integer('completed_tasks')->default(0);
            $table->integer('failed_tasks')->default(0);
            $table->longText('aggregated_result')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('job_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('task_uuid')->unique();
            $table->foreignId('distributed_job_id')->constrained('distributed_jobs')->cascadeOnDelete();
            $table->foreignId('node_id')->nullable()->constrained('nodes')->nullOnDelete();
            $table->integer('task_index')->default(0);
            $table->text('command');
            $table->longText('input_data')->nullable();
            $table->longText('output_data')->nullable();
            $table->text('error_data')->nullable();
            $table->integer('exit_code')->nullable();
            $table->float('execution_time_ms')->nullable();
            $table->string('status')->default('queued'); // 'queued', 'running', 'completed', 'failed', 'retrying'
            $table->integer('retry_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_tasks');
        Schema::dropIfExists('distributed_jobs');
    }
};

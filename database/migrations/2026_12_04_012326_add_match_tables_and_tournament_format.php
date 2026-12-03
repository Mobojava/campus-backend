<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournaments', function (Blueprint $table): void {
            $table->string('format', 20)->default('league')->after('gender')->index();
            $table->unsignedSmallInteger('points_win')->default(3)->after('format');
            $table->unsignedSmallInteger('points_draw')->default(1)->after('points_win');
            $table->unsignedSmallInteger('points_loss')->default(0)->after('points_draw');
        });

        Schema::create('matches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('round');
            $table->string('round_label', 60);
            $table->foreignId('team_a_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->foreignId('team_b_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->dateTime('scheduled_at')->nullable()->index();
            $table->string('venue', 150)->nullable();
            $table->foreignId('hall_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('scheduled')->index();
            $table->unsignedSmallInteger('score_a')->nullable();
            $table->unsignedSmallInteger('score_b')->nullable();
            $table->foreignId('winner_team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->foreignId('next_match_id')->nullable()->constrained('matches')->nullOnDelete();
            $table->unsignedTinyInteger('next_slot')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tournament_id', 'round']);
            $table->index(['tournament_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matches');

        Schema::table('tournaments', function (Blueprint $table): void {
            $table->dropIndex(['format']);
            $table->dropColumn(['format', 'points_win', 'points_draw', 'points_loss']);
        });
    }
};

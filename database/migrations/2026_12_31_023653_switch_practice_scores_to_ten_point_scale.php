<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Scores move to a 10-point scale, and the standard time now follows from the number of questions instead of
     * being set on the lesson. Existing results are recalculated, so that old and new scores can be compared. The
     * formula is repeated here so that later changes to the model do not change what this migration did.
     */
    public function up(): void
    {
        Schema::table('practice_attempts', function (Blueprint $table) {
            $table->decimal('time_penalty', 3, 1)->default(0)->after('total_questions');
        });

        $this->recalculateAttempts();
        $this->recalculateProgress();

        Schema::table('practice_attempts', function (Blueprint $table) {
            $table->dropColumn('time_bonus_percent');
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->dropColumn('standard_seconds');
        });
    }

    /**
     * Reverse the migrations. Only the columns come back: the old scores and standard times are gone.
     */
    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->unsignedSmallInteger('standard_seconds')->nullable();
        });

        Schema::table('practice_attempts', function (Blueprint $table) {
            $table->tinyInteger('time_bonus_percent')->default(0);
            $table->dropColumn('time_penalty');
        });
    }

    private function recalculateAttempts(): void
    {
        DB::table('practice_attempts')->chunkById(500, function ($attempts): void {
            foreach ($attempts as $attempt) {
                $standardSeconds = $attempt->total_questions * 30;
                $timePercent = $standardSeconds > 0 ? (int) $attempt->duration_seconds * 100 / $standardSeconds : 0;
                $penalty = match (true) {
                    $timePercent <= 120 => 0.0,
                    $timePercent <= 150 => 0.5,
                    $timePercent <= 200 => 1.0,
                    default => 1.5,
                };

                DB::table('practice_attempts')->where('id', $attempt->id)->update([
                    'standard_seconds' => $standardSeconds,
                    'time_penalty' => $penalty,
                    'score' => $this->score($attempt->correct_count, $attempt->total_questions, $penalty),
                ]);
            }
        });
    }

    private function recalculateProgress(): void
    {
        DB::table('lesson_progress')->chunkById(500, function ($rows): void {
            foreach ($rows as $progress) {
                $best = DB::table('practice_attempts')
                    ->where('user_id', $progress->user_id)
                    ->where('lesson_id', $progress->lesson_id)
                    ->orderByDesc('score')
                    ->orderBy('id')
                    ->first();

                DB::table('lesson_progress')->where('id', $progress->id)->update($best ? [
                    'score' => $best->score,
                    'duration_seconds' => $best->duration_seconds,
                ] : [
                    'score' => $progress->score === null ? null : $this->score($progress->correct_count, $progress->total_questions, 0),
                ]);
            }
        });
    }

    private function score(int $correctCount, int $totalQuestions, float $penalty): float
    {
        return $totalQuestions > 0 ? max(0, round(round($correctCount * 10 / $totalQuestions, 1) - $penalty, 1)) : 0;
    }
};

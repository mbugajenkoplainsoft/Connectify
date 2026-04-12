<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $timestamp = now();

            foreach ($this->mbtiTypes() as $type) {
                $existing = DB::table('mbti')
                    ->whereRaw('UPPER(TRIM(type)) = ?', [$type])
                    ->orderBy('id')
                    ->first();

                if ($existing) {
                    DB::table('mbti')
                        ->where('id', (int) $existing->id)
                        ->update([
                            'type' => $type,
                            'updated_at' => $timestamp,
                        ]);
                } else {
                    DB::table('mbti')->insert([
                        'type' => $type,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Keep MBTI catalogue data on rollback to avoid accidental data loss in production.
    }

    /**
     * @return array<int, string>
     */
    private function mbtiTypes(): array
    {
        return [
            'INTJ', 'INTP', 'ENTJ', 'ENTP',
            'INFJ', 'INFP', 'ENFJ', 'ENFP',
            'ISTJ', 'ISFJ', 'ESTJ', 'ESFJ',
            'ISTP', 'ISFP', 'ESTP', 'ESFP',
        ];
    }
};

<?php
namespace App\Support;

/** A learning reward, not a cognitive or clinical assessment. */
final class LearningAssessment
{
    public static function result(?int $attempts): array
    {
        // Old records without observed answer checks must remain ungraded.
        if ($attempts === null || $attempts < 1) return ['score'=>null, 'stars'=>null];
        $score = 60 + max(10, 40 - 10 * (min($attempts, 4) - 1));
        return ['score'=>$score, 'stars'=>$score >= 90 ? 3 : ($score >= 80 ? 2 : 1)];
    }

    public static function badges(int $completed, int $threeStar): array
    {
        return [
            ['name'=>'Langkah pertama','description'=>'Selesaikan 1 objek.','earned'=>$completed >= 1,'progress'=>min($completed,1),'target'=>1],
            ['name'=>'Penjelajah kecil','description'=>'Selesaikan 3 objek.','earned'=>$completed >= 3,'progress'=>min($completed,3),'target'=>3],
            ['name'=>'Kolektor pengetahuan','description'=>'Selesaikan 5 objek.','earned'=>$completed >= 5,'progress'=>min($completed,5),'target'=>5],
            ['name'=>'Bintang cerah','description'=>'Raih 3 bintang pada satu objek.','earned'=>$threeStar >= 1,'progress'=>min($threeStar,1),'target'=>1],
        ];
    }
}

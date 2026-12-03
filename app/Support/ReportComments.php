<?php

namespace App\Support;

/**
 * Report-card comments chosen by overall average. Each band holds several
 * wordings per author; the first teacher wording is the school's own list.
 * A seed (the student id) picks the variant so a given learner always gets
 * the same text, while classmates in the same band read differently.
 * Teacher and head wordings never overlap.
 */
final class ReportComments
{
    // ASSUMPTION: band cut-offs are a sensible default; the school did not specify them.
    private const BANDS = [
        80 => [
            'teacher' => [
                'An excellent performance, keep it up.',
                'Excellent work this term. Keep up the good work.',
                'A superb result. Keep it up and aim even higher.',
                'Well done on an excellent term. Continue working just as hard.',
            ],
            'head' => [
                'Outstanding results this term. Congratulations; continue to aim high.',
                'A truly impressive report. The school is proud of this achievement.',
                'Exceptional work. Maintain this level of commitment in the term ahead.',
                'Congratulations on a brilliant result; set the standard for others.',
            ],
        ],
        70 => [
            'teacher' => [
                'Pleasing performance. Should maintain the good standards.',
                'A pleasing result. Keep to these good standards.',
                'Good, steady work this term. Should maintain this level.',
                'A pleasing term overall. Carry on working diligently.',
            ],
            'head' => [
                'A commendable result. Hold on to this standard and keep working steadily.',
                'Good progress shown. Remain consistent and the results will keep improving.',
                'A creditable performance; there is every reason to keep pushing forward.',
                'Encouraging results. Stay focused and maintain these high standards.',
            ],
        ],
        60 => [
            'teacher' => [
                'A satisfactory mark. Could improve with more effort.',
                'A fair result. More effort will lift these marks.',
                'Satisfactory work, but there is room for improvement with extra effort.',
                'An acceptable term. Putting in more effort will bring better results.',
            ],
            'head' => [
                'A fair showing, but there is room to grow. Greater effort will bring better results.',
                'A reasonable outcome. With more dedication a higher standard is within reach.',
                'Average progress. Setting higher goals next term will make a difference.',
                'Satisfactory, yet capable of more. Aim to push beyond the average.',
            ],
        ],
        50 => [
            'teacher' => [
                'A keen student and could do even much better.',
                'Shows keenness in class and can do much better.',
                'A willing learner who could achieve far more.',
                'Keen and hardworking, but could still do much better.',
            ],
            'head' => [
                'Shows real interest in learning and has the ability to achieve a lot more.',
                'Enthusiasm is evident; with sharper focus the marks will rise.',
                'A learner with promise who should now aim for a higher standard.',
                'Eager to learn and able to do better; keep working at it.',
            ],
        ],
        40 => [
            'teacher' => [
                'Capable of producing a better result.',
                'Is capable of much better results than this.',
                'Has the ability to do better; needs to apply it.',
                'Can produce a better result with more concentration.',
            ],
            'head' => [
                'The ability is there; with more focus the marks will improve.',
                'Better results are possible if more time is given to study.',
                'Potential is not yet fully used. Greater application is needed.',
                'Able to do more; regular revision will make the difference.',
            ],
        ],
        30 => [
            'teacher' => [
                'Needs extra lessons for better results.',
                'Extra lessons are needed to improve these results.',
                'Needs additional help and extra lessons to do better.',
                'Should attend extra lessons to improve.',
            ],
            'head' => [
                'Additional lessons and closer supervision at home are advised to lift these results.',
                'Parents are encouraged to arrange extra support so that the results improve.',
                'Considerable improvement is needed; extra help and daily revision are advised.',
                'Support from both school and home is needed to raise this performance.',
            ],
        ],
        20 => [
            'teacher' => [
                'Very slow in grasping new concepts and forgetful, there needs more time to do assigned tasks.',
                'Slow to grasp new concepts and forgetful; needs more time on assigned tasks.',
                'Finds new work difficult and forgets easily. Needs more time to complete tasks.',
            ],
            'head' => [
                'Struggles to retain and apply new work. More time and patient practice on set tasks are needed.',
                'Has difficulty keeping up with new concepts; steady daily practice is essential.',
                'Needs considerably more time and repetition to master the work given.',
            ],
        ],
        0 => [
            'teacher' => [
                'Unsatisfactory, should work hard to improve.',
                'An unsatisfactory result. Must work much harder to improve.',
                'Unsatisfactory performance; should put in hard work to improve.',
            ],
            'head' => [
                'These results are not acceptable. Serious, sustained effort is required to improve.',
                'A disappointing outcome. Urgent and consistent effort is needed from now on.',
                'Performance is well below expectation; a firm commitment to improve is required.',
            ],
        ],
    ];

    /** @param 'teacher'|'head' $author */
    public static function forAverage(?float $average, string $author = 'teacher', int $seed = 0): string
    {
        if ($average === null) {
            return 'No marks have been recorded for this term yet.';
        }

        $author = $author === 'head' ? 'head' : 'teacher';

        foreach (self::BANDS as $min => $variants) {
            if ($average >= $min) {
                $pool = $variants[$author];

                return $pool[abs($seed) % count($pool)];
            }
        }

        return self::BANDS[0][$author][0];
    }

    /** @return list<string> every wording for an author (used by tests) */
    public static function all(string $author): array
    {
        return array_merge(...array_map(fn (array $band) => $band[$author], array_values(self::BANDS)));
    }
}

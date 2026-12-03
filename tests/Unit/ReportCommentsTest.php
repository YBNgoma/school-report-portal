<?php

namespace Tests\Unit;

use App\Support\ReportComments;
use PHPUnit\Framework\TestCase;

class ReportCommentsTest extends TestCase
{
    public function test_comment_matches_overall_average(): void
    {
        $this->assertSame('An excellent performance, keep it up.', ReportComments::forAverage(92.0));
        $this->assertSame('Pleasing performance. Should maintain the good standards.', ReportComments::forAverage(70.0));
        $this->assertSame('Capable of producing a better result.', ReportComments::forAverage(45.5));
        $this->assertSame('Unsatisfactory, should work hard to improve.', ReportComments::forAverage(12.0));
        $this->assertStringContainsString('No marks', ReportComments::forAverage(null));
    }

    public function test_head_wording_differs_from_teacher_wording_in_every_band(): void
    {
        foreach ([95.0, 75.0, 65.0, 55.0, 45.0, 35.0, 25.0, 5.0] as $average) {
            $this->assertNotSame(
                ReportComments::forAverage($average),
                ReportComments::forAverage($average, 'head'),
                "Same comment for both authors at {$average}%",
            );
        }
    }

    public function test_wordings_vary_between_students_but_are_stable_per_student(): void
    {
        $seen = [];
        foreach (range(1, 8) as $seed) {
            $seen[] = ReportComments::forAverage(75.0, 'teacher', $seed);
        }
        $this->assertGreaterThan(1, count(array_unique($seen)));
        $this->assertSame(ReportComments::forAverage(75.0, 'head', 3), ReportComments::forAverage(75.0, 'head', 3));
    }

    public function test_teacher_and_head_pools_never_share_a_wording(): void
    {
        $this->assertSame([], array_intersect(ReportComments::all('teacher'), ReportComments::all('head')));
        $this->assertSame(count(ReportComments::all('teacher')), count(array_unique(ReportComments::all('teacher'))));
    }
}

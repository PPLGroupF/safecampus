<?php

namespace Tests\Unit;

use App\Support\SmallGroupSuppression;
use PHPUnit\Framework\TestCase;

class SmallGroupSuppressionTest extends TestCase
{
    public function test_groups_below_minimum_are_hidden_without_original_number(): void
    {
        $result = SmallGroupSuppression::apply([
            ['label' => 'A', 'jumlah' => 7],
            ['label' => 'B', 'jumlah' => 5],
            ['label' => 'C', 'jumlah' => 4],
            ['label' => 'D', 'jumlah' => 1],
            ['label' => 'E', 'jumlah' => 0],
        ]);

        $this->assertSame([7, 5, null, null, 0], array_column($result, 'jumlah'));
        $this->assertSame([false, false, true, true, false], array_column($result, 'disembunyikan'));
    }

    public function test_format(): void
    {
        $this->assertSame('<5', SmallGroupSuppression::format(3));
        $this->assertSame('12', SmallGroupSuppression::format(12));
        $this->assertSame('0', SmallGroupSuppression::format(0));
    }
}

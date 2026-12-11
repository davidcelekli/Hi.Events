<?php

namespace Tests\Unit\DomainObjects;

use HiEvents\Constants;
use HiEvents\DomainObjects\CapacityAssignmentDomainObject;
use Tests\TestCase;

class CapacityAssignmentDomainObjectTest extends TestCase
{
    public function test_available_capacity_is_capacity_minus_used(): void
    {
        $this->assertSame(51, $this->assignment(capacity: 300, used: 249)->getAvailableCapacity());
    }

    public function test_an_assignment_without_capacity_is_unlimited(): void
    {
        $assignment = $this->assignment(capacity: null, used: 249);

        $this->assertTrue($assignment->isCapacityUnlimited());
        $this->assertSame(Constants::INFINITE, $assignment->getAvailableCapacity());
        $this->assertSame(0.0, (float) $assignment->getPercentageUsed());
    }

    public function test_percentage_used_is_rounded_to_two_decimals(): void
    {
        $this->assertSame(33.33, $this->assignment(capacity: 3, used: 1)->getPercentageUsed());
        $this->assertSame(83.0, $this->assignment(capacity: 300, used: 249)->getPercentageUsed());
    }

    public function test_a_zero_capacity_reports_no_percentage_instead_of_dividing_by_zero(): void
    {
        $this->assertSame(0.0, (float) $this->assignment(capacity: 0, used: 0)->getPercentageUsed());
    }

    private function assignment(?int $capacity, int $used): CapacityAssignmentDomainObject
    {
        return (new CapacityAssignmentDomainObject)
            ->setCapacity($capacity)
            ->setUsedCapacity($used);
    }
}

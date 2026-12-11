<?php

declare(strict_types=1);

namespace Tests\Feature\Services\Domain\CapacityAssignment;

use HiEvents\DomainObjects\CapacityAssignmentDomainObject;
use HiEvents\DomainObjects\Enums\CapacityAssignmentAppliesTo;
use HiEvents\DomainObjects\Enums\EventType;
use HiEvents\DomainObjects\Status\CapacityAssignmentStatus;
use HiEvents\Services\Domain\CapacityAssignment\CreateCapacityAssignmentService;
use HiEvents\Services\Domain\Product\Exception\UnrecognizedProductIdException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Support\InsertsRecurringEventRows;
use Tests\TestCase;

class CreateCapacityAssignmentServiceTest extends TestCase
{
    use DatabaseTransactions;
    use InsertsRecurringEventRows;

    private CreateCapacityAssignmentService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = $this->app->make(CreateCapacityAssignmentService::class);
        $this->insertAccountAndOrganizer();
        $this->eventId = $this->insertEvent(EventType::SINGLE->name);
    }

    public function test_used_capacity_starts_from_the_sales_of_every_price_of_the_assigned_products(): void
    {
        $regular = $this->insertProduct();
        $this->insertPrice($regular, initialQuantity: 500, quantitySold: 209);
        $tiered = $this->insertProduct();
        $this->insertPrice($tiered, initialQuantity: 50, quantitySold: 4);
        $this->insertPrice($tiered, initialQuantity: 50, quantitySold: 3);
        $unassigned = $this->insertProduct();
        $this->insertPrice($unassigned, initialQuantity: 50, quantitySold: 40);

        $assignment = $this->create([$regular, $tiered]);

        $this->assertSame(216, $assignment->getUsedCapacity());
        $this->assertSame(216, (int) DB::table('capacity_assignments')->where('id', $assignment->getId())->value('used_capacity'));
    }

    public function test_the_assigned_products_are_linked_to_the_assignment(): void
    {
        $first = $this->insertProduct();
        $this->insertPrice($first, initialQuantity: 10);
        $second = $this->insertProduct();
        $this->insertPrice($second, initialQuantity: 10);

        $assignment = $this->create([$first, $second]);

        $linked = DB::table('product_capacity_assignments')
            ->where('capacity_assignment_id', $assignment->getId())
            ->pluck('product_id')
            ->sort()
            ->values()
            ->all();
        $this->assertSame([$first, $second], $linked);
    }

    public function test_a_product_from_another_event_is_rejected(): void
    {
        $ownEvent = $this->eventId;
        $this->eventId = $this->insertEvent(EventType::SINGLE->name);
        $foreign = $this->insertProduct();
        $this->insertPrice($foreign, initialQuantity: 10);
        $this->eventId = $ownEvent;

        $this->expectException(UnrecognizedProductIdException::class);

        $this->create([$foreign]);
    }

    private function create(array $productIds): CapacityAssignmentDomainObject
    {
        return $this->service->createCapacityAssignment(
            (new CapacityAssignmentDomainObject)
                ->setName('Shared pool')
                ->setEventId($this->eventId)
                ->setCapacity(300)
                ->setAppliesTo(CapacityAssignmentAppliesTo::PRODUCTS->name)
                ->setStatus(CapacityAssignmentStatus::ACTIVE->name),
            $productIds,
        );
    }
}

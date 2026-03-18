<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    public function testOrderStatusAllowsValidTransition(): void
    {
        $this->assertTrue(OrderStatus::canTransition('new', 'confirmed'));
        $this->assertTrue(OrderStatus::canTransition('confirmed', 'processing'));
        $this->assertTrue(OrderStatus::canTransition('processing', 'shipped'));
        $this->assertTrue(OrderStatus::canTransition('shipped', 'completed'));
    }

    public function testOrderStatusRejectsInvalidTransition(): void
    {
        $this->assertFalse(OrderStatus::canTransition('new', 'shipped'));
        $this->assertFalse(OrderStatus::canTransition('completed', 'processing'));
        $this->assertFalse(OrderStatus::canTransition('cancelled', 'confirmed'));
    }
}


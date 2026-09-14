<?php

use App\Services\Admin\OrderItemWorkflowService;
use Illuminate\Validation\ValidationException;

test('order item workflow accepts defined transitions only', function () {
    $service = app(OrderItemWorkflowService::class);

    $service->assertTransition('ready', 'in_progress');
    $service->assertTransition('ready', 'completed');
    $service->assertTransition('in_progress', 'ready');

    expect(fn () => $service->assertTransition('completed', 'in_progress'))
        ->toThrow(ValidationException::class);
});
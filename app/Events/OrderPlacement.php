<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderPlacement implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;
    public $order;
    public $restaurantId;
    /**
     * Create a new event instance.
     */
    public function __construct($order)
    {
        $this->order = $order;
        $this->restaurantId = $order['store_id']; // Get the restaurant ID
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('restaurant.' . $this->restaurantId),
        ];
    }

    public function broadcastWith()
    {
        return [
            'order_id' => $this->order['id'],
            'order_details' => $this->order, // Send relevant order details
        ];
    }

    public function broadcastAs()
    {
        return 'order.placed';
    }
}

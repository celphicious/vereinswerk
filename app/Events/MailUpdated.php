<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;


class MailUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $curCount;
	public $totalCount;
	public $mailLogId;
	public $status;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct($totalCount, $curCount, $mailLogId = null, $status = 'running')
    {
		$this->totalCount = $totalCount;
		$this->curCount = $curCount;
		$this->mailLogId = $mailLogId;
		$this->status = $status;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn()
    {
        return new Channel('mailstatus');
    }
}

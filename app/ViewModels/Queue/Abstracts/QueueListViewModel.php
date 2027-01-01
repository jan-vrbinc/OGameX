<?php

namespace OGame\ViewModels\Queue\Abstracts;

class QueueListViewModel
{
    /**
     * Constructor.
     *
     * @param array<QueueViewModel> $queue
     */
    public function __construct(
        /**
         * List of queue items.
         */
        public array $queue,
        /**
         * Maximum total items allowed in the queue (active + waiting).
         */
        public int $maxItemsInQueue = 2,
    ) {
    }

    /**
     * Get amount of items in the queue.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->queue);
    }

    /**
     * Determine whether the queue has reached its maximum capacity.
     *
     * @return bool
     */
    public function isQueueFull(): bool
    {
        return count($this->queue) >= $this->maxItemsInQueue;
    }
}

<?php

use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Input\InputArgument;

class CConsole_Command_Queue_MonitorCommand extends CConsole_Command {
    /**
     * @var string
     */
    protected $name = 'queue:monitor';

    /**
     * @var string
     */
    protected $description = 'Show queue sizes and raise CQueue_Event_QueueBusy for queues over the threshold';

    /**
     * @return int
     */
    public function handle() {
        $max = (int) $this->option('max');
        $maxAge = $this->option('max-age') !== null ? (int) $this->option('max-age') : null;
        $rows = [];
        foreach ($this->parseQueues((string) $this->argument('queues')) as list($connection, $queueName)) {
            $rows[] = $this->inspect($connection, $queueName, $max, $maxAge);
        }

        if ($this->option('json')) {
            $this->line(json_encode($rows));

            return 0;
        }

        $this->table(['Connection', 'Queue', 'Size', 'Pending', 'Delayed', 'Reserved', 'Oldest pending (s)', 'Status'], array_map(function ($row) {
            return [
                $row['connection'], $row['queue'], $row['size'], $row['pending'], $row['delayed'], $row['reserved'],
                $row['oldestPendingAge'] === null ? '-' : $row['oldestPendingAge'],
                $row['busy'] ? '<fg=red>BUSY</>' : '<fg=green>OK</>',
            ];
        }, $rows));

        return 0;
    }

    /**
     * Sizes of one queue; dispatches CQueue_Event_QueueBusy when over a threshold.
     *
     * @param string   $connection
     * @param string   $queueName
     * @param int      $max
     * @param null|int $maxAge
     *
     * @return array
     */
    public function inspect($connection, $queueName, $max, $maxAge = null) {
        $queue = CQueue::queuer()->connection($connection);
        $size = (int) $queue->size($queueName);
        $hasDetail = $queue instanceof CQueue_AbstractQueue;
        $oldest = $hasDetail ? $queue->creationTimeOfOldestPendingJob($queueName) : null;
        $age = $oldest !== null ? max(0, CCarbon::now()->getTimestamp() - (int) $oldest) : null;
        $busy = $size > $max || ($maxAge !== null && $age !== null && $age > $maxAge);
        if ($busy) {
            c::event(new CQueue_Event_QueueBusy($connection, $queueName, $size, $age));
        }

        return [
            'connection' => $connection,
            'queue' => $queueName,
            'size' => $size,
            'pending' => $hasDetail ? $queue->pendingSize($queueName) : null,
            'delayed' => $hasDetail ? $queue->delayedSize($queueName) : null,
            'reserved' => $hasDetail ? $queue->reservedSize($queueName) : null,
            'oldestPendingAge' => $age,
            'busy' => $busy,
        ];
    }

    /**
     * "redis:default,database:mail" or "default"; a name without connection uses queue.default.
     *
     * @param string $value
     *
     * @return array list of [connection, queue]
     */
    public function parseQueues($value) {
        $default = CF::config('queue.default');
        $list = [];
        foreach (array_filter(array_map('trim', explode(',', $value))) as $item) {
            if (strpos($item, ':') !== false) {
                list($connection, $queue) = explode(':', $item, 2);
            } else {
                list($connection, $queue) = [$default, $item];
            }
            $list[] = [$connection, $queue];
        }
        if (!$list) {
            $list[] = [$default, CF::config('queue.connections.' . $default . '.queue', 'default')];
        }

        return $list;
    }

    /**
     * @return array
     */
    protected function getArguments() {
        return [
            ['queues', InputArgument::OPTIONAL, 'Comma separated connection:queue list; defaults to the default queue'],
        ];
    }

    /**
     * @return array
     */
    protected function getOptions() {
        return [
            ['max', null, InputOption::VALUE_REQUIRED, 'Busy when the queue holds more jobs than this', 1000],
            ['max-age', null, InputOption::VALUE_REQUIRED, 'Busy when the oldest pending job waited longer than this many seconds'],
            ['json', null, InputOption::VALUE_NONE, 'Print the result as JSON'],
        ];
    }
}

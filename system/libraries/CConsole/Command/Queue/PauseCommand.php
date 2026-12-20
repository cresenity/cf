<?php

class CConsole_Command_Queue_PauseCommand extends CConsole_Command {
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'queue:pause
                            {queue : The queue name, optionally prefixed with its connection (connection:queue)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pause job processing for a queue';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle() {
        list($connection, $queue) = static::parseQueue($this->argument('queue'));

        CQueue::queuer()->pause($connection, $queue);

        $this->info('Job processing on queue [' . $connection . ':' . $queue . '] has been paused.');

        return 0;
    }

    /**
     * Split "connection:queue" into its parts; a bare queue uses the default connection.
     *
     * @param string $queue
     *
     * @return array
     */
    public static function parseQueue($queue) {
        list($connection, $name) = array_pad(explode(':', $queue, 2), 2, null);

        if ($name === null) {
            return [CF::config('queue.default'), $connection];
        }

        return [$connection, $name];
    }
}

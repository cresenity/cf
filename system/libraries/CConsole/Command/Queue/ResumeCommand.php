<?php

class CConsole_Command_Queue_ResumeCommand extends CConsole_Command {
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'queue:resume
                            {queue : The queue name, optionally prefixed with its connection (connection:queue)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Resume job processing for a paused queue';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle() {
        list($connection, $queue) = static::parseQueue($this->argument('queue'));

        CQueue::queuer()->resume($connection, $queue);

        $this->info('Job processing on queue [' . $connection . ':' . $queue . '] has been resumed.');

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

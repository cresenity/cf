<?php

/**
 * Description of DaemonStopCommand.
 */
class CConsole_Command_Daemon_DaemonStopCommand extends CConsole_Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'daemon:stop {class} {--wait=60 : Seconds to wait for the process to exit}';

    public function handle() {
        CConsole::domainRequired($this);
        $class = $this->argument('class');

        $errCode = 0;
        $errMessage = '';
        $daemonRunner = CDaemon::createRunner($class);
        if (!$daemonRunner->isRunning()) {
            $errCode++;
            $errMessage = $class . ' already stopped';
        }
        if ($errCode == 0) {
            $this->info('Stopping ' . $class);

            try {
                // The daemon removes its pid file on shutdown before the process exits, so wait on the pid itself.
                $pid = trim((string) $daemonRunner->getPid());
                $stopped = $daemonRunner->stop();

                $deadline = microtime(true) + max(0, (int) $this->option('wait'));
                while (CDaemon_Utils::daemonIsRunningWithPid($pid, $class) && microtime(true) < $deadline) {
                    usleep(250000);
                }
                if (CDaemon_Utils::daemonIsRunningWithPid($pid, $class)) {
                    $errCode++;
                    $errMessage = 'Daemon ' . $class . ' is still running after stop signal';
                } else {
                    $this->info('Daemon ' . $class . ' is stopped now');
                }
            } catch (Exception $ex) {
                $errCode++;
                $errMessage = $ex->getMessage();
            }
        }

        if ($errCode > 0) {
            $this->error($errMessage);

            return 1;
        }

        return 0;
    }
}

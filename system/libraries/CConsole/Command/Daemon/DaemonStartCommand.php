<?php

/**
 * Description of DaemonStartCommand.
 */
class CConsole_Command_Daemon_DaemonStartCommand extends CConsole_Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'daemon:start {class} {--domain= : Domain the daemon runs under (default: the CLI domain)}';

    public function handle() {
        CConsole::domainRequired($this);
        $class = $this->argument('class');

        $errCode = 0;
        $errMessage = '';
        $domain = $this->option('domain') ?: null;
        if ($domain !== null && !CF::domainExists($domain)) {
            $this->error('Domain ' . $domain . ' is not exists on data file');

            return 1;
        }
        $domain = $domain ?: CConsole::domain();
        if (substr((string) $domain, -5) === '.test') {
            $this->warn('Using domain ' . $domain . '; pass --domain=<domain> to run under the real site domain');
        }
        $daemonRunner = CDaemon::createRunner($class, $domain);
        if ($daemonRunner->isRunning()) {
            $errCode++;
            $errMessage = $class . ' already running';
        }
        if ($errCode == 0) {
            $this->info('Starting ' . $class . ' on ' . $domain);

            try {
                $started = $daemonRunner->run();
                $this->info('Daemon ' . $class . ' is running now');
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

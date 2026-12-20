<?php

/**
 * @deprecated the CLI domain comes from --domain/CF_DOMAIN or the app directory
 */
class CConsole_Command_Domain_DomainSwitchCommand extends CConsole_Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'domain:switch {domain}';

    /**
     * @return int
     */
    public function handle() {
        $this->warn('domain:switch is deprecated and does nothing; pass --domain=<domain> (or env CF_DOMAIN) to phpcf instead.');

        return static::SUCCESS;
    }
}

<?php

class CWebSocket_Daemon_WebSocketService extends CDaemon_ServiceAbstract {
    protected $loopInterval = 60;

    protected $websocketOptions = [];

    public function setup() {
        $options = [];
        $options['host'] = '0.0.0.0';
        $options['port'] = '6001';
        $options['disableStatistics'] = false;
        $options['statisticInterval'] = CF::config('websocket.statistics.interval_in_seconds', 3600);
        $options['debug'] = CF::config('app.debug');
        $options['loop'] = null;
        $this->websocketOptions = $options;
        $this->runWebSocketServer($this->websocketOptions);
    }

    /**
     * Run the websocket server until its event loop stops, then let the daemon exit.
     *
     * @param array $options
     *
     * @return void
     */
    protected function runWebSocketServer(array $options) {
        $process = new CWebSocket_Process_StartServer($options, new CDaemon_Output());
        $process->start();
        // The event loop replaces the daemon's SIGTERM handler, so a stopped loop means shutdown.
        $this->shutdown = true;
    }

    public function execute() {
    }
}

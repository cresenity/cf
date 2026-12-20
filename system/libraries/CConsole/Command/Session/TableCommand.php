<?php

class CConsole_Command_Session_TableCommand extends CConsole_Command {
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'session:table
                            {--table= : Table name, defaults to session.table}
                            {--connection= : Database connection, defaults to session.connection}
                            {--run : Create the table instead of printing the SQL}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Print or create the table used by the database session driver';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle() {
        $config = CSession::manager()->getSessionConfig();
        $table = $this->option('table') ?: carr::get($config, 'table', 'session');
        $sql = static::createTableSql($table);

        if (!$this->option('run')) {
            $this->line($sql);

            return 0;
        }

        $connection = $this->option('connection') ?: (carr::get($config, 'driver') === 'database' ? carr::get($config, 'storage') : null);
        $db = c::db($connection ?: 'default');
        if ($db->getSchemaBuilder()->hasTable($table)) {
            $this->error('Table [' . $table . '] already exists.');

            return 1;
        }
        $db->statement($sql);
        $this->info('Table [' . $table . '] created.');

        return 0;
    }

    /**
     * SQL creating the session table in CF's column convention.
     *
     * @param string $table
     *
     * @return string
     */
    public static function createTableSql($table = 'session') {
        return 'CREATE TABLE `' . str_replace('`', '', $table) . "` (
  `session_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(255) NOT NULL,
  `payload` longtext NULL,
  `last_activity` int NULL,
  `user_id` bigint unsigned NULL,
  `ip_address` varchar(45) NULL,
  `user_agent` text NULL,
  `created` datetime NULL,
  `createdby` varchar(255) NULL,
  `updated` datetime NULL,
  `updatedby` varchar(255) NULL,
  `deleted` datetime NULL,
  `deletedby` varchar(255) NULL,
  `status` int NOT NULL DEFAULT 1,
  PRIMARY KEY (`session_id`),
  UNIQUE KEY `uq_key` (`key`),
  KEY `idx_last_activity` (`last_activity`),
  KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    }
}

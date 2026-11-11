<?php

class CEmail_Config {
    use CTrait_HasOptions;

    /**
     * @var string
     */
    protected $driver;

    /**
     * @var string
     */
    protected $username;

    /**
     * @var string
     */
    protected $password;

    /**
     * @var string
     */
    protected $host;

    /**
     * @var string
     */
    protected $port;

    /**
     * @var string
     */
    protected $secure;

    /**
     * @var string
     */
    protected $protocol;

    /**
     * @var string
     */
    protected $from;

    /**
     * @var string
     */
    protected $fromName;

    /**
     * Nama driver lama (huruf kecil, tanpa _/-) → transport CEmail_MailManager.
     *
     * @var array
     */
    protected static $driverToTransportMap = [
        'smtp' => 'smtp',
        'sendgrid' => 'sendgrid',
        'ses' => 'ses',
        'sesv2' => 'sesV2',
        'brevo' => 'brevo',
        'sendinblue' => 'brevo',
        'mailersend' => 'mailersend',
        'mailgun' => 'mailgun',
        'kirimemail' => 'kirimemail',
        'mail' => 'mail',
        'sendmail' => 'sendmail',
        'null' => 'array',
        'array' => 'array',
        'log' => 'log',
        'elasticemail' => 'smtp',
        'postmarkapp' => 'postmark',
        'postmark' => 'postmark',
    ];

    protected static $smtpHostToDriverMap = [
        'smtp.sendgrid.net' => 'sendgrid',
        'smtp.mailgun.org' => 'mailgun',
        'smtp.elasticemail.com' => 'elasticemail',
        'smtp25.elasticemail.com' => 'elasticemail',
        'smtp.postmarkapp.com' => 'postmarkapp',
        'smtp.amazonaws.com' => 'ses',
        'smtp.mailersend.com' => 'mailersend',
        'smtp-relay.brevo.com' => 'brevo',
        'smtp-relay.sendinblue.com' => 'brevo',
    ];

    /**
     * Konflik yang sudah dilaporkan di proses ini.
     *
     * @var array
     */
    protected static $reportedConflicts = [];

    /**
     * Provider yang ditebak dari host SMTP, null bila host tidak dikenali.
     *
     * @param string $host
     *
     * @return null|string
     */
    public static function driverForSmtpHost($host) {
        return carr::get(static::$smtpHostToDriverMap, $host);
    }

    /**
     * Konversi config `email.mailers.<name>` (bentuk modern: transport + field spesifik transport itu)
     * ke bentuk array config pengirim lama (`driver` + host/port/username/password/secure, field lain
     * dibawa apa adanya supaya toMailerConfig()->getOption() tetap bisa membacanya - key/secret/region/
     * token/domain/dst). `driver` diisi nama transport-nya sendiri (bukan nama mailer) - transportForDriver()
     * memetakannya balik secara identitas untuk semua transport yang ada di email.mailers bawaan.
     *
     * @param string $mailerName
     *
     * @return null|array null bila mailer tidak dikenal atau tidak punya transport
     */
    public static function mailerConfigToLegacyOptions($mailerName) {
        $mailerConfig = CF::config('email.mailers.' . $mailerName);
        if (!is_array($mailerConfig) || c::blank(carr::get($mailerConfig, 'transport'))) {
            return null;
        }

        $options = $mailerConfig;
        $options['driver'] = $mailerConfig['transport'];
        if (!isset($options['secure'])) {
            //config smtp modern memakai 'encryption' (tls/ssl), bukan 'secure'
            $options['secure'] = carr::get($mailerConfig, 'encryption');
        }

        return $options;
    }

    /**
     * Pesan bila provider yang ditebak dari smtp_host berbeda dari MAIL_MAILER yang diisi eksplisit di env
     * (CEmail::sender() tidak membaca MAIL_MAILER), selain itu null.
     *
     * @param string       $driver
     * @param string       $host
     * @param false|string $mailer nilai MAIL_MAILER; false membaca dari env
     *
     * @return null|string
     */
    public static function mailerEnvConflict($driver, $host, $mailer = false) {
        if ($mailer === false) {
            $mailer = c::env('MAIL_MAILER');
        }
        if (c::blank($mailer)) {
            return null;
        }
        $mailerTransport = CF::config('email.mailers.' . $mailer . '.transport', $mailer);
        if (static::transportForDriver($driver) === static::transportForDriver($mailerTransport)) {
            return null;
        }

        return "provider '" . $driver . "' ditebak dari smtp_host '" . $host . "', tetapi MAIL_MAILER='" . $mailer
            . "'. CEmail::sender() tidak membaca MAIL_MAILER; isi 'driver' pada config pengirim atau samakan app.smtp_host.";
    }

    /**
     * Catat peringatan konflik sekali per proses; tidak mengubah provider yang dipakai.
     *
     * @param string $driver
     * @param string $host
     *
     * @return void
     */
    protected static function reportMailerEnvConflict($driver, $host) {
        $message = static::mailerEnvConflict($driver, $host);
        if ($message !== null && !isset(static::$reportedConflicts[$message])) {
            static::$reportedConflicts[$message] = true;
            CLogger::warning('CEmail_Config: ' . $message);
        }
    }

    public function __construct($options = []) {
        $options = $this->reformatOptions($options);
        $this->options = $options;
        $this->driver = carr::get($options, 'driver');
        $this->username = carr::get($options, 'username');
        $this->password = carr::get($options, 'password');
        $this->host = carr::get($options, 'host');
        $this->port = carr::get($options, 'port');
        $this->secure = carr::get($options, 'secure');
        $this->protocol = carr::get($options, 'protocol', 'tcp');
        $this->from = carr::get($options, 'from');
        $this->fromName = carr::get($options, 'from_name');
    }

    public function reformatOptions($config) {
        $config = $this->mergeWithDefaultConfig($config);

        $isLegacyOptions = !carr::get($config, 'driver');

        $newConfig = $config;

        if ($isLegacyOptions) {
            CF::deprecated('CEmail_Config smtp_* options', "'driver' => '<smtp|sendgrid|...>' + host/port/username/password (bentuk email.mailers.<name>)", '1.9');
            $smtpHost = carr::get($config, 'host', carr::get($config, 'smtp_host'));
            if ($smtpHost == null) {
                //driver maupun host sama-sama kosong. Fallback ke email.mailers.<MAIL_MAILER> HANYA bila
                //MAIL_MAILER eksplisit diisi developer di env - email.default sendiri berdefault 'mail'
                //walau env kosong total, jadi membaca CF::config('email.default') di sini akan diam-diam
                //memilih transport mail() untuk app yang tidak mengisi config email apa pun sama sekali.
                $mailer = c::env('MAIL_MAILER');
                $fallbackOptions = c::blank($mailer) ? null : static::mailerConfigToLegacyOptions($mailer);
                if ($fallbackOptions === null) {
                    throw new CEmail_Exception_InvalidConfigException('Konfigurasi email tidak punya driver maupun host SMTP; isi salah satu dari: driver, host/smtp_host, app.email.host, app.smtp_host');
                }

                $newConfig = $fallbackOptions;
                $newConfig['from'] = carr::get($config, 'from', carr::get($config, 'smtp_from'));
                $newConfig['from_name'] = carr::get($config, 'from_name', carr::get($config, 'smtp_from_name'));
                if (c::blank($newConfig['from'])) {
                    $newConfig['from'] = CF::config('email.from.address');
                }
                if (c::blank($newConfig['from_name'])) {
                    $newConfig['from_name'] = CF::config('email.from.name');
                }

                return $newConfig;
            }

            $driver = carr::get(static::$smtpHostToDriverMap, $smtpHost, 'smtp');
            static::reportMailerEnvConflict($driver, $smtpHost);

            $newConfig = [];
            $newConfig['driver'] = $driver;
            $newConfig['username'] = carr::get($config, 'username', carr::get($config, 'smtp_username'));
            $newConfig['password'] = carr::get($config, 'password', carr::get($config, 'smtp_password'));
            $newConfig['from'] = carr::get($config, 'from', carr::get($config, 'smtp_from'));
            $newConfig['from_name'] = carr::get($config, 'from_name', carr::get($config, 'smtp_from_name'));
            $newConfig['secure'] = carr::get($config, 'secure', carr::get($config, 'smtp_secure'));
            if ($driver == 'smtp' || carr::get(static::$driverToTransportMap, $driver) === 'smtp') {
                $newConfig['host'] = carr::get($config, 'host', carr::get($config, 'smtp_host'));
                $newConfig['port'] = carr::get($config, 'port', carr::get($config, 'smtp_port'));
            }
        }

        return $newConfig;
    }

    public function mergeWithDefaultConfig($config) {
        if (!isset($config['from']) || c::blank($config['from'])) {
            $config['from'] = static::resolveFrom($config);
        }

        if (!isset($config['from_name']) || c::blank($config['from_name'])) {
            $config['from_name'] = static::resolveFromName($config);
        }
        if (!isset($config['host']) || c::blank($config['host'])) {
            $config['host'] = carr::get($config, 'smtp_host', CF::config('app.email.host', CF::config('app.smtp_host')));
        }
        if (!isset($config['username']) || c::blank($config['username'])) {
            $config['username'] = carr::get($config, 'smtp_username', CF::config('app.email.username', CF::config('app.smtp_username')));
        }
        if (!isset($config['password']) || c::blank($config['password'])) {
            $config['password'] = carr::get($config, 'smtp_password', CF::config('app.email.password', CF::config('app.smtp_password')));
        }

        if (!isset($config['secure']) || c::blank($config['secure'])) {
            $config['secure'] = carr::get($config, 'smtp_secure', CF::config('app.email.secure', CF::config('app.smtp_secure')), 'tls');
        }

        return $config;
    }

    /**
     * @return string
     */
    /**
     * Alamat pengirim: from → smtp_from → config pengirim → app.email.from → app.smtp_from. Satu-satunya
     * urutan yang dipakai Sender dan Config.
     *
     * @return null|string
     */
    public static function resolveFrom(array $options, CEmail_Config $config = null) {
        foreach (['from', 'smtp_from'] as $key) {
            if (!c::blank(carr::get($options, $key))) {
                return carr::get($options, $key);
            }
        }
        if ($config && !c::blank($config->getFrom())) {
            return $config->getFrom();
        }

        return CF::config('app.email.from', CF::config('app.smtp_from'));
    }

    /**
     * Nama pengirim: from_name → smtp_from_name → config pengirim → app.email.from_name → app.smtp_from_name.
     *
     * @return null|string
     */
    public static function resolveFromName(array $options, CEmail_Config $config = null) {
        foreach (['from_name', 'smtp_from_name'] as $key) {
            if (!c::blank(carr::get($options, $key))) {
                return carr::get($options, $key);
            }
        }
        if ($config && !c::blank($config->getFromName())) {
            return $config->getFromName();
        }

        return CF::config('app.email.from_name', CF::config('app.smtp_from_name'));
    }

    /**
     * Enkripsi SMTP yang dinormalkan dari nilai `secure` apa pun yang ditulis app:
     * tls/starttls → 'tls', ssl → 'ssl', false/'false'/none/'' → null.
     *
     * @return null|string
     */
    public function getEncryption() {
        $secure = strtolower(trim((string) $this->secure));
        if (in_array($secure, ['tls', 'starttls', 'true', '1'], true)) {
            return 'tls';
        }
        if ($secure === 'ssl') {
            return 'ssl';
        }

        return null;
    }

    /**
     * Konfigurasi ini dalam bentuk `email.mailers.<name>` yang dibaca CEmail_MailManager::build().
     * Driver lama dipetakan ke transport: smtp→smtp, sendgrid→sendgrid, ses/sesV2→ses/sesV2, brevo→brevo,
     * mailersend→mailersend, mailgun→mailgun, kirimemail→kirimemail, mail→mail, null→array,
     * elasticemail→smtp, postmarkapp→postmark.
     *
     * @param mixed $driver
     *
     * @return array
     */
    /**
     * Transport CEmail_MailManager untuk nama driver lama.
     *
     * @param string $driver
     *
     * @return string
     */
    public static function transportForDriver($driver) {
        return carr::get(static::$driverToTransportMap, strtolower(str_replace(['_', '-'], '', (string) $driver)), (string) $driver);
    }

    public function toMailerConfig($name = null) {
        $driver = (string) $this->driver;
        $transport = static::transportForDriver($driver);
        $config = ['name' => $name ?: 'legacy-' . $driver, 'transport' => $transport];

        switch ($transport) {
            case 'smtp':
                $encryption = $this->getEncryption();
                $port = $this->port ?: ($encryption === 'ssl' ? 465 : ($encryption === 'tls' ? 587 : 25));
                $config += [
                    'host' => $this->host,
                    'port' => (int) $port,
                    'encryption' => $encryption ? 'tls' : null,
                    'username' => $this->username ?: null,
                    'password' => $this->password ?: null,
                    'timeout' => $this->getOption('timeout'),
                    'local_domain' => $this->getOption('domain'),
                ];
                if ($this->getOption('stream')) {
                    $config['stream'] = $this->getOption('stream');
                }

                break;
            case 'sendgrid':
            case 'mailersend':
                $config['key'] = $this->getOption('key', $this->password);

                break;
            case 'brevo':
                $config['key'] = $this->getOption('key') ?: (CF::config('email.mailers.brevo.key') ?: (CF::config('vendor.brevo.api_key') ?: $this->password));

                break;
            case 'kirimemail':
                $config['username'] = $this->username;
                $config['key'] = $this->getOption('key', $this->password);

                break;
            case 'mailgun':
                $config['secret'] = $this->getOption('secret', $this->password);
                $config['domain'] = $this->getOption('domain', CF::config('vendor.mailgun.domain'));
                if ($this->getOption('endpoint')) {
                    $config['endpoint'] = $this->getOption('endpoint');
                }

                break;
            case 'ses':
            case 'sesV2':
                $config['key'] = $this->getOption('key', CF::config('vendor.ses.key')) ?: $this->username;
                $config['secret'] = $this->getOption('secret', CF::config('vendor.ses.secret')) ?: $this->password;
                $config['region'] = $this->getOption('region', $this->getOption('ses_region', CF::config('vendor.ses.region'))) ?: ($this->getOption('smtp_region') ?: 'ap-southeast-1');
                if ($this->getOption('token')) {
                    $config['token'] = $this->getOption('token');
                }

                break;
            case 'postmark':
                $config['token'] = $this->getOption('token', $this->password);

                break;
        }
        if ($this->from) {
            // ikut di config agar CEmail_MailManager::setGlobalAddress memasang pengirim bawaan mailer
            $config['from'] = array_filter(['address' => $this->from, 'name' => $this->fromName]);
        }

        return array_filter($config, function ($value) {
            return $value !== null;
        });
    }

    public function getDriver() {
        return $this->driver;
    }

    /**
     * @return string
     */
    public function getUsername() {
        return $this->username;
    }

    public function getPassword() {
        return $this->password;
    }

    public function getHost() {
        return $this->host;
    }

    public function getPort() {
        return $this->port;
    }

    public function getSecure() {
        return $this->secure;
    }

    public function getProtocol() {
        return $this->protocol;
    }

    public function getFrom() {
        return $this->from;
    }

    public function getFromName() {
        return $this->fromName;
    }

    public function get($key, $default = null) {
        return carr::get($this->options, $key, $default);
    }
}

<?php

defined('SYSPATH') or die('No direct access allowed.');

class CView {
    /**
     * @var callable[]
     */
    private static $bladeResolvingCallbacks = [];

    /**
     * Hint path delimiter value.
     *
     * @var string
     */
    const HINT_PATH_DELIMITER = '::';

    /**
     * Default view folder.
     *
     * @var string
     */
    const VIEW_FOLDER = 'views';

    /**
     * Creates a new CView using the given parameters.
     *
     * @param null|mixed $name
     * @param mixed      $data
     * @param mixed      $mergeData
     *
     * @return CView_Factory|CView_View
     */
    public static function factory($name = null, $data = [], $mergeData = []) {
        if ($name == null) {
            return CView_Factory::instance();
        }
        return CView_Factory::instance()->make($name, $data);
        //return new CView($name, $data, $type);
    }

    /**
     * Check a CView is exists.
     *
     * @param string $name
     *
     * @return bool
     */
    public static function exists($name) {
        return CView_Factory::instance()->exists($name);
    }

    public static function blade() {
        return CView_Compiler_BladeCompiler::instance();
    }

    /**
     * Run the callback when the Blade compiler is first created (directive registration).
     *
     * @param callable $callback
     *
     * @return void
     */
    public static function resolvingBlade(callable $callback) {
        if (class_exists('CView_Compiler_BladeCompiler', false)) {
            CView_Compiler_BladeCompiler::resolving($callback);

            return;
        }
        static::$bladeResolvingCallbacks[] = $callback;
    }

    /**
     * Take the callbacks queued before the Blade compiler class was loaded.
     *
     * @return callable[]
     */
    public static function pullBladeResolvingCallbacks() {
        $callbacks = static::$bladeResolvingCallbacks;
        static::$bladeResolvingCallbacks = [];

        return $callbacks;
    }

    public static function finder() {
        return CView_Finder::instance();
    }

    public static function engineResolver() {
        return CView_EngineResolver::instance();
    }
}

// End CView

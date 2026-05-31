<?php

namespace ShipmondoShipping\Lib\Abstracts;

abstract class Project
{
    use \ShipmondoShipping\Lib\Traits\classLoader;
    use \ShipmondoShipping\Lib\Traits\FileHandler;
    use \ShipmondoShipping\Lib\Traits\Templating;

    /**
     * @var array
     */
    protected static $info = [];

    public function __construct($namespace, $root)
    {
        $this->setInfo('namespace', $namespace);
        $this->setInfo('root', wp_normalize_path($root));

        $this->setInfo('data', $this->readProjectData());

        if (is_admin()) {
            $admin_class = static::getAdminClassName();

            if (class_exists($admin_class)) {
                $this->setInfo('admin', new $admin_class());
            }
        }

        $this->register_classes();
    }

    protected static function setInfo(string $name, $info)
    {
        static::$info[$name] = $info;
    }

    public static function getInfo(string $name, $default = null)
    {
        if (isset(static::$info[$name])) {
            return static::$info[$name];
        }

        return $default;
    }

    public static function getData(string $name, $default = null)
    {
        $data = static::getInfo('data');

        if (is_array($data) && isset($data[$name])) {
            return $data[$name];
        }

        return $default;
    }

    /**
     * Read project data from plugin file og theme
     *
     * @return array|\WP_Theme
     */
    abstract protected function readProjectData();

    /**
     * Return name of admin class to autoload when on the admin panel.
     *
     * @return string
     */
    abstract protected function getAdminClassName();

    /**
     * Get project root path
     *
     * @param string $path Path relative to root
     */
    public static function getRoot($path = '')
    {
        return trailingslashit(static::getInfo('root')) . static::decodeFolderStructure($path);
    }

    public static function getVersion()
    {
        return static::getData('Version');
    }

    protected function register_classes(): void
    {
    }
}

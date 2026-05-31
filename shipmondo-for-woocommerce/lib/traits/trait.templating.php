<?php

namespace ShipmondoShipping\Lib\Traits;

trait Templating
{
    /**
     * @var string
     */
    protected static $filter_name_start = '';

    /**
     * @var string
     */
    protected static $slug = '';

    public static function getFilterName($filter_name_end = '')
    {
        if (empty(static::$filter_name_start)) {
            static::$filter_name_start =
                'mtt/' . (empty(static::$slug) ? '' : trailingslashit(static::$slug)) . 'templating/';
        }

        return static::$filter_name_start . $filter_name_end;
    }

    public static function getTemplate(
        string $template_names,
        ?array $args = [],
        ?bool $echo = true,
        ?array $folders = ['templates', 'lib.templates']
    ) {
        $template_names = static::singleEnding($template_names, '.php');

        if ($file = static::locateFile($template_names, $folders)) {
            $args = apply_filters(static::getFilterName('args/'), $args, $template_names, $file);

            extract($args);

            ob_start();
            do_action(static::getFilterName('html/before/'), $template_names, $args, $file);
            include $file;
            do_action(static::getFilterName('html/after/'), $template_names, $args, $file);
            $html = ob_get_clean();

            if ($echo) {
                // NOTE: we ignored the error since the data is already escaped by the caller
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo $html;
            }

            return $html;
        }

        return false;
    }
}

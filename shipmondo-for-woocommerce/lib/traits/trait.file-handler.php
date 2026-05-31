<?php

namespace ShipmondoShipping\Lib\Traits;

trait FileHandler
{
    protected static function decodeFolderStructure(
        $path,
        ?array $type = ['php', 'css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'json', 'htm', 'html', 'asset.php']
    ) {
        $type = implode('$|', (array) $type);

        $path = preg_replace('/\.(?!' . $type . '$)/', '/', $path);

        return $path;
    }

    protected static function singleEnding($subjects, $ending)
    {
        if (is_array($subjects)) {
            $subjects = (array) $subjects;

            foreach ($subjects as &$subject) {
                $subject = static::strRightTrim($subject, $ending) . $ending;
            }
        } else {
            $subjects = static::strRightTrim($subjects, $ending) . $ending;
        }

        return $subjects;
    }

    protected static function strRightTrim($subject, $ending)
    {
        $length = strlen($ending);

        if (substr($subject, -$length) === $ending) {
            return substr($subject, 0, -$length);
        }

        return $subject;
    }

    protected static function getRootLocations()
    {
        $root_locations = [
            'child_theme' => get_stylesheet_directory()
        ];

        $theme = get_template_directory();

        if ($root_locations['child_theme'] != $theme) {
            $root_locations['theme'] = $theme;
        }

        if (!in_array(static::getRoot(), $root_locations)) {
            $root_locations['root'] = static::getRoot();
        }

        foreach ($root_locations as $key => $location) {
            $root_locations[$key] = trailingslashit($location);
        }

        return (array) apply_filters(static::getFilterName('root_locations'), $root_locations);
    }

    public static function locateFile($files, ?array $folders = [''])
    {
        $root_locations = static::getRootLocations();

        $folders = (array) apply_filters(static::getFilterName('folders'), $folders, $files, $root_locations);

        foreach ($folders as $key => $folder) {
            $folders[$key] = trailingslashit(static::decodeFolderStructure($folder, null));
        }

        $files = (array) apply_filters(static::getFilterName('files'), $files, $folders, $root_locations);

        $located_file = null;
        foreach ($files as $file) {
            $file_decoded = static::decodeFolderStructure($file);
            foreach ($folders as $folder) {
                foreach ($root_locations as $location) {
                    $abs_path = wp_normalize_path($location . $folder . $file);
                    if (is_file($abs_path)) {
                        $located_file = $abs_path;
                        break 3;
                    }

                    $abs_path = wp_normalize_path($location . $folder . $file_decoded);
                    if (is_file($abs_path)) {
                        $located_file = $abs_path;
                        break 3;
                    }
                }
            }
        }

        return $located_file;
    }
}

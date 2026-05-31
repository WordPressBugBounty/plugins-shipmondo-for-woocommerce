<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * @var string $name
 * @var string $value
 * @var array $options
 */

?>

<select name="<?php echo esc_attr($name); ?>">
    <?php foreach ($options as $shipmondo_option) { ?>
        <option
            value="<?php echo esc_attr($shipmondo_option['value']); ?>"
            <?php selected($value, $shipmondo_option['value']); ?>
        >
            <?php echo esc_html($shipmondo_option['title']); ?>
        </option>
    <?php } ?>
</select>

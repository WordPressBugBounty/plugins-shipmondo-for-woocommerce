<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * @var string $name
 * @var string $value
 * @var string|null $error_message
 */

?>

<input
    type='text'
    name='<?php echo esc_attr($name); ?>>'
    value='<?php echo esc_attr($value); ?>'
    style="width: 400px; max-width: 100%;<?php echo
        isset($error_message) && is_string($error_message) && strlen($error_message) !== 0 ? ' border-color: red;' : ''
    ; ?>"
>

<?php if (isset($error_message) && is_string($error_message) && strlen($error_message) !== 0) { ?>
    <div style="color: red; margin-top: 3px;">
        <?php echo esc_html($error_message); ?>
    </div>
<?php }

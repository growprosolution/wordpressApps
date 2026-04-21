<?php
/*
Plugin Name: User Create Date and Pagination
Description: Adds a 'Create Date' column to the WordPress users table for sorting, and provides an option to select the number of users per page (25, 50, 100, 200) on the users page.
Version: 1.2
Author: PeterGPT
Author URI: https://www.menslaveai.com/
*/

// Add 'Create Date' column to users table
add_filter('manage_users_columns', 'add_create_date_column');
function add_create_date_column($columns) {
    $columns['create_date'] = __('Create Date');
    return $columns;
}

// Populate the 'Create Date' column
add_filter('manage_users_custom_column', 'populate_create_date_column', 10, 3);
function populate_create_date_column($value, $column_name, $user_id) {
    if ($column_name === 'create_date') {
        $user = get_userdata($user_id);
        return $user->user_registered;
    }
    return $value;
}

// Make 'Create Date' column sortable (by user_registered)
add_filter('manage_users_sortable_columns', 'make_create_date_sortable');
function make_create_date_sortable($columns) {
    $columns['create_date'] = 'registered';
    return $columns;
}

// Handle sorting by 'registered' date
add_action('pre_get_users', 'sort_users_by_create_date');
function sort_users_by_create_date($query) {
    if (isset($_GET['orderby']) && $_GET['orderby'] === 'registered') {
        $query->set('orderby', 'registered');
        $query->set('order', isset($_GET['order']) ? $_GET['order'] : 'DESC');
    }
}

// Update user option for users per page if custom param is set
add_action('load-users.php', 'update_users_per_page_option');
function update_users_per_page_option() {
    if (isset($_GET['custom_users_per_page']) && in_array((int) $_GET['custom_users_per_page'], array(25, 50, 100, 200))) {
        update_user_option(get_current_user_id(), 'users_per_page', (int) $_GET['custom_users_per_page']);
        // Redirect to remove the custom query arg for clean URL
        $redirect = remove_query_arg('custom_users_per_page');
        wp_safe_redirect($redirect);
        exit;
    }
}

// Add dropdown for users per page on the users admin page
add_action('restrict_manage_users', 'add_users_per_page_dropdown');
function add_users_per_page_dropdown($which) {
    if ($which !== 'top') {
        return;
    }

    $options = array(25, 50, 100, 200);
    $current = (int) get_user_option('users_per_page', get_current_user_id());

    if (!in_array($current, $options)) {
        $current = 25;
    }

    ?>
    <label for="custom_users_per_page" class="screen-reader-text"><?php _e('Users per page'); ?></label>
    <select name="custom_users_per_page" id="custom_users_per_page" style="margin-left: 10px;">
        <?php foreach ($options as $option) : ?>
            <option value="<?php echo esc_attr($option); ?>" <?php selected($current, $option); ?>><?php echo esc_html($option); ?></option>
        <?php endforeach; ?>
    </select>
    <script type="text/javascript">
        jQuery(document).ready(function($) {
            $('#custom_users_per_page').on('change', function() {
                // Preserve current page and other query params, but reset paged to 1
                var form = $(this).closest('form');
                form.find('input[name="paged"]').val('1');
                form.submit();
            });
        });
    </script>
    <?php
}
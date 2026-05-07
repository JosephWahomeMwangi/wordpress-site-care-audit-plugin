<?php
/**
 * Plugin Name: Site Care Audit
 * Description: A practical WordPress site care checklist for backups, updates, security, SEO, and performance.
 * Version: 1.0.0
 * Author: Joseph Wahome Mwangi
 * License: GPL-2.0-or-later
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Joseph_Site_Care_Audit
{
    private const OPTION_KEY = 'jwm_site_care_audit';

    public function boot(): void
    {
        add_action('admin_menu', [$this, 'register_menu']);
        add_action('admin_post_jwm_save_site_care_audit', [$this, 'save']);
        add_shortcode('site_care_audit_summary', [$this, 'shortcode']);
    }

    public function register_menu(): void
    {
        add_menu_page(
            'Site Care Audit',
            'Site Care Audit',
            'manage_options',
            'site-care-audit',
            [$this, 'render_page'],
            'dashicons-clipboard',
            58
        );
    }

    public function render_page(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $saved = $this->get_saved_items();
        $items = $this->items();
        ?>
        <div class="wrap">
            <h1>Site Care Audit</h1>
            <p>Use this checklist to review the health of a WordPress website before maintenance, redesign, or handover.</p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('jwm_save_site_care_audit'); ?>
                <input type="hidden" name="action" value="jwm_save_site_care_audit" />
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th>Done</th>
                            <th>Area</th>
                            <th>Checklist Item</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $key => $item) : ?>
                            <tr>
                                <td>
                                    <input type="checkbox" name="items[]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key, $saved, true)); ?> />
                                </td>
                                <td><strong><?php echo esc_html($item['area']); ?></strong></td>
                                <td><?php echo esc_html($item['label']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php submit_button('Save Audit'); ?>
            </form>
        </div>
        <?php
    }

    public function save(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to update this audit.');
        }

        check_admin_referer('jwm_save_site_care_audit');

        $allowed = array_keys($this->items());
        $submitted = isset($_POST['items']) ? (array) $_POST['items'] : [];
        $clean = array_values(array_intersect($allowed, array_map('sanitize_key', $submitted)));

        update_option(self::OPTION_KEY, $clean);
        wp_safe_redirect(admin_url('admin.php?page=site-care-audit&updated=true'));
        exit;
    }

    public function shortcode(): string
    {
        $saved = $this->get_saved_items();
        $total = count($this->items());
        $complete = count($saved);
        $percent = $total > 0 ? round(($complete / $total) * 100) : 0;

        return sprintf(
            '<div class="site-care-audit-summary"><strong>Site care score:</strong> %d%% complete (%d of %d checks).</div>',
            esc_html($percent),
            esc_html($complete),
            esc_html($total)
        );
    }

    private function get_saved_items(): array
    {
        $saved = get_option(self::OPTION_KEY, []);
        return is_array($saved) ? array_map('sanitize_key', $saved) : [];
    }

    private function items(): array
    {
        return [
            'backup_enabled' => ['area' => 'Backups', 'label' => 'Automated backups are configured and tested.'],
            'core_updated' => ['area' => 'Updates', 'label' => 'WordPress core, themes, and plugins are updated.'],
            'unused_plugins' => ['area' => 'Security', 'label' => 'Unused plugins and themes are removed.'],
            'ssl_active' => ['area' => 'Security', 'label' => 'SSL is active and mixed content issues are fixed.'],
            'seo_titles' => ['area' => 'SEO', 'label' => 'Important pages have clear titles and meta descriptions.'],
            'speed_review' => ['area' => 'Performance', 'label' => 'Images, caching, and page weight have been reviewed.'],
            'forms_tested' => ['area' => 'Leads', 'label' => 'Forms and email notifications have been tested.'],
            'content_reviewed' => ['area' => 'Content', 'label' => 'Outdated content and broken links have been reviewed.'],
        ];
    }
}

(new Joseph_Site_Care_Audit())->boot();

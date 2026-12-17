<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_bibliotech;

defined('MOODLE_INTERNAL') || die();

/**
 * Read-only admin setting rendering copyable Moodle LTI 1.3 Platform details for Bibliotech Hub.
 *
 * @package    local_bibliotech
 * @copyright  2026 Trevor McCready, Horizon Education Network <https://www.horizonednet.org>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_setting_platform_details extends \admin_setting {

    /**
     * Constructor.
     *
     * @param string $name Setting name.
     * @param string $visiblename Setting heading/label.
     * @param string $description Help text shown below the panel.
     */
    public function __construct(string $name, string $visiblename, string $description = '') {
        $this->nosave = true;
        parent::__construct($name, $visiblename, $description, '');
    }

    /**
     * Always returns true (read-only display setting).
     *
     * @return bool
     */
    public function get_setting() {
        return true;
    }

    /**
     * Always returns true (read-only display setting).
     *
     * @return bool
     */
    public function get_defaultsetting() {
        return true;
    }

    /**
     * Never writes a setting value.
     *
     * @param mixed $data Ignored.
     * @return string Empty string.
     */
    public function write_setting($data) {
        return '';
    }

    /**
     * Renders the copy-to-clipboard Platform registration details panel.
     *
     * @param mixed $data Ignored.
     * @param string $query Admin search query.
     * @return string Rendered HTML.
     */
    public function output_html($data, $query = '') {
        global $OUTPUT;

        $details = lti_manager::get_platform_registration_details();

        $fields = [
            [
                'key' => 'platform_name',
                'label' => get_string('hub_field_platform_name', 'local_bibliotech'),
                'value' => $details['platform_name'],
                'required' => true,
            ],
            [
                'key' => 'platform_url',
                'label' => get_string('hub_field_platform_url', 'local_bibliotech'),
                'value' => $details['platform_url'],
                'required' => true,
            ],
            [
                'key' => 'client_id',
                'label' => get_string('hub_field_client_id', 'local_bibliotech'),
                'value' => $details['client_id'],
                'required' => true,
            ],
            [
                'key' => 'deployment_id',
                'label' => get_string('hub_field_deployment_id', 'local_bibliotech'),
                'value' => $details['deployment_id'],
                'required' => false,
            ],
            [
                'key' => 'auth_endpoint',
                'label' => get_string('hub_field_auth_endpoint', 'local_bibliotech'),
                'value' => $details['auth_endpoint'],
                'required' => false,
            ],
            [
                'key' => 'token_endpoint',
                'label' => get_string('hub_field_token_endpoint', 'local_bibliotech'),
                'value' => $details['token_endpoint'],
                'required' => false,
            ],
            [
                'key' => 'jwks_url',
                'label' => get_string('hub_field_jwks_url', 'local_bibliotech'),
                'value' => $details['jwks_url'],
                'required' => false,
            ],
            [
                'key' => 'deeplink_return_url',
                'label' => get_string('hub_field_deeplink_return_url', 'local_bibliotech'),
                'value' => $details['deeplink_return_url'],
                'required' => false,
            ],
            [
                'key' => 'tool_redirect_uri',
                'label' => get_string('hub_field_tool_redirect_uri', 'local_bibliotech'),
                'value' => $details['tool_redirect_uri'],
                'required' => false,
            ],
        ];

        $context = (object) [
            'configured' => $details['configured'],
            'deployment_id' => $details['deployment_id'],
            'fields' => $fields,
            'hub_lti_url' => $details['hub_lti_url'],
            'manage_tools_url' => $details['manage_tools_url'],
            'copiedmessage' => get_string('textcopiedtoclipboard', 'core'),
        ];

        $html = $OUTPUT->render_from_template('local_bibliotech/lti_platform_details', $context);

        return format_admin_setting($this, $this->visiblename, $html, $this->description, false, '', '', $query);
    }
}

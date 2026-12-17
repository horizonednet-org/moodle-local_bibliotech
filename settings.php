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

/**
 * Administration settings for local_bibliotech.
 *
 * @package    local_bibliotech
 * @copyright  2026 Trevor McCready, Horizon Education Network <https://www.horizonednet.org>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    global $CFG;
    require_once($CFG->dirroot . '/mod/lti/locallib.php');

    $settings = new admin_settingpage('local_bibliotech', get_string('pluginname', 'local_bibliotech'));

    $synccallback = ['\local_bibliotech\lti_manager', 'sync_lti_tool'];

    // Copyable Moodle Platform details for Bibliotech Hub registration.
    $settings->add(new \local_bibliotech\admin_setting_platform_details(
        'local_bibliotech/platform_details',
        get_string('setting_platform_details', 'local_bibliotech'),
        get_string('setting_platform_details_desc', 'local_bibliotech')
    ));

    // LTI 1.3 Tool Configuration section.
    $settings->add(new admin_setting_heading(
        'local_bibliotech/lti_heading',
        get_string('setting_lti_heading', 'local_bibliotech'),
        get_string('setting_lti_heading_desc', 'local_bibliotech')
    ));

    // Base API URL.
    $baseurlsetting = new admin_setting_configtext(
        'local_bibliotech/base_url',
        get_string('setting_base_url', 'local_bibliotech'),
        get_string('setting_base_url_desc', 'local_bibliotech'),
        \local_bibliotech\lti_manager::DEFAULT_BASE_URL,
        PARAM_URL
    );
    $baseurlsetting->set_updatedcallback($synccallback);
    $settings->add($baseurlsetting);

    // Client ID.
    $clientidsetting = new admin_setting_configtext(
        'local_bibliotech/client_id',
        get_string('setting_client_id', 'local_bibliotech'),
        get_string('setting_client_id_desc', 'local_bibliotech'),
        '',
        PARAM_RAW_TRIMMED
    );
    $clientidsetting->set_updatedcallback($synccallback);
    $settings->add($clientidsetting);

    // Public Keyset Path.
    $publickeysetsetting = new admin_setting_configtext(
        'local_bibliotech/public_keyset',
        get_string('setting_public_keyset', 'local_bibliotech'),
        get_string('setting_public_keyset_desc', 'local_bibliotech'),
        '/.well-known/jwks.json',
        PARAM_RAW
    );
    $publickeysetsetting->set_updatedcallback($synccallback);
    $settings->add($publickeysetsetting);

    // Initiate Login Path.
    $initiateloginsetting = new admin_setting_configtext(
        'local_bibliotech/initiate_login',
        get_string('setting_initiate_login', 'local_bibliotech'),
        get_string('setting_initiate_login_desc', 'local_bibliotech'),
        '/api/v1/lti/login',
        PARAM_RAW
    );
    $initiateloginsetting->set_updatedcallback($synccallback);
    $settings->add($initiateloginsetting);

    // Redirection URIs Path.
    $redirectionurissetting = new admin_setting_configtext(
        'local_bibliotech/redirection_uris',
        get_string('setting_redirection_uris', 'local_bibliotech'),
        get_string('setting_redirection_uris_desc', 'local_bibliotech'),
        '/api/v1/lti/launch',
        PARAM_RAW
    );
    $redirectionurissetting->set_updatedcallback($synccallback);
    $settings->add($redirectionurissetting);

    // Content Selection Path.
    $contentselectionsetting = new admin_setting_configtext(
        'local_bibliotech/content_selection',
        get_string('setting_content_selection', 'local_bibliotech'),
        get_string('setting_content_selection_desc', 'local_bibliotech'),
        '/api/v1/lti/deep-link',
        PARAM_RAW
    );
    $contentselectionsetting->set_updatedcallback($synccallback);
    $settings->add($contentselectionsetting);

    // Custom Parameters.
    $customparamssetting = new admin_setting_configtextarea(
        'local_bibliotech/custom_parameters',
        get_string('setting_custom_parameters', 'local_bibliotech'),
        get_string('setting_custom_parameters_desc', 'local_bibliotech'),
        'moodle_user_id={$User.id}',
        PARAM_RAW
    );
    $customparamssetting->set_updatedcallback($synccallback);
    $settings->add($customparamssetting);

    // LTI Privacy Settings section.
    $settings->add(new admin_setting_heading(
        'local_bibliotech/privacy_heading',
        get_string('setting_privacy_heading', 'local_bibliotech'),
        get_string('setting_privacy_heading_desc', 'local_bibliotech')
    ));

    $privacyoptions = [
        LTI_SETTING_NEVER => get_string('privacy_never', 'local_bibliotech'),
        LTI_SETTING_ALWAYS => get_string('privacy_always', 'local_bibliotech'),
        LTI_SETTING_DELEGATE => get_string('privacy_delegate', 'local_bibliotech'),
    ];

    // Share launcher's name.
    $sendnamesetting = new admin_setting_configselect(
        'local_bibliotech/send_name',
        get_string('setting_send_name', 'local_bibliotech'),
        get_string('setting_send_name_desc', 'local_bibliotech'),
        LTI_SETTING_ALWAYS,
        $privacyoptions
    );
    $sendnamesetting->set_updatedcallback($synccallback);
    $settings->add($sendnamesetting);

    // Share launcher's email.
    $sendemailsetting = new admin_setting_configselect(
        'local_bibliotech/send_email',
        get_string('setting_send_email', 'local_bibliotech'),
        get_string('setting_send_email_desc', 'local_bibliotech'),
        LTI_SETTING_ALWAYS,
        $privacyoptions
    );
    $sendemailsetting->set_updatedcallback($synccallback);
    $settings->add($sendemailsetting);

    // Accept grades from tool.
    $acceptgradessetting = new admin_setting_configselect(
        'local_bibliotech/accept_grades',
        get_string('setting_accept_grades', 'local_bibliotech'),
        get_string('setting_accept_grades_desc', 'local_bibliotech'),
        LTI_SETTING_NEVER,
        $privacyoptions
    );
    $acceptgradessetting->set_updatedcallback($synccallback);
    $settings->add($acceptgradessetting);

    // Access & Display Settings section.
    $settings->add(new admin_setting_heading(
        'local_bibliotech/access_heading',
        get_string('setting_access_heading', 'local_bibliotech'),
        ''
    ));

    // Profile Field Shortname.
    $settings->add(new admin_setting_configtext(
        'local_bibliotech/profile_field',
        get_string('setting_profile_field', 'local_bibliotech'),
        get_string('setting_profile_field_desc', 'local_bibliotech'),
        'bibliotech_subscriber',
        PARAM_ALPHANUMEXT
    ));

    // Subscribe CTA URL.
    $settings->add(new admin_setting_configtext(
        'local_bibliotech/subscribe_url',
        get_string('setting_subscribe_url', 'local_bibliotech'),
        get_string('setting_subscribe_url_desc', 'local_bibliotech'),
        'https://bibliotechsl.com/subscribe/',
        PARAM_URL
    ));

    // Unsubscribed Course Resource Display.
    $settings->add(new admin_setting_configselect(
        'local_bibliotech/unsubscribed_cm_display',
        get_string('setting_unsubscribed_cm_display', 'local_bibliotech'),
        get_string('setting_unsubscribed_cm_display_desc', 'local_bibliotech'),
        'grayout',
        [
            'grayout' => get_string('unsubscribed_cm_display_grayout', 'local_bibliotech'),
            'hide' => get_string('unsubscribed_cm_display_hide', 'local_bibliotech'),
        ]
    ));

    $ADMIN->add('localplugins', $settings);
}

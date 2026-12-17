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

global $CFG;
require_once($CFG->dirroot . '/mod/lti/locallib.php');

/**
 * LTI manager for programmatically managing Bibliotech's mod_lti external tool registration.
 *
 * @package    local_bibliotech
 * @copyright  2026 Trevor McCready, Horizon Education Network <https://www.horizonednet.org>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class lti_manager {

    /**
     * Tool name constant.
     */
    const TOOL_NAME = 'Bibliotech';

    /**
     * Default Bibliotech API base URL.
     */
    const DEFAULT_BASE_URL = 'https://api.uat.bibliotech.global';

    /**
     * Generates a Moodle-compatible LTI 1.3 Client ID.
     *
     * @return string Generated Client ID.
     */
    public static function generate_client_id(): string {
        if (class_exists('\mod_lti\local\ltiopenid\registration_helper')) {
            return \mod_lti\local\ltiopenid\registration_helper::get()->new_clientid();
        }
        return random_string(15);
    }

    /**
     * Looks up the existing Bibliotech LTI tool type record if one exists.
     *
     * @return \stdClass|false Tool type record or false if not found.
     */
    public static function get_existing_type() {
        global $DB;

        $storedid = get_config('local_bibliotech', 'lti_type_id');
        if (!empty($storedid)) {
            $record = $DB->get_record('lti_types', ['id' => (int)$storedid]);
            if ($record) {
                return $record;
            }
        }

        return $DB->get_record('lti_types', ['name' => self::TOOL_NAME]);
    }

    /**
     * Synchronizes or creates the pre-configured LTI tool type in Moodle.
     *
     * @return int|bool Type ID on success or false on failure.
     */
    public static function sync_lti_tool() {
        $baseurl = get_config('local_bibliotech', 'base_url');
        if ($baseurl === false) {
            $baseurl = self::DEFAULT_BASE_URL;
            set_config('base_url', $baseurl, 'local_bibliotech');
        }
        $baseurl = trim((string)$baseurl);

        if (empty($baseurl)) {
            return false;
        }

        // Look up existing tool record by stored type ID first, then by name 'Bibliotech'.
        $existing = self::get_existing_type();

        $clientid = trim((string)get_config('local_bibliotech', 'client_id'));
        if (empty($clientid)) {
            if ($existing && !empty($existing->clientid)) {
                $clientid = $existing->clientid;
            } else {
                $clientid = self::generate_client_id();
            }
            set_config('client_id', $clientid, 'local_bibliotech');
        }

        $publickeyset = get_config('local_bibliotech', 'public_keyset') ?: '/.well-known/jwks.json';
        $initiatelogin = get_config('local_bibliotech', 'initiate_login') ?: '/api/v1/lti/login';
        $redirectionuris = get_config('local_bibliotech', 'redirection_uris') ?: '/api/v1/lti/launch';
        $contentselection = get_config('local_bibliotech', 'content_selection') ?: '/api/v1/lti/deep-link';
        $customparams = get_config('local_bibliotech', 'custom_parameters');
        if ($customparams === false || $customparams === '') {
            $customparams = 'moodle_user_id={$User.id}';
        }

        $sendname = get_config('local_bibliotech', 'send_name');
        $sendname = ($sendname === false || $sendname === '') ? LTI_SETTING_ALWAYS : (int)$sendname;

        $sendemail = get_config('local_bibliotech', 'send_email');
        $sendemail = ($sendemail === false || $sendemail === '') ? LTI_SETTING_ALWAYS : (int)$sendemail;

        $acceptgrades = get_config('local_bibliotech', 'accept_grades');
        $acceptgrades = ($acceptgrades === false || $acceptgrades === '') ? LTI_SETTING_NEVER : (int)$acceptgrades;

        $fullpublickeyset = (strpos($publickeyset, 'http') === 0) ? $publickeyset : rtrim($baseurl, '/') . '/' . ltrim($publickeyset, '/');
        $fullinitiatelogin = (strpos($initiatelogin, 'http') === 0) ? $initiatelogin : rtrim($baseurl, '/') . '/' . ltrim($initiatelogin, '/');
        $fullredirectionuris = (strpos($redirectionuris, 'http') === 0) ? $redirectionuris : rtrim($baseurl, '/') . '/' . ltrim($redirectionuris, '/');
        $fullcontentselection = (strpos($contentselection, 'http') === 0) ? $contentselection : rtrim($baseurl, '/') . '/' . ltrim($contentselection, '/');

        $type = new \stdClass();
        $type->name = self::TOOL_NAME;
        $type->baseurl = $baseurl;
        $type->description = get_string('tool_description', 'local_bibliotech');
        $type->state = LTI_TOOL_STATE_CONFIGURED;
        $type->ltiversion = '1.3.0';
        $type->clientid = $clientid;
        $type->coursevisible = LTI_COURSEVISIBLE_ACTIVITYCHOOSER;

        $config = new \stdClass();
        $config->lti_toolurl = $baseurl;
        $config->lti_description = get_string('tool_description', 'local_bibliotech');
        $config->lti_ltiversion = '1.3.0';
        $config->lti_clientid = $clientid;
        $config->lti_keytype = LTI_JWK_KEYSET;
        $config->lti_publickeyset = $fullpublickeyset;
        $config->lti_initiatelogin = $fullinitiatelogin;
        $config->lti_redirectionuris = $fullredirectionuris;
        $config->lti_customparameters = $customparams;
        $config->lti_coursevisible = LTI_COURSEVISIBLE_ACTIVITYCHOOSER;
        $config->lti_launchcontainer = LTI_LAUNCH_CONTAINER_EMBED_NO_BLOCKS;
        $config->lti_contentitem = 1;
        $config->lti_toolurl_ContentItemSelectionRequest = $fullcontentselection;
        $config->lti_sendname = $sendname;
        $config->lti_sendemailaddr = $sendemail;
        $config->lti_acceptgrades = $acceptgrades;
        $config->lti_allowroster = LTI_SETTING_NEVER;
        $config->lti_organizationid_default = LTI_DEFAULT_ORGID_SITEHOST;
        $config->lti_forcessl = (stripos($baseurl, 'https://') === 0) ? 1 : 0;
        $config->lti_icon = 'https://storage.googleapis.com/bibliotech-thumbnail/BiblioTech.png';
        $config->lti_secureicon = 'https://storage.googleapis.com/bibliotech-thumbnail/BiblioTech.png';

        if ($existing) {
            $type->id = $existing->id;
            lti_update_type($type, $config);
            $typeid = (int)$existing->id;
        } else {
            $typeid = (int)lti_add_type($type, $config);
        }

        if ($typeid) {
            set_config('lti_type_id', $typeid, 'local_bibliotech');
            return $typeid;
        }

        return false;
    }

    /**
     * Gets the Bibliotech LTI tool type ID from the database.
     *
     * @return int Tool type ID.
     */
    public static function get_type_id(): int {
        $type = self::get_existing_type();
        if ($type) {
            set_config('lti_type_id', (int)$type->id, 'local_bibliotech');
            return (int)$type->id;
        }
        $id = self::sync_lti_tool();
        return $id ? (int)$id : 0;
    }

    /**
     * Returns Moodle's LTI 1.3 Platform registration details for pasting into Bibliotech Hub.
     *
     * @return array Platform details and endpoint URLs.
     */
    public static function get_platform_registration_details(): array {
        global $CFG, $SITE;

        $typeid = self::get_type_id();
        $type = $typeid ? lti_get_type($typeid) : null;

        $baseurl = trim((string)get_config('local_bibliotech', 'base_url'));
        if ($baseurl === '') {
            $baseurl = self::DEFAULT_BASE_URL;
        }
        $redirectionuris = get_config('local_bibliotech', 'redirection_uris') ?: '/api/v1/lti/launch';
        $fullredirecturi = (strpos($redirectionuris, 'http') === 0)
            ? trim(explode("\n", $redirectionuris)[0])
            : rtrim($baseurl, '/') . '/' . ltrim(trim(explode("\n", $redirectionuris)[0]), '/');

        // Derive the Bibliotech Hub LTI Platform URL from the API URL (e.g. api.uat.bibliotech.global -> uat.bibliotech.global/ltiplatform).
        $hubbaseurl = preg_replace('#^(https?://)api\.#i', '$1', rtrim($baseurl, '/'));
        $hubltiurl = $hubbaseurl . '/ltiplatform';

        return [
            'configured' => !empty($type),
            'platform_name' => !empty($SITE->fullname) ? format_string($SITE->fullname, true) : '',
            'platform_url' => $CFG->wwwroot,
            'client_id' => $type ? (string)$type->clientid : (string)(get_config('local_bibliotech', 'client_id') ?: ''),
            'deployment_id' => $type ? (string)$type->id : '',
            'auth_endpoint' => (new \moodle_url('/mod/lti/auth.php'))->out(false),
            'token_endpoint' => (new \moodle_url('/mod/lti/token.php'))->out(false),
            'jwks_url' => (new \moodle_url('/mod/lti/certs.php'))->out(false),
            'tool_redirect_uri' => $fullredirecturi,
            'frontend_url' => rtrim($baseurl, '/'),
            'deeplink_return_url' => (new \moodle_url('/mod/lti/contentitem_return.php'))->out(false),
            'hub_lti_url' => $hubltiurl,
            'manage_tools_url' => (new \moodle_url('/mod/lti/toolconfigure.php'))->out(false),
        ];
    }

    /**
     * Constructs the Moodle LTI content item selection URL for Bibliotech.
     *
     * @param int|null $courseid Course ID (defaults to global $COURSE->id or SITEID).
     * @return string Deep link URL.
     */
    public static function get_deeplink_url(?int $courseid = null): string {
        global $COURSE;
        $typeid = self::get_type_id();
        if (empty($courseid)) {
            $courseid = !empty($COURSE->id) ? $COURSE->id : SITEID;
        }
        $url = new \moodle_url('/local/bibliotech/select_content.php', [
            'id' => $typeid,
            'course' => $courseid,
        ]);
        return $url->out(false);
    }
}

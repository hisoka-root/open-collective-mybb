<?php

if (!defined("IN_MYBB")) {
    die("Direct initialization of this file is not allowed.");
}

require_once MYBB_ROOT . "inc/adminfunctions_templates.php";

$page->add_breadcrumb_item($lang->opencollective_settings, "index.php?module=config-opencollective");

$plugins->run_hooks("admin_config_opencollective_start");

if ($mybb->request_method == "post") {
    if (!verify_post_check($mybb->get_input("my_post_key"))) {
        flash_message($lang->invalid_post_verify_code2, "error");
        admin_redirect("index.php?module=config-opencollective");
    }

    if (isset($mybb->input["save"])) {
        opencollective_admin_save();
    }

    if (isset($mybb->input["oc_sync_now"])) {
        require_once MYBB_ROOT . "inc/plugins/opencollective/api.php";
        opencollective_sync_groups();
        flash_message($lang->opencollective_sync_success, "success");
        admin_redirect("index.php?module=config-opencollective");
    }

    if (isset($mybb->input["oc_clear_cache"])) {
        $cache->delete("opencollective_stats");
        $cache->delete("opencollective_stats_admin");
        $cache->delete("opencollective_backers");
        flash_message($lang->opencollective_cache_cleared, "success");
        admin_redirect("index.php?module=config-opencollective");
    }
}

$sub_tabs = array(
    "opencollective_general" => array(
        "title"       => $lang->opencollective_general,
        "link"        => "index.php?module=config-opencollective",
        "description" => $lang->opencollective_general_desc,
    ),
);

$page->output_header($lang->opencollective_settings);
$page->output_nav_tabs($sub_tabs, "opencollective_general");

$status = opencollective_admin_status();

$slug = $mybb->settings["oc_collective_slug"] ?? "";
$cache_stats = $cache->read("opencollective_stats");
$cache_backers = $cache->read("opencollective_backers");

$stats_age = $lang->opencollective_never;
if ($cache_stats && isset($cache_stats["timestamp"])) {
    $stats_age = my_date("relative", $cache_stats["timestamp"]);
}

$backers_age = $lang->opencollective_never;
if ($cache_backers && isset($cache_backers["timestamp"])) {
    $backers_age = my_date("relative", $cache_backers["timestamp"]);
}

$sync_log = $cache->read("opencollective_sync_log");
$last_sync = $lang->opencollective_never;
$matched_count = 0;
if ($sync_log && isset($sync_log["timestamp"])) {
    $last_sync = my_date("relative", $sync_log["timestamp"]);
    $matched_count = (int)($sync_log["matched"] ?? 0);
}

echo '
<div class="float_right" style="margin-left: 10px;">
    <table class="general_settings_box" style="width: 300px;">
        <tr>
            <td class="settings_title" colspan="2"><strong>' . $lang->opencollective_status . '</strong></td>
        </tr>
        <tr>
            <td class="settings_title">' . $lang->opencollective_api_status . '</td>
            <td class="settings_value">' . $status . '</td>
        </tr>
        <tr>
            <td class="settings_title">' . $lang->opencollective_collective . '</td>
            <td class="settings_value">' . htmlspecialchars_uni($slug ?: "-") . '</td>
        </tr>
        <tr>
            <td class="settings_title">' . $lang->opencollective_cache_stats . '</td>
            <td class="settings_value">' . $stats_age . '</td>
        </tr>
        <tr>
            <td class="settings_title">' . $lang->opencollective_cache_backers . '</td>
            <td class="settings_value">' . $backers_age . '</td>
        </tr>
        <tr>
            <td class="settings_title">' . $lang->opencollective_last_sync . '</td>
            <td class="settings_value">' . $last_sync . ' (' . $matched_count . ' ' . $lang->opencollective_matched . ')</td>
        </tr>
    </table>
</div>';

echo '<form method="post" action="index.php?module=config-opencollective">
<input type="hidden" name="my_post_key" value="' . $mybb->post_code . '" />';

$form_container = new FormContainer($lang->opencollective_api_settings);
$form_container->output_row(
    $lang->opencollective_collective_slug,
    $lang->opencollective_collective_slug_desc,
    "<input type=\"text\" name=\"upsetting[oc_collective_slug]\" value=\"" . htmlspecialchars_uni($mybb->settings["oc_collective_slug"] ?? "") . "\" class=\"input_text\" style=\"width: 300px;\" />"
);
$form_container->output_row(
    $lang->opencollective_personal_token,
    $lang->opencollective_personal_token_desc,
    "<input type=\"text\" name=\"upsetting[oc_personal_token]\" value=\"" . htmlspecialchars_uni($mybb->settings["oc_personal_token"] ?? "") . "\" class=\"input_text\" style=\"width: 300px;\" />"
);
$form_container->output_row(
    $lang->opencollective_cache_ttl_stats,
    $lang->opencollective_cache_ttl_stats_desc,
    "<input type=\"number\" name=\"upsetting[oc_cache_ttl_stats]\" value=\"" . (int)($mybb->settings["oc_cache_ttl_stats"] ?? 3600) . "\" class=\"input_text\" style=\"width: 100px;\" /> " . $lang->opencollective_seconds
);
$form_container->output_row(
    $lang->opencollective_cache_ttl_backers,
    $lang->opencollective_cache_ttl_backers_desc,
    "<input type=\"number\" name=\"upsetting[oc_cache_ttl_backers]\" value=\"" . (int)($mybb->settings["oc_cache_ttl_backers"] ?? 21600) . "\" class=\"input_text\" style=\"width: 100px;\" /> " . $lang->opencollective_seconds
);
$form_container->end();

echo "<br />";

$form_container = new FormContainer($lang->opencollective_display_settings);
$form_container->output_row(
    $lang->opencollective_display_index,
    $lang->opencollective_display_index_desc,
    opencollective_admin_yesno("upsetting[oc_display_index]", $mybb->settings["oc_display_index"] ?? 1)
);
$form_container->output_row(
    $lang->opencollective_display_forumdisplay,
    $lang->opencollective_display_forumdisplay_desc,
    opencollective_admin_yesno("upsetting[oc_display_forumdisplay]", $mybb->settings["oc_display_forumdisplay"] ?? 0)
);
$form_container->output_row(
    $lang->opencollective_display_portal,
    $lang->opencollective_display_portal_desc,
    opencollective_admin_yesno("upsetting[oc_display_portal]", $mybb->settings["oc_display_portal"] ?? 1)
);
$form_container->output_row(
    $lang->opencollective_max_backers,
    $lang->opencollective_max_backers_desc,
    "<input type=\"number\" name=\"upsetting[oc_max_backers]\" value=\"" . (int)($mybb->settings["oc_max_backers"] ?? 20) . "\" class=\"input_text\" style=\"width: 80px;\" />"
);
$form_container->output_row(
    $lang->opencollective_goal_amount,
    $lang->opencollective_goal_amount_desc,
    "<input type=\"number\" name=\"upsetting[oc_goal_amount]\" value=\"" . (float)($mybb->settings["oc_goal_amount"] ?? 0) . "\" class=\"input_text\" style=\"width: 150px;\" step=\"0.01\" />"
);
$form_container->output_row(
    $lang->opencollective_goal_currency,
    $lang->opencollective_goal_currency_desc,
    "<input type=\"text\" name=\"upsetting[oc_goal_currency]\" value=\"" . htmlspecialchars_uni($mybb->settings["oc_goal_currency"] ?? "USD") . "\" class=\"input_text\" style=\"width: 80px;\" />"
);
$form_container->output_row(
    $lang->opencollective_show_avatar,
    $lang->opencollective_show_avatar_desc,
    opencollective_admin_yesno("upsetting[oc_show_avatar]", $mybb->settings["oc_show_avatar"] ?? 1)
);
$form_container->output_row(
    $lang->opencollective_show_amount,
    $lang->opencollective_show_amount_desc,
    opencollective_admin_yesno("upsetting[oc_show_amount]", $mybb->settings["oc_show_amount"] ?? 1)
);
$form_container->output_row(
    $lang->opencollective_show_donate_button,
    $lang->opencollective_show_donate_button_desc,
    opencollective_admin_yesno("upsetting[oc_show_donate_button]", $mybb->settings["oc_show_donate_button"] ?? 1)
);
$form_container->end();

echo "<br />";

$form_container = new FormContainer($lang->opencollective_group_settings);
$form_container->output_row(
    $lang->opencollective_supporters_group,
    $lang->opencollective_supporters_group_desc,
    opencollective_admin_group_select("upsetting[oc_supporters_group]", $mybb->settings["oc_supporters_group"] ?? 0)
);
$form_container->output_row(
    $lang->opencollective_sync_on_pageview,
    $lang->opencollective_sync_on_pageview_desc,
    opencollective_admin_yesno("upsetting[oc_sync_on_pageview]", $mybb->settings["oc_sync_on_pageview"] ?? 0)
);
$form_container->output_row(
    $lang->opencollective_sync_remove_lapsed,
    $lang->opencollective_sync_remove_lapsed_desc,
    opencollective_admin_yesno("upsetting[oc_sync_remove_lapsed]", $mybb->settings["oc_sync_remove_lapsed"] ?? 1)
);
$form_container->end();

echo "<br />";

echo '<div class="form_button_wrapper">
    <input type="submit" class="button" name="save" value="' . $lang->opencollective_save_settings . '" />
</div>';

echo '</form>';

echo '<br />
<form method="post" action="index.php?module=config-opencollective" style="display: inline;">
    <input type="hidden" name="my_post_key" value="' . $mybb->post_code . '" />
    <input type="hidden" name="oc_sync_now" value="1" />
    <button type="submit" class="button">' . $lang->opencollective_sync_now . '</button>
</form>
<form method="post" action="index.php?module=config-opencollective" style="display: inline; margin-left: 8px;">
    <input type="hidden" name="my_post_key" value="' . $mybb->post_code . '" />
    <input type="hidden" name="oc_clear_cache" value="1" />
    <button type="submit" class="button">' . $lang->opencollective_clear_cache . '</button>
</form>';

$plugins->run_hooks("admin_config_opencollective_end");

$page->output_footer();

function opencollective_admin_save()
{
    global $mybb, $db, $cache, $lang;

    if (!isset($mybb->input["upsetting"])) {
        return;
    }

    $allowed = array(
        "oc_collective_slug", "oc_personal_token",
        "oc_cache_ttl_stats", "oc_cache_ttl_backers",
        "oc_display_index", "oc_display_forumdisplay", "oc_display_portal",
        "oc_max_backers", "oc_goal_amount", "oc_goal_currency",
        "oc_show_avatar", "oc_show_amount",
        "oc_supporters_group", "oc_sync_on_pageview", "oc_sync_remove_lapsed",
        "oc_show_donate_button",
    );

    foreach ($mybb->input["upsetting"] as $key => $value) {
        if (!in_array($key, $allowed)) {
            continue;
        }
        $db->update_query("settings", array("value" => $db->escape_string($value)), "name = '" . $db->escape_string($key) . "'");
    }

    $cache->delete("opencollective_stats");
    $cache->delete("opencollective_stats_admin");
    $cache->delete("opencollective_backers");

    rebuild_settings();
    flash_message($lang->opencollective_saved, "success");
    admin_redirect("index.php?module=config-opencollective");
}

function opencollective_admin_status()
{
    global $mybb, $cache;

    if (empty($mybb->settings["oc_collective_slug"])) {
        return "<span style=\"color: #999;\">Not configured</span>";
    }

    require_once MYBB_ROOT . "inc/plugins/opencollective/api.php";

    $data = opencollective_fetch_cached("opencollective_stats_admin", 30, function () use ($mybb) {
        return opencollective_fetch_collective($mybb->settings["oc_collective_slug"]);
    });

    if ($data) {
        return "<span style=\"color: #080;\">Connected</span>";
    }

    return "<span style=\"color: #c00;\">Error - check slug or network</span>";
}

function opencollective_admin_yesno($name, $value)
{
    global $lang;

    $checked_yes = ((int)$value === 1) ? ' checked="checked"' : '';
    $checked_no = ((int)$value === 0) ? ' checked="checked"' : '';

    return '
        <label class="label_radio"><input type="radio" name="' . htmlspecialchars_uni($name) . '" value="1"' . $checked_yes . ' /> ' . $lang->yes . '</label>
        <label class="label_radio"><input type="radio" name="' . htmlspecialchars_uni($name) . '" value="0"' . $checked_no . ' /> ' . $lang->no . '</label>';
}

function opencollective_admin_group_select($name, $selected = 0)
{
    global $db;

    $html = '<select name="' . htmlspecialchars_uni($name) . '" class="input_select">';
    $html .= '<option value="0">-- None --</option>';

    $query = $db->simple_select("usergroups", "gid, title", "gid != 1", array("order_by" => "title"));
    while ($group = $db->fetch_array($query)) {
        $sel = ((int)$selected === (int)$group["gid"]) ? ' selected="selected"' : '';
        $html .= '<option value="' . (int)$group["gid"] . '"' . $sel . '>' . htmlspecialchars_uni($group["title"]) . '</option>';
    }

    $html .= '</select>';
    return $html;
}

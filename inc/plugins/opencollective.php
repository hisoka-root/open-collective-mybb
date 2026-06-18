<?php

if (!defined("IN_MYBB")) {
    die("Direct initialization of this file is not allowed.");
}

define("OC_API_ENDPOINT", "https://api.opencollective.com/graphql/v2");
define("OC_PLUGIN_VERSION", "1.0.0");

$plugins->add_hook("admin_config_menu", "opencollective_admin_config_menu");
$plugins->add_hook("admin_config_action_handler", "opencollective_admin_config_action_handler");
$plugins->add_hook("index_end", "opencollective_index_end");
$plugins->add_hook("forumdisplay_end", "opencollective_forumdisplay_end");
$plugins->add_hook("portal_end", "opencollective_portal_end");
function opencollective_info()
{
    return array(
        "name"          => "Open Collective",
        "description"   => "Integrate your Open Collective collective into MyBB — display stats, backers, fundraising progress, and sync supporters to a user group.",
        "website"       => "https://github.com/hisoka-root/open-collective-mybb",
        "author"        => "hisoka",
        "authorsite"    => "mailto:root@hisoka.lol",
        "version"       => OC_PLUGIN_VERSION,
        "guid"          => "d5d4760f3ecdfbb69717d13c00b89b27",
        "codename"      => "opencollective",
        "compatibility" => "18*"
    );
}

function opencollective_install()
{
    global $db, $mybb, $cache;

    if (opencollective_is_installed()) {
        return;
    }

    opencollective_install_settings();
    opencollective_install_task();

    rebuild_settings();
    $cache->update("opencollective", array("installed" => 1));
}

function opencollective_is_installed()
{
    global $cache;

    $info = $cache->read("opencollective");
    if (isset($info["installed"])) {
        return true;
    }
    return false;
}

function opencollective_uninstall()
{
    global $db, $cache;

    opencollective_uninstall_settings();
    opencollective_uninstall_task();

    $db->delete_query("tasks", "file = 'opencollective_groupsync'");

    $cache->delete("opencollective");
    $cache->delete("opencollective_stats");
    $cache->delete("opencollective_stats_admin");
    $cache->delete("opencollective_backers");
    $cache->delete("opencollective_sync_log");

    rebuild_settings();
}

function opencollective_activate()
{
    opencollective_insert_templates();
}

function opencollective_deactivate()
{
    opencollective_delete_templates();
}

function opencollective_install_settings()
{
    global $db;

    $setting_group = array(
        "name"        => "opencollective",
        "title"       => "Open Collective Settings",
        "description" => "Configure the Open Collective integration for your forum.",
        "disporder"   => 1,
        "isdefault"   => 0
    );

    $gid = $db->insert_query("settinggroups", $setting_group);

    $settings = array(
        "oc_collective_slug" => array(
            "title"       => "Collective Slug",
            "description" => "The slug of your Open Collective (e.g. 'mybb' from opencollective.com/mybb).",
            "optionscode" => "text",
            "value"       => "",
            "disporder"   => 1
        ),
        "oc_personal_token" => array(
            "title"       => "Personal Token",
            "description" => "Optional: Open Collective Personal Token for authenticated requests (higher rate limits).",
            "optionscode" => "text",
            "value"       => "",
            "disporder"   => 2
        ),
        "oc_cache_ttl_stats" => array(
            "title"       => "Stats Cache TTL",
            "description" => "How often to refresh collective stats from the API (in seconds). Default: 3600 (1 hour).",
            "optionscode" => "numeric",
            "value"       => "3600",
            "disporder"   => 3
        ),
        "oc_cache_ttl_backers" => array(
            "title"       => "Backers Cache TTL",
            "description" => "How often to refresh the backers list from the API (in seconds). Default: 21600 (6 hours).",
            "optionscode" => "numeric",
            "value"       => "21600",
            "disporder"   => 4
        ),
        "oc_display_index" => array(
            "title"       => "Show on Index",
            "description" => "Display the collective banner on the forum index page.",
            "optionscode" => "yesno",
            "value"       => "1",
            "disporder"   => 5
        ),
        "oc_display_forumdisplay" => array(
            "title"       => "Show on Forum Display",
            "description" => "Display the collective sidebar widget on forum listing pages.",
            "optionscode" => "yesno",
            "value"       => "0",
            "disporder"   => 6
        ),
        "oc_display_portal" => array(
            "title"       => "Show on Portal",
            "description" => "Display the collective widget on the portal page.",
            "optionscode" => "yesno",
            "value"       => "1",
            "disporder"   => 7
        ),
        "oc_max_backers" => array(
            "title"       => "Max Backers Displayed",
            "description" => "Maximum number of backers to show in the widget.",
            "optionscode" => "numeric",
            "value"       => "20",
            "disporder"   => 8
        ),
        "oc_goal_amount" => array(
            "title"       => "Fundraising Goal Amount",
            "description" => "Set a fundraising goal amount. Set to 0 to hide the goal/progress bar.",
            "optionscode" => "numeric",
            "value"       => "0",
            "disporder"   => 9
        ),
        "oc_goal_currency" => array(
            "title"       => "Goal Currency",
            "description" => "Currency code for the fundraising goal (e.g. USD, EUR, GBP).",
            "optionscode" => "text",
            "value"       => "USD",
            "disporder"   => 10
        ),
        "oc_show_avatar" => array(
            "title"       => "Show Backer Avatars",
            "description" => "Display avatar images for backers.",
            "optionscode" => "yesno",
            "value"       => "1",
            "disporder"   => 11
        ),
        "oc_show_amount" => array(
            "title"       => "Show Contribution Amounts",
            "description" => "Display the amount contributed by each backer.",
            "optionscode" => "yesno",
            "value"       => "1",
            "disporder"   => 12
        ),
        "oc_supporters_group" => array(
            "title"       => "Supporters User Group",
            "description" => "The MyBB user group to assign Open Collective backers to.",
            "optionscode" => "groupselectsingle",
            "value"       => "0",
            "disporder"   => 13
        ),
        "oc_sync_on_pageview" => array(
            "title"       => "Sync on Page View",
            "description" => "Check and sync group membership during page loads (rate-limited by cache TTL). Otherwise use the scheduled task or ACP button.",
            "optionscode" => "yesno",
            "value"       => "0",
            "disporder"   => 14
        ),
        "oc_sync_remove_lapsed" => array(
            "title"       => "Remove Lapsed Supporters",
            "description" => "Remove users from the supporters group if they are no longer backers.",
            "optionscode" => "yesno",
            "value"       => "1",
            "disporder"   => 15
        ),
        "oc_show_donate_button" => array(
            "title"       => "Show Contribute Button",
            "description" => "Display a prominent button linking to the Open Collective donation page.",
            "optionscode" => "yesno",
            "value"       => "1",
            "disporder"   => 16
        ),
    );

    foreach ($settings as $name => $setting) {
        $setting["name"] = $name;
        $setting["gid"] = $gid;
        $db->insert_query("settings", $setting);
    }
}

function opencollective_uninstall_settings()
{
    global $db;

    $db->delete_query("settings", "name LIKE 'oc_%'");
    $db->delete_query("settinggroups", "name = 'opencollective'");
}

function opencollective_install_task()
{
    global $db;

    $task = array(
        "title"       => "Open Collective Group Sync",
        "description" => "Synchronizes Open Collective backers with the configured MyBB user group.",
        "file"        => "opencollective_groupsync",
        "minute"      => "0",
        "hour"        => "3",
        "day"         => "*",
        "month"       => "*",
        "weekday"     => "*",
        "enabled"     => "1",
        "logging"     => "1",
        "lockkey"     => "",
        "nextrun"     => TIME_NOW + 86400,
    );

    $query = $db->simple_select("tasks", "tid", "file = 'opencollective_groupsync'");
    if (!$db->fetch_field($query, "tid")) {
        $db->insert_query("tasks", $task);
    }
}

function opencollective_uninstall_task()
{
    global $db;
    $db->delete_query("tasks", "file = 'opencollective_groupsync'");
}

function opencollective_insert_templates()
{
    global $db;

    $templates = array(
        "opencollective_banner" => '<table class="tborder" cellpadding="{$theme[\'tablespace\']}" cellspacing="{$theme[\'borderwidth\']}" border="0" width="100%" style="margin-bottom: 12px;">
<thead>
<tr>
<th class="thead" colspan="2"><strong>{$lang->opencollective_support_us}</strong></th>
</tr>
</thead>
<tbody>
<tr>
<td class="trow1" style="text-align: center; vertical-align: middle; width: 80px;">
<img src="{$collective_logo}" alt="{$collective_name}" style="max-width: 64px; max-height: 64px;" />
</td>
<td class="trow1">
<strong style="font-size: 1.1em;">{$collective_name}</strong><br />
{$collective_description}<br /><br />
{$progress_html}
</td>
</tr>
<tr>
<td class="trow2" colspan="2" style="text-align: center;">
{$lang->opencollective_backers_count}: <strong>{$total_backers}</strong>
&nbsp;&middot;&nbsp;
<a href="https://opencollective.com/{$collective_slug}" target="_blank" rel="noopener">{$lang->opencollective_view_on_oc}</a>
{$donate_button_html}
</td>
</tr>
</tbody>
</table>
{$backers_html}',
        "opencollective_progress" => '<div style="margin: 8px 0;">
<div style="background: #eee; border-radius: 8px; overflow: hidden; height: 24px; position: relative;">
<div style="background: linear-gradient(90deg, #297EFF, #14CC80); width: {$percent}%; height: 100%; border-radius: 8px;"></div>
</div>
<div style="text-align: center; font-size: 0.9em; margin-top: 4px;">
{$lang->opencollective_raised_of_goal}
</div>
</div>',
        "opencollective_backers_list" => '<table class="tborder" cellpadding="{$theme[\'tablespace\']}" cellspacing="{$theme[\'borderwidth\']}" border="0" width="100%" style="margin-bottom: 12px;">
<thead>
<tr>
<th class="thead" colspan="2"><strong>{$lang->opencollective_top_backers}</strong></th>
</tr>
</thead>
<tbody>
{$backers_rows}
</tbody>
</table>',
        "opencollective_backer_item" => '<tr>
<td class="trow1" style="text-align: center; width: 48px;">
{$avatar_html}
</td>
<td class="trow1">
<strong><a href="{$backer_url}" target="_blank" rel="noopener">{$backer_name}</a></strong>
{$contribution_html}
</td>
</tr>',
        "opencollective_sidebar" => '<div class="tborder" style="margin-bottom: 12px;">
<div class="thead">{$lang->opencollective_support_us}</div>
<div style="padding: 8px; text-align: center;">
<img src="{$collective_logo}" alt="{$collective_name}" style="max-width: 48px; max-height: 48px;" /><br />
<strong>{$collective_name}</strong><br />
{$progress_small_html}
<div style="font-size: 0.85em; margin-top: 4px;">
{$total_raised_formatted} {$currency} raised<br />
{$total_backers} {$lang->opencollective_backers_count_short}
</div>
<a href="{$contribute_url}" target="_blank" rel="noopener" class="button">{$contribute_label}</a>
</div>
</div>',
        "opencollective_nobackers" => '<tr>
<td class="trow1" colspan="2" style="text-align: center;">{$lang->opencollective_no_backers}</td>
</tr>',
    );

    foreach ($templates as $title => $template) {
        $insert = array(
            "title"    => $db->escape_string($title),
            "template" => $db->escape_string($template),
            "sid"      => "-1",
            "version"  => OC_PLUGIN_VERSION,
            "dateline" => TIME_NOW,
        );

        $query = $db->simple_select("templates", "tid", "title = '" . $db->escape_string($title) . "' AND sid = '-1'");
        if ($db->num_rows($query) == 0) {
            $db->insert_query("templates", $insert);
        }
    }
}

function opencollective_delete_templates()
{
    global $db;

    $template_titles = array(
        "opencollective_banner",
        "opencollective_progress",
        "opencollective_backers_list",
        "opencollective_backer_item",
        "opencollective_sidebar",
        "opencollective_nobackers",
    );

    foreach ($template_titles as $title) {
        $db->delete_query("templates", "title = '" . $db->escape_string($title) . "' AND sid = '-1'");
    }
}

function opencollective_admin_config_menu(&$sub_menu)
{
    $sub_menu[] = array(
        "name" => "opencollective",
        "title" => "Open Collective",
        "link" => "index.php?module=config-opencollective"
    );
}

function opencollective_admin_config_action_handler(&$actions)
{
    $actions["opencollective"] = array("active" => "opencollective", "file" => "opencollective.php");
}

function opencollective_index_end()
{
    global $mybb, $lang, $theme, $templates, $cache;

    if (!isset($mybb->settings["oc_display_index"]) || !$mybb->settings["oc_display_index"]) {
        return;
    }
    if (empty($mybb->settings["oc_collective_slug"])) {
        return;
    }

    $lang->load("opencollective");

    require_once MYBB_ROOT . "inc/plugins/opencollective/api.php";

    $data = opencollective_fetch_cached("opencollective_stats", (int)$mybb->settings["oc_cache_ttl_stats"], function () {
        global $mybb;
        return opencollective_fetch_collective($mybb->settings["oc_collective_slug"]);
    });

    if (!$data) {
        return;
    }

    $collective_name = htmlspecialchars_uni($data["name"]);
    $collective_slug = htmlspecialchars_uni($mybb->settings["oc_collective_slug"]);
    $collective_description = htmlspecialchars_uni(mb_substr($data["description"] ?? "", 0, 200));
    $collective_logo = htmlspecialchars_uni($data["imageUrl"] ?? "");
    $total_raised = (float)($data["stats"]["totalAmountReceived"]["value"] ?? 0);
    $currency = htmlspecialchars_uni($data["currency"] ?? "USD");
    $total_backers = (int)($data["stats"]["contributors"]["all"] ?? 0);

    $goal = (float)$mybb->settings["oc_goal_amount"];
    $progress_html = opencollective_render_progress($goal, $total_raised, $templates);

    $backers_html = opencollective_render_backers($mybb, $templates);

    $donate_button_html = opencollective_render_donate_button($mybb, $lang, $collective_slug);

    eval("\$collective_banner = \"" . $templates->get("opencollective_banner") . "\";");

    global $index;
    $index = $collective_banner . $index;
}

function opencollective_forumdisplay_end()
{
    global $mybb, $lang, $theme, $templates, $cache;

    if (!isset($mybb->settings["oc_display_forumdisplay"]) || !$mybb->settings["oc_display_forumdisplay"]) {
        return;
    }
    if (empty($mybb->settings["oc_collective_slug"])) {
        return;
    }

    $lang->load("opencollective");

    require_once MYBB_ROOT . "inc/plugins/opencollective/api.php";

    $data = opencollective_fetch_cached("opencollective_stats", (int)$mybb->settings["oc_cache_ttl_stats"], function () {
        global $mybb;
        return opencollective_fetch_collective($mybb->settings["oc_collective_slug"]);
    });

    if (!$data) {
        return;
    }

    $collective_name = htmlspecialchars_uni($data["name"]);
    $collective_slug = htmlspecialchars_uni($mybb->settings["oc_collective_slug"]);
    $collective_logo = htmlspecialchars_uni($data["imageUrl"] ?? "");
    $total_raised = (float)($data["stats"]["totalAmountReceived"]["value"] ?? 0);
    $currency = htmlspecialchars_uni($data["currency"] ?? "USD");
    $total_backers = (int)($data["stats"]["contributors"]["all"] ?? 0);

    $total_raised_formatted = number_format($total_raised, 2);

    $goal = (float)$mybb->settings["oc_goal_amount"];
    $progress_small_html = opencollective_render_progress($goal, $total_raised, $templates);

    if (!empty($mybb->settings["oc_show_donate_button"])) {
        $contribute_url = "https://opencollective.com/" . $collective_slug . "/donate";
        $contribute_label = $lang->opencollective_contribute;
    } else {
        $contribute_url = "https://opencollective.com/" . $collective_slug;
        $contribute_label = $lang->opencollective_support_us;
    }

    eval("\$collective_sidebar = \"" . $templates->get("opencollective_sidebar") . "\";");

    global $forumdisplay;
    $forumdisplay = $collective_sidebar . $forumdisplay;
}

function opencollective_portal_end()
{
    global $mybb, $lang, $theme, $templates, $cache;

    if (!isset($mybb->settings["oc_display_portal"]) || !$mybb->settings["oc_display_portal"]) {
        return;
    }
    if (empty($mybb->settings["oc_collective_slug"])) {
        return;
    }

    $lang->load("opencollective");

    require_once MYBB_ROOT . "inc/plugins/opencollective/api.php";

    $data = opencollective_fetch_cached("opencollective_stats", (int)$mybb->settings["oc_cache_ttl_stats"], function () {
        global $mybb;
        return opencollective_fetch_collective($mybb->settings["oc_collective_slug"]);
    });

    if (!$data) {
        return;
    }

    $collective_name = htmlspecialchars_uni($data["name"]);
    $collective_slug = htmlspecialchars_uni($mybb->settings["oc_collective_slug"]);
    $collective_description = htmlspecialchars_uni(mb_substr($data["description"] ?? "", 0, 200));
    $collective_logo = htmlspecialchars_uni($data["imageUrl"] ?? "");
    $total_raised = (float)($data["stats"]["totalAmountReceived"]["value"] ?? 0);
    $currency = htmlspecialchars_uni($data["currency"] ?? "USD");
    $total_backers = (int)($data["stats"]["contributors"]["all"] ?? 0);

    $goal = (float)$mybb->settings["oc_goal_amount"];
    $progress_html = opencollective_render_progress($goal, $total_raised, $templates);

    $backers_html = opencollective_render_backers($mybb, $templates);

    $donate_button_html = opencollective_render_donate_button($mybb, $lang, $collective_slug);

    eval("\$collective_banner = \"" . $templates->get("opencollective_banner") . "\";");

    global $portal;
    $portal = $collective_banner . $portal;
}

function opencollective_sync_groups()
{
    global $mybb, $db, $cache;

    $group_id = (int)$mybb->settings["oc_supporters_group"];
    if (!$group_id) {
        return;
    }

    $slug = $mybb->settings["oc_collective_slug"];
    if (empty($slug)) {
        return;
    }

    require_once MYBB_ROOT . "inc/plugins/opencollective/api.php";

    $backers = opencollective_fetch_backers($slug, true);
    if (!$backers || !is_array($backers)) {
        return;
    }

    $matched_user_ids = array();

    foreach ($backers as $backer) {
        $email = $backer["email"] ?? "";
        if (empty($email)) {
            continue;
        }

        $query = $db->simple_select("users", "uid, usergroup, additionalgroups", "email = '" . $db->escape_string($email) . "'");
        while ($user_data = $db->fetch_array($query)) {
            $uid = (int)$user_data["uid"];
            $matched_user_ids[$uid] = true;

            if ($user_data["usergroup"] == $group_id) {
                continue;
            }

            $additional = $user_data["additionalgroups"] ?? "";
            $groups = explode(",", $additional);
            $groups = array_map("trim", $groups);

            if (in_array($group_id, $groups)) {
                continue;
            }

            $groups[] = $group_id;
            $groups = array_filter($groups);
            $new_additional = implode(",", $groups);

            $db->update_query("users", array("additionalgroups" => $new_additional), "uid = '" . $uid . "'");
        }
    }

    $remove_lapsed = (bool)$mybb->settings["oc_sync_remove_lapsed"];
    if ($remove_lapsed && !empty($matched_user_ids)) {
        $uid_list = implode(",", array_map("intval", array_keys($matched_user_ids)));

        $query = $db->simple_select("users", "uid, usergroup, additionalgroups", "additionalgroups LIKE '%" . $group_id . "%' AND uid NOT IN (" . $uid_list . ")");
        while ($user = $db->fetch_array($query)) {
            $uid = (int)$user["uid"];
            $additional = $user["additionalgroups"] ?? "";
            $groups = explode(",", $additional);
            $groups = array_map("trim", $groups);
            $groups = array_filter($groups, function ($g) use ($group_id) {
                return $g != $group_id;
            });

            $db->update_query("users", array("additionalgroups" => implode(",", $groups)), "uid = '" . $uid . "'");
        }
    }

    $cache->update("opencollective_sync_log", array(
        "timestamp" => TIME_NOW,
        "matched"   => count($matched_user_ids),
    ));
}

function opencollective_render_donate_button($mybb, $lang, $collective_slug)
{
    if (empty($mybb->settings["oc_show_donate_button"])) {
        return "";
    }

    return '&nbsp;&middot;&nbsp;<a href="https://opencollective.com/' . htmlspecialchars_uni($collective_slug) . '/donate" target="_blank" rel="noopener" class="button" style="margin-left: 8px; padding: 4px 10px; background: #297EFF; color: #fff; border-radius: 4px; text-decoration: none;">' . $lang->opencollective_contribute . '</a>';
}

function opencollective_render_progress($goal, $total_raised, $templates)
{
    if ($goal <= 0) {
        return "";
    }

    $percent = min(100, round(($total_raised / $goal) * 100, 1));
    $progress_html = "";
    eval("\$progress_html = \"" . $templates->get("opencollective_progress") . "\";");
    return $progress_html;
}

function opencollective_render_backers($mybb, $templates)
{
    $backers = opencollective_fetch_cached("opencollective_backers", (int)$mybb->settings["oc_cache_ttl_backers"], function () use ($mybb) {
        return opencollective_fetch_backers($mybb->settings["oc_collective_slug"]);
    });

    if (!$backers || !is_array($backers)) {
        return "";
    }

    $max_backers = (int)$mybb->settings["oc_max_backers"];
    $count = 0;
    $rows = "";
    $show_avatar = (bool)$mybb->settings["oc_show_avatar"];
    $show_amount = (bool)$mybb->settings["oc_show_amount"];

    foreach ($backers as $backer) {
        if ($count >= $max_backers) {
            break;
        }

        $backer_name = htmlspecialchars_uni($backer["name"] ?? "Anonymous");
        $backer_url = htmlspecialchars_uni($backer["url"] ?? "#");
        $backer_image = htmlspecialchars_uni($backer["imageUrl"] ?? "");

        $avatar_html = "";
        if ($show_avatar && $backer_image) {
            $avatar_html = '<img src="' . $backer_image . '" alt="' . $backer_name . '" style="max-width: 32px; max-height: 32px; border-radius: 50%;" />';
        }

        $contribution_html = "";
        if ($show_amount && isset($backer["contribution"])) {
            $contribution_html = '<br /><span style="font-size: 0.85em; color: #666;">' . htmlspecialchars_uni($backer["contribution"]) . '</span>';
        }

        eval("\$rows .= \"" . $templates->get("opencollective_backer_item") . "\";");
        $count++;
    }

    if ($rows) {
        $backers_html = "";
        eval("\$backers_html = \"" . $templates->get("opencollective_backers_list") . "\";");
        return $backers_html;
    }

    return "";
}

function opencollective_fetch_cached($key, $ttl, $callback)
{
    global $cache;

    $data = $cache->read($key);
    if ($data && isset($data["timestamp"]) && (TIME_NOW - $data["timestamp"] < $ttl)) {
        return $data["data"];
    }

    $result = $callback();
    if ($result) {
        $cache->update($key, array(
            "timestamp" => TIME_NOW,
            "data"      => $result,
        ));
    }

    return $result;
}

<?php

if (!defined("IN_MYBB")) {
    die("Direct initialization of this file is not allowed.");
}

function task_opencollective_groupsync($task)
{
    require_once MYBB_ROOT . "inc/plugins/opencollective/api.php";

    if (function_exists("opencollective_sync_groups")) {
        opencollective_sync_groups();
    }

    add_task_log($task, "Open Collective group sync completed.");
}

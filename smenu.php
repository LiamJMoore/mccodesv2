<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** @noinspection SpellCheckingInspection */
if (!defined('JDSF45TJI'))
{
    echo 'This file cannot be accessed directly.';
    die;
}
global $db, $c, $ir, $set;
echo "<a href='index.php'>Back To Game</a><hr />
<b>General</b><br />
<a href='staff_dashboard.php'>Dashboard</a><br />
<a href='staff_ledger.php'>Ledger</a><br />
<a href='staff_tickets.php'>Support Tickets" . (ticket_waiting() > 0 ? ' (' . ticket_waiting() . ')' : '') . "</a><br />
<a href='staff.php'>Index</a><br />";
if (check_access('administrator')) {
    echo "
		<a href='staff.php?action=basicset'>Basic Settings</a><br />
		<a href='staff.php?action=announce'>Add Announcement</a><br />
		<a href='staff.php?action=fire-cron'>Fire Cron</a><br />
		<a href='staff_world.php'>Ready-made City</a><br />";
}
if (check_access(['manage_roles', 'manage_staff'])) {
    if (check_access('manage_roles')) {
        echo "
            <hr>
            <b>Staff Roles</b><br>
            <a href='staff_roles.php'>View Staff Roles</a><br>
            <a href='staff_roles.php?action=add'>Create Staff Role</a><br>
            <a href='staff_roles.php?action=edit'>Edit Staff Role</a><br>
            <a href='staff_roles.php?action=remove'>Delete Staff Role</a><br>
        ";
    }
    if (check_access('manage_staff')) {
        echo "
            <a href='staff_roles.php?action=grant'>Grant Staff Role</a><br>
            <a href='staff_roles.php?action=revoke'>Revoke Staff Role</a><br>
        ";
    }
}
if (check_access(['manage_users', 'view_user_inventory', 'credit_user', 'manage_player_reports', 'credit_all_users', 'manage_items', 'credit_item']))
{
    echo ' <hr />
	<b>Users</b><br />';
    if (check_access(['manage_users']))
    {
        echo "<a href='staff_users.php?action=newuser'>Create New User</a><br />
		<a href='staff_users.php?action=edituser'>Edit User</a><br />
		<a href='staff_users.php?action=deluser'>Delete User</a><br />";
    }
    if (check_access('view_user_inventory')) {
        echo "<a href='staff_users.php?action=invbeg'>View User Inventory</a><br />";
    }
    if (check_access('credit_user')) {
        echo "<a href='staff_users.php?action=creditform'>Credit User</a><br />";
    }
    if (check_access('credit_all_users')) {
        echo "<a href='staff_users.php?action=masscredit'>Mass Payment</a><br />";
    }
    if (check_access('manage_users')) {
        echo "<a href='staff_users.php?action=forcelogout'>Force User Logout</a><br />";
    }
    if (check_access('manage_player_reports')) {
        echo "
	<a href='staff_users.php?action=reportsview'>Player Reports</a><br />";
    }
    if (check_access(['manage_items', 'credit_item'])) {
        echo '<hr />
        <b>Items</b><br />';
        if (check_access('manage_items')) {
            echo "
            <a href='staff_items.php?action=newitem'>Create New Item</a><br />
            <a href='staff_items.php?action=edititem'>Edit Item</a><br />
            <a href='staff_items.php?action=killitem'>Delete An Item</a><br />
            <a href='staff_items.php?action=newitemtype'>Add Item Type</a><br />
            <a href='staff_crafting.php'>Crafting Recipes</a><br />";
        }
        echo "<a href='staff_items.php?action=giveitem'>Give Item To User</a><br />";
    }
}
if (check_access('view_logs')) {
    echo "<hr /><b>Logs</b><br />
    <a href='staff_logs.php?action=atklogs'>Attack Logs</a><br />
    <a href='staff_logs.php?action=cashlogs'>Cash Xfer Logs</a><br />
    <a href='staff_logs.php?action=cryslogs'>Crystal Xfer Logs</a><br />
    <a href='staff_logs.php?action=banklogs'>Bank Xfer Logs</a><br />
    <a href='staff_logs.php?action=itmlogs'>Item Xfer Logs</a><br />
    <a href='staff_logs.php?action=maillogs'>Mail Logs</a><br />
    <a href='staff_logs.php?action=cron-fails'>Cron Fail Logs</a><br />
    ";
}
if (check_access('manage_gangs'))
{
    echo " <hr />
    <b>Gangs</b><br />
    <a href='staff_gangs.php?action=grecord'>Gang Record</a><br />
    <a href='staff_gangs.php?action=gcredit'>Credit Gang</a><br />
    <a href='staff_gangs.php?action=gwar'>Manage Gang Wars</a><br />
    <a href='staff_gangs.php?action=gedit'>Edit Gang</a><br />";
}
if (check_access('manage_shops')) {

    echo " <hr />
    <b>Shops</b><br />
    <a href='staff_shops.php?action=newshop'>Create New Shop</a><br />
    <a href='staff_shops.php?action=newstock'>Add Item To Shop</a><br />
    <a href='staff_shops.php?action=delshop'>Delete Shop</a><br />";
}
if (check_access('manage_polls')) {
    echo "<hr /><b>Polls</b><br />
    <a href='staff_polls.php?action=spoll'>Start Poll</a><br />
    <a href='staff_polls.php?action=endpoll'>End A Poll</a><br />";
}
if (check_access('manage_jobs')) {
    echo "<hr /><b>Jobs</b><br />
    <a href='staff_jobs.php?action=newjob'>Make a new Job</a><br />
    <a href='staff_jobs.php?action=jobedit'>Edit a Job</a><br />
    <a href='staff_jobs.php?action=jobdele'>Delete a Job</a><br />
    <a href='staff_jobs.php?action=newjobrank'>Make a new Job Rank</a><br />
    <a href='staff_jobs.php?action=jobrankedit'>Edit a Job Rank</a><br />
    <a href='staff_jobs.php?action=jobrankdele'>Delete a Job Rank</a><br />";
}
if (check_access('manage_houses')) {
    echo "<hr /><b>Houses</b><br />
    <a href='staff_houses.php?action=addhouse'>Add House</a><br />
    <a href='staff_houses.php?action=edithouse'>Edit House</a><br />
    <a href='staff_houses.php?action=delhouse'>Delete House</a><br />";
}
if (check_access('manage_cities')) {
    echo "<hr /><b>Cities</b><br />
    <a href='staff_cities.php?action=addcity'>Add City</a><br />
    <a href='staff_cities.php?action=editcity'>Edit City</a><br />
    <a href='staff_cities.php?action=delcity'>Delete City</a><br />";
}
if (check_access('manage_forums')) {
    echo "<hr /><b>Forums</b><br />
    <a href='staff_forums.php?action=addforum'>Add Forum</a><br />
    <a href='staff_forums.php?action=editforum'>Edit Forum</a><br />
    <a href='staff_forums.php?action=delforum'>Delete Forum</a><br />";
}
if (check_access('manage_courses')) {
    echo "<hr /><b>Courses</b><br />
    <a href='staff_courses.php?action=addcourse'>Add Course</a><br />
    <a href='staff_courses.php?action=editcourse'>Edit Course</a><br />
    <a href='staff_courses.php?action=delcourse'>Delete Course</a><br />";
}
if (check_access('manage_crimes')) {
    echo "<hr /><b>Crimes</b><br />
    <a href='staff_crimes.php?action=newcrime'>Create New Crime</a><br />
    <a href='staff_crimes.php?action=editcrime'>Edit Crime</a><br />
    <a href='staff_crimes.php?action=delcrime'>Delete Crime</a><br />
    <a href='staff_crimes.php?action=newcrimegroup'>Create New Crime Group</a><br />
    <a href='staff_crimes.php?action=editcrimegroup'>Edit Crime Group</a><br />
    <a href='staff_crimes.php?action=delcrimegroup'>Delete Crime Group</a><br />
    <a href='staff_crimes.php?action=reorder'>Reorder Crime Groups</a><br />";
}
if (check_access('manage_challenge_bots')) {
    echo "<hr /><b>Battle Tent</b><br />
    <a href='staff_battletent.php?action=addbot'>Add Challenge Bot</a><br />
    <a href='staff_battletent.php?action=editbot'>Edit Challenge Bot</a><br />
    <a href='staff_battletent.php?action=delbot'>Remove Challenge Bot</a><br />";
}
if (check_access('manage_punishments')) {
    echo "<hr />
    <b>Punishments</b><br />
    <a href='staff_punit.php?action=mailform'>Mail Ban User</a><br />
    <a href='staff_punit.php?action=unmailform'>Un-Mailban User</a><br />
    <a href='staff_punit.php?action=forumform'>Forum Ban User</a><br />
    <a href='staff_punit.php?action=unforumform'>Un-Forumban User</a><br />
    <a href='staff_punit.php?action=fedform'>Jail User</a><br />
    <a href='staff_punit.php?action=fedeform'>Edit Fedjail Sentence</a><br />
    <a href='staff_punit.php?action=unfedform'>Unjail User</a><br />
    <a href='staff_punit.php?action=ipform'>Ip Search</a><br />";
}
if (check_access(['edit_newspaper', 'mass_mail', 'manage_staff', 'manage_donator_packs'])) {
    echo '<hr /><b>Special</b><br />';
    if (check_access('edit_newspaper')) {
        echo "<a href='staff_special.php?action=editnews'>Edit Newspaper</a><br />";
    }
    if (check_access('mass_mail')) {
        echo "<a href='staff_special.php?action=massmailer'>Mass mailer</a><br />";
    }
    if (check_access('manage_donator_packs')) {
        echo "<a href='staff_special.php?action=givedpform'>Give User Donator Pack</a><br />";
    }
}
echo '<hr /><b>Staff Online:</b><br />';
$online_staff = get_online_staff();
foreach ($online_staff as $r)
{
    echo '<a href="viewuser.php?u=' . $r['userid'] . '">' . $r['username']
        . '</a> (' . datetime_parse($r['laston']) . ')<br />';
}
echo "<hr />
<a href='logout.php'>Logout</a><br /><br />
Time is now<br />
";
echo date('F j, Y') . '<br />' . date('g:i:s a');

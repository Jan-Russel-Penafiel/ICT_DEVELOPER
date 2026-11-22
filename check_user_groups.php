<?php
/**
 * Check current user groups
 * Run from browser: http://localhost/ict/check_user_groups.php
 */

require_once 'vendor/autoload.php';

$db = Config\Database::connect();

echo "<h2>Users and Groups</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Active</th><th>Groups</th></tr>";

$query = $db->query("
    SELECT u.id, u.username, u.active, 
           (SELECT email FROM auth_identities WHERE user_id = u.id LIMIT 1) as email,
           GROUP_CONCAT(g.group SEPARATOR ', ') as groups
    FROM users u
    LEFT JOIN auth_groups_users gu ON u.id = gu.user_id
    LEFT JOIN auth_groups g ON gu.group = g.group
    WHERE u.deleted_at IS NULL
    GROUP BY u.id, u.username, u.active
    ORDER BY u.id
");

foreach($query->getResult() as $row) {
    echo "<tr>";
    echo "<td>{$row->id}</td>";
    echo "<td>{$row->username}</td>";
    echo "<td>{$row->email}</td>";
    echo "<td>" . ($row->active ? 'Yes' : 'No') . "</td>";
    echo "<td>" . ($row->groups ?: '<em>No groups</em>') . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<hr>";
echo "<h3>Available Groups</h3>";
$groups = $db->query("SELECT * FROM auth_groups")->getResult();
echo "<ul>";
foreach($groups as $group) {
    echo "<li><strong>{$group->group}</strong> - {$group->title} ({$group->description})</li>";
}
echo "</ul>";
?>

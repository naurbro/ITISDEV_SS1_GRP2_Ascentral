
<?php
require_once __DIR__ . '/../../includes/db.php';

// Retrieve teams, their events, and member counts.
$stmt = $pdo->query("
    SELECT
        t.team_id,
        t.team_name,
        t.event_id,
        e.title AS event_title,
        e.event_type,
        COUNT(tm.member_id) AS member_count
    FROM teams t
    LEFT JOIN events e ON t.event_id = e.event_id
    LEFT JOIN team_members tm ON t.team_id = tm.team_id
    GROUP BY
        t.team_id,
        t.team_name,
        t.event_id,
        e.title,
        e.event_type
    ORDER BY t.team_id DESC
");

$teams = $stmt->fetchAll();

// Get team statistics.
$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS total_teams,
        COUNT(DISTINCT event_id) AS events_with_teams
    FROM teams
");

$stats = $statsStmt->fetch();

$totalMembersStmt = $pdo->query("
    SELECT COUNT(*) FROM team_members
");
$totalMembers = (int) $totalMembersStmt->fetchColumn();

$pageTitle = 'Team Formation';
$pageSubtitle = 'Organize members into teams for events and projects.';
$activeNav = 'teams';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Teams and Groups</h2>
        <p>Organize teams and connect them to organization activities.</p>
    </div>

    <a href="add.php" class="btn">+ Create Team</a>
</div>

<?php if (($_GET['success'] ?? '') === 'created'): ?>
    <div class="alert alert-success">
        Team successfully created!
    </div>
<?php endif; ?>

<div class="stats">
    <div class="stat">
        <span>Total Teams</span>
        <strong><?= (int) ($stats['total_teams'] ?? 0) ?></strong>
    </div>

    <div class="stat">
        <span>Events with Teams</span>
        <strong><?= (int) ($stats['events_with_teams'] ?? 0) ?></strong>
    </div>

    <div class="stat">
        <span>Total Team Members</span>
        <strong><?= $totalMembers ?></strong>
    </div>
</div>

<div class="card card-pad">
    <div class="card-head">
        <h2>Team Records</h2>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Team Name</th>
                    <th>Related Event</th>
                    <th>Event Type</th>
                    <th>Members</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($teams)): ?>
                    <tr>
                        <td colspan="5" class="empty">
                            No teams created yet.
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($teams as $team): ?>
                        <tr>
                            <td>
                                <strong><?= e($team['team_name']) ?></strong>
                            </td>

                            <td>
                                <?= e($team['event_title'] ?? 'Unknown Event') ?>
                            </td>

                            <td>
                                <?= e($team['event_type'] ?? 'Not specified') ?>
                            </td>

                            <td>
                                <?= (int) $team['member_count'] ?>
                            </td>

                            <td>
                                <a
                                    href="view.php?id=<?= (int) $team['team_id'] ?>"
                                    class="btn btn-small btn-secondary"
                                >
                                    View Team
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

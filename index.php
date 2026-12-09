<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// Ensure the Member role has access to Dashboard so members never hit Access Denied on login
try {
    $pdo->exec("
        INSERT IGNORE INTO role_permissions (role_id, module_key)
        SELECT role_id, 'dashboard'
        FROM roles
        WHERE role_name = 'Member'
    ");
} catch (Throwable $e) {
    // Ignore if already present
}

$currentUser = require_module_access($pdo, 'dashboard');
$isMemberOnly = ($currentUser['role_name'] === 'Member');

// Resolve full name if linked to a member profile
$welcomeName = $currentUser['email'];
if (!empty($currentUser['member_id'])) {
    $nameStmt = $pdo->prepare("SELECT first_name, last_name FROM members WHERE member_id = ? LIMIT 1");
    $nameStmt->execute([(int) $currentUser['member_id']]);
    $memberRow = $nameStmt->fetch();
    if ($memberRow) {
        $welcomeName = trim($memberRow['first_name'] . ' ' . $memberRow['last_name']);
    }
}

// Current active term
$currentTerm = $pdo->query("
    SELECT term_id, academic_year, term_no, membership_fee
    FROM terms
    WHERE CURDATE() BETWEEN start_date AND end_date
    ORDER BY start_date DESC
    LIMIT 1
")->fetch() ?: $pdo->query("
    SELECT term_id, academic_year, term_no, membership_fee
    FROM terms
    ORDER BY start_date DESC
    LIMIT 1
")->fetch();

// Ensure officer_terms has is_active column on fresh teammate databases
try {
    $pdo->exec("ALTER TABLE officer_terms ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1");
} catch (Throwable $e) {
    // Column already exists
}

// 1. Member Summary
$activeMembers = (int) $pdo->query("SELECT COUNT(*) FROM members WHERE status = 'Active'")->fetchColumn();
try {
    $activeOfficers = (int) $pdo->query("SELECT COUNT(*) FROM officer_terms WHERE is_active = 1")->fetchColumn();
} catch (Throwable $e) {
    $activeOfficers = (int) $pdo->query("SELECT COUNT(*) FROM officer_terms")->fetchColumn();
}

// 2. Finance Summary (for officers/admin)
$totalFees = 0.0;
$totalExpenses = 0.0;
try {
    $totalFees = (float) $pdo->query("SELECT COALESCE(SUM(amount_paid), 0) FROM fee_payments")->fetchColumn();
} catch (Throwable $e) {
    // Table optional
}
try {
    $totalExpenses = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM expenses")->fetchColumn();
} catch (Throwable $e) {
    // Table optional
}
$netBalance = $totalFees - $totalExpenses;

// 3. Partner Summary
$activePartners = 0;
try {
    $activePartners = (int) $pdo->query("SELECT COUNT(*) FROM partners WHERE status = 'Active'")->fetchColumn();
} catch (Throwable $e) {
    try {
        $activePartners = (int) $pdo->query("SELECT COUNT(*) FROM partners")->fetchColumn();
    } catch (Throwable $e2) {
        $activePartners = 0;
    }
}

// 4. Announcements Count + Latest Announcement
$announcementsCount = 0;
$latestAnnouncement = null;
try {
    $announcementsCount = (int) $pdo->query("SELECT COUNT(*) FROM announcements")->fetchColumn();
    $latestAnnouncement = $pdo->query("
        SELECT a.*, u.email AS author_email
        FROM announcements a
        LEFT JOIN users u ON u.user_id = a.posted_by
        ORDER BY a.created_at DESC
        LIMIT 1
    ")->fetch();
} catch (Throwable $e) {
    try {
        $latestAnnouncement = $pdo->query("
            SELECT *
            FROM announcements
            ORDER BY 1 DESC
            LIMIT 1
        ")->fetch();
    } catch (Throwable $e2) {
        $latestAnnouncement = null;
    }
}

// 5. Next Upcoming Event (Total count + Single earliest upcoming event)
$upcomingEventsCount = 0;
$nextEvent = null;
try {
    $upcomingEventsCount = (int) $pdo->query("
        SELECT COUNT(*)
        FROM events
        WHERE event_date >= CURDATE()
    ")->fetchColumn();

    $nextEvent = $pdo->query("
        SELECT event_id, title, event_date, venue, status
        FROM events
        WHERE event_date >= CURDATE()
        ORDER BY event_date ASC
        LIMIT 1
    ")->fetch();
} catch (Throwable $e) {
    $upcomingEventsCount = 0;
    $nextEvent = null;
}

// 6. Next Upcoming Task Deadline (Total count + Single earliest pending deadline)
$upcomingDeadlinesCount = 0;
$nextDeadline = null;
try {
    $upcomingDeadlinesCount = (int) $pdo->query("
        SELECT COUNT(*)
        FROM tasks
        WHERE status != 'Completed'
          AND due_date IS NOT NULL
    ")->fetchColumn();

    $nextDeadline = $pdo->query("
        SELECT t.task_id, t.title, t.due_date, t.status, e.title AS event_title
        FROM tasks t
        LEFT JOIN events e ON e.event_id = t.event_id
        WHERE t.status != 'Completed'
          AND t.due_date IS NOT NULL
        ORDER BY t.due_date ASC
        LIMIT 1
    ")->fetch();
} catch (Throwable $e) {
    $upcomingDeadlinesCount = 0;
    $nextDeadline = null;
}

// 7. Quick Module Shortcuts (filtered by RBAC permissions)
$moduleCards = [
    [
        'title' => 'Members & Officers',
        'desc'  => 'View the member roster and branch officer directory.',
        'path'  => 'modules/members/index.php',
        'perm'  => 'members',
    ],
    [
        'title' => 'Events & Tasks',
        'desc'  => 'Manage organization events, teams, and attendance.',
        'path'  => 'modules/events/index.php',
        'perm'  => 'events',
    ],
    [
        'title' => 'Finance Tracker',
        'desc'  => 'Monitor membership fee collections and branch expenses.',
        'path'  => 'modules/finance/index.php',
        'perm'  => 'finance',
    ],
    [
        'title' => 'Partners & Sponsors',
        'desc'  => 'Track partner organizations and sponsorship statuses.',
        'path'  => 'modules/partners/index.php',
        'perm'  => 'partners',
    ],
    [
        'title' => 'Announcements',
        'desc'  => 'Read organization-wide updates and notices.',
        'path'  => 'modules/announcements/index.php',
        'perm'  => 'announcements',
    ],
    [
        'title' => 'User Management',
        'desc'  => 'Assign roles, toggle account access, and run officer turnover.',
        'path'  => 'modules/users/role_management.php',
        'perm'  => 'users',
    ],
];

$allowedModules = array_filter(
    $moduleCards,
    fn(array $m) => has_module_permission($pdo, $m['perm'])
);

$pageTitle = 'Dashboard';
$pageSubtitle = 'Welcome back, ' . $welcomeName . ' (' . $currentUser['role_name'] . ')'
    . ($currentTerm ? ' · AY ' . $currentTerm['academic_year'] . ' Term ' . (int) $currentTerm['term_no'] : '');
$activeNav = 'dashboard';

require_once __DIR__ . '/includes/header.php';
?>

<!-- Summary KPI Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 18px; margin-bottom: 24px;">
    <div class="card card-pad">
        <small style="color: #64748b; font-weight: 600; text-transform: uppercase;">Active Members</small>
        <div style="font-size: 28px; font-weight: 800; margin: 6px 0; color: #1b4332;"><?= $activeMembers ?></div>
        <small style="color: #64748b;"><?= $activeOfficers ?> active officer(s) this term</small>
    </div>

    <?php if (!$isMemberOnly): ?>
        <div class="card card-pad">
            <small style="color: #64748b; font-weight: 600; text-transform: uppercase;">Net Funds</small>
            <div style="font-size: 28px; font-weight: 800; margin: 6px 0; color: #1b4332;">₱<?= number_format($netBalance, 2) ?></div>
            <small style="color: #64748b;">₱<?= number_format($totalFees, 2) ?> collected · ₱<?= number_format($totalExpenses, 2) ?> spent</small>
        </div>
    <?php else: ?>
        <div class="card card-pad">
            <small style="color: #64748b; font-weight: 600; text-transform: uppercase;">Announcements</small>
            <div style="font-size: 28px; font-weight: 800; margin: 6px 0; color: #1b4332;"><?= $announcementsCount ?></div>
            <small style="color: #64748b;">Organization updates posted</small>
        </div>
    <?php endif; ?>

    <div class="card card-pad">
        <small style="color: #64748b; font-weight: 600; text-transform: uppercase;">Partners</small>
        <div style="font-size: 28px; font-weight: 800; margin: 6px 0; color: #1b4332;"><?= $activePartners ?></div>
        <small style="color: #64748b;">Registered partner organizations</small>
    </div>

    <div class="card card-pad">
        <small style="color: #64748b; font-weight: 600; text-transform: uppercase;">Upcoming Events</small>
        <div style="font-size: 28px; font-weight: 800; margin: 6px 0; color: #1b4332;"><?= $upcomingEventsCount ?></div>
        <small style="color: #64748b;"><?= $upcomingDeadlinesCount ?> open task deadline(s)</small>
    </div>
</div>

<!-- Latest Announcement -->
<div class="card card-pad" style="margin-bottom: 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
        <h2 style="margin: 0;">Latest Announcement</h2>
        <?php if (has_module_permission($pdo, 'announcements')): ?>
            <a href="modules/announcements/index.php" style="font-size: 14px; font-weight: 600; color: #245B43; text-decoration: none;">View all →</a>
        <?php endif; ?>
    </div>

    <?php if (!$latestAnnouncement): ?>
        <p style="color: #64748b; margin: 0;">No announcements posted yet.</p>
    <?php else: ?>
        <?php
            $annTitle = $latestAnnouncement['title'] ?? 'Announcement';
            $annBody = $latestAnnouncement['body'] ?? $latestAnnouncement['content'] ?? $latestAnnouncement['message'] ?? '';
            $annDate = $latestAnnouncement['created_at'] ?? $latestAnnouncement['posted_at'] ?? null;
            $annAuthor = $latestAnnouncement['author_email'] ?? '';
        ?>
        <div style="border-left: 4px solid #245B43; background: #f8faf9; padding: 14px 16px; border-radius: 8px;">
            <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 12px; flex-wrap: wrap;">
                <strong style="font-size: 16px; color: #1e293b;"><?= e($annTitle) ?></strong>
                <?php if ($annDate): ?>
                    <small style="color: #64748b;">
                        <?= e(date('M j, Y · g:i A', strtotime($annDate))) ?>
                        <?= $annAuthor !== '' ? ' · ' . e($annAuthor) : '' ?>
                    </small>
                <?php endif; ?>
            </div>
            <?php if ($annBody !== ''): ?>
                <p style="margin: 8px 0 0 0; color: #334155; font-size: 14px; line-height: 1.5;">
                    <?= nl2br(e(mb_strimwidth($annBody, 0, 260, '...'))) ?>
                </p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Next Upcoming Event & Next Deadline -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 24px; margin-bottom: 24px;">
    <div class="card card-pad">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
            <h2 style="margin: 0;">Next Upcoming Event</h2>
            <?php if (has_module_permission($pdo, 'events')): ?>
                <a href="modules/events/index.php" style="font-size: 14px; font-weight: 600; color: #245B43; text-decoration: none;">View all →</a>
            <?php endif; ?>
        </div>

        <?php if (!$nextEvent): ?>
            <p style="color: #64748b; margin: 0;">No upcoming events scheduled.</p>
        <?php else: ?>
            <div style="border-left: 4px solid #245B43; background: #f8faf9; padding: 14px 16px; border-radius: 8px;">
                <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 12px; flex-wrap: wrap;">
                    <strong style="font-size: 16px; color: #1e293b;"><?= e($nextEvent['title']) ?></strong>
                    <small style="color: #245B43; font-weight: 600;"><?= e($nextEvent['status'] ?? 'Scheduled') ?></small>
                </div>
                <p style="margin: 8px 0 0 0; color: #475569; font-size: 14px;">
                    <?= e(date('F j, Y', strtotime($nextEvent['event_date']))) ?> · <?= e($nextEvent['venue'] ?? 'TBA') ?>
                </p>
            </div>
        <?php endif; ?>
    </div>

    <div class="card card-pad">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
            <h2 style="margin: 0;">Next Upcoming Deadline</h2>
            <?php if (has_module_permission($pdo, 'events')): ?>
                <a href="modules/tasks/index.php" style="font-size: 14px; font-weight: 600; color: #245B43; text-decoration: none;">View all →</a>
            <?php endif; ?>
        </div>

        <?php if (!$nextDeadline): ?>
            <p style="color: #64748b; margin: 0;">No pending task deadlines.</p>
        <?php else: ?>
            <div style="border-left: 4px solid #245B43; background: #f8faf9; padding: 14px 16px; border-radius: 8px;">
                <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 12px; flex-wrap: wrap;">
                    <strong style="font-size: 16px; color: #1e293b;"><?= e($nextDeadline['title']) ?></strong>
                    <small style="color: #245B43; font-weight: 600;"><?= e($nextDeadline['status']) ?></small>
                </div>
                <p style="margin: 8px 0 0 0; color: #475569; font-size: 14px;">
                    Due <?= e(date('F j, Y', strtotime($nextDeadline['due_date']))) ?> · <?= e($nextDeadline['event_title'] ?? 'General') ?>
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quick Navigation to Permitted Modules -->
<div class="card card-pad">
    <h2>Quick Module Access</h2>
    <p>Jump directly to any module available to your role (<strong><?= e($currentUser['role_name']) ?></strong>).</p>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; margin-top: 16px;">
        <?php foreach ($allowedModules as $mod): ?>
            <div style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <h3 style="margin: 0 0 6px 0; font-size: 16px;"><?= e($mod['title']) ?></h3>
                    <p style="margin: 0 0 14px 0; font-size: 13px; color: #64748b;"><?= e($mod['desc']) ?></p>
                </div>
                <a href="<?= e($mod['path']) ?>" class="btn" style="align-self: flex-start;">Open Module</a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
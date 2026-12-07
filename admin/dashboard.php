<?php
$allowed_roles = ['Admin'];
include("../auth/check_session.php");
include '../config/db.php';
include '../layout/main.php';

$pageTitle = "Admin Dashboard";
include '../layout/header.php';

// QUERY HELPER (CLEANER APPROACH)
function getCount($conn, $sql)
{
    $result = $conn->query($sql);
    return $result ? $result->fetch_assoc()['c'] : 0;
}

// CORE STATISTICS
$total_users         = getCount($conn, "SELECT COUNT(*) AS c FROM user");
$total_residents     = getCount($conn, "SELECT COUNT(*) AS c FROM resident");
$total_skills        = getCount($conn, "SELECT COUNT(*) AS c FROM skills WHERE is_deleted = 0");
$total_categories    = getCount($conn, "SELECT COUNT(*) AS c FROM skill_category");
$total_programs      = getCount($conn, "SELECT COUNT(*) AS c FROM training_program");

$total_notifications = getCount($conn, "SELECT COUNT(*) AS c FROM notification");
$unread_notifications = getCount($conn, "SELECT COUNT(*) AS c FROM notification WHERE is_read = 0");

// ADDITIONAL METRICS
$total_eval_skills = getCount($conn, "SELECT COUNT(*) AS c FROM evaluation_skill");
$total_training_assignments = getCount($conn, "SELECT COUNT(*) AS c FROM training_assignment");
$total_evaluations = getCount($conn, "SELECT COUNT(*) AS c FROM evaluation");

// TRAINING STATUS
$assigned  = getCount($conn, "SELECT COUNT(*) AS c FROM training_assignment WHERE status='Assigned'");
$enrolled  = getCount($conn, "SELECT COUNT(*) AS c FROM training_assignment WHERE status='Enrolled'");
$completed = getCount($conn, "SELECT COUNT(*) AS c FROM training_assignment WHERE status='Completed'");
$missed    = getCount($conn, "SELECT COUNT(*) AS c FROM training_assignment WHERE status='Missed'");

// EMPLOYMENT STATUS
$employed   = getCount($conn, "SELECT COUNT(*) AS c FROM resident WHERE employment_status='Employed'");
$unemployed = getCount($conn, "SELECT COUNT(*) AS c FROM resident WHERE employment_status='Unemployed'");

renderLayoutStart();
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="../assets/css/admin-dashboard.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin-dashboard.css') ?>">

<h2>Admin Dashboard</h2>

<div class="stats-grid">

    <!-- USERS -->
    <div class="small-box bg-teal">
        <div class="inner">
            <h3><?= $total_users ?></h3>
            <p>Total Users</p>
        </div>
        <div class="icon"><i class="fa-solid fa-users"></i></div>
    </div>

    <div class="small-box bg-green">
        <div class="inner">
            <h3><?= $total_residents ?></h3>
            <p>Total Residents</p>
        </div>
        <div class="icon"><i class="fa-solid fa-user"></i></div>
    </div>

    <!-- SKILLS -->
    <div class="small-box bg-yellow">
        <div class="inner">
            <h3><?= $total_skills ?></h3>
            <p>Skills</p>
        </div>
        <div class="icon"><i class="fa-solid fa-tools"></i></div>
    </div>

    <div class="small-box bg-red">
        <div class="inner">
            <h3><?= $total_categories ?></h3>
            <p>Skill Categories</p>
        </div>
        <div class="icon"><i class="fa-solid fa-layer-group"></i></div>
    </div>

    <!-- TRAINING -->
    <div class="small-box bg-red">
        <div class="inner">
            <h3><?= $total_programs ?></h3>
            <p>Training Programs</p>
        </div>
        <div class="icon"><i class="fa-solid fa-graduation-cap"></i></div>
    </div>

    <div class="small-box bg-green">
        <div class="inner">
            <h3><?= $total_notifications ?></h3>
            <p>Notifications</p>
            <small><?= $unread_notifications ?> unread</small>
        </div>
        <div class="icon"><i class="fa-solid fa-bell"></i></div>
    </div>

    <!-- ANALYTICS -->
    <div class="small-box bg-yellow">
        <div class="inner">
            <h3><?= $total_eval_skills ?></h3>
            <p>Evaluated Skills</p>
        </div>
        <div class="icon"><i class="fa-solid fa-clipboard-check"></i></div>
    </div>

    <div class="small-box bg-teal">
        <div class="inner">
            <h3><?= $total_training_assignments ?></h3>
            <p>Training Assignments</p>
        </div>
        <div class="icon"><i class="fa-solid fa-tasks"></i></div>
    </div>

    <div class="small-box bg-red">
        <div class="inner">
            <h3><?= $total_evaluations ?></h3>
            <p>Evaluations</p>
        </div>
        <div class="icon"><i class="fa-solid fa-file-lines"></i></div>
    </div>

    <!-- TRAINING STATUS -->
    <div class="small-box bg-teal">
        <div class="inner">
            <h3><?= $assigned ?></h3>
            <p>Assigned</p>
        </div>
    </div>

    <div class="small-box bg-green">
        <div class="inner">
            <h3><?= $enrolled ?></h3>
            <p>Enrolled</p>
        </div>
    </div>

    <div class="small-box bg-yellow">
        <div class="inner">
            <h3><?= $completed ?></h3>
            <p>Completed</p>
        </div>
    </div>

    <div class="small-box bg-red">
        <div class="inner">
            <h3><?= $missed ?></h3>
            <p>Missed</p>
        </div>
    </div>

    <!-- EMPLOYMENT -->
    <div class="small-box bg-green">
        <div class="inner">
            <h3><?= $employed ?></h3>
            <p>Employed</p>
        </div>
        <div class="icon"><i class="fa-solid fa-people-line"></i></div>
    </div>

    <div class="small-box bg-red">
        <div class="inner">
            <h3><?= $unemployed ?></h3>
            <p>Unemployed</p>
        </div>
        <div class="icon"><i class="fa-solid fa-people-line"></i></div>
    </div>

</div>

<?php renderLayoutEnd(); ?>

<!-- ===================== STATS ENTRANCE ANIMATION ===================== -->
<script>
    // Smooth In & Out Transition for Stats Cards
    document.addEventListener('DOMContentLoaded', function() {
        const boxes = document.querySelectorAll('.small-box');

        // Initial entrance animation with stagger
        boxes.forEach((box, index) => {
            box.style.opacity = '0';
            box.style.transform = 'translateY(30px)';

            setTimeout(() => {
                box.style.transition = 'all 0.5s cubic-bezier(0.4, 0, 0.2, 1)';
                box.style.transitionDelay = (index * 50) + 'ms';
                box.style.opacity = '1';
                box.style.transform = 'translateY(0)';
            }, 100);
        });

        // Optional: Add subtle hover lift effect via JS (if not in your CSS)
        boxes.forEach(box => {
            box.addEventListener('mouseenter', () => {
                box.style.transform = 'translateY(-8px)';
            });

            box.addEventListener('mouseleave', () => {
                box.style.transform = 'translateY(0)';
            });
        });
    });
</script>



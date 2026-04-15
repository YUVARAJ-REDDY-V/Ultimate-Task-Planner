<?php
require_once 'functions.php';
requireLogin();

$user      = currentUser();
$view      = $_GET['view']   ?? 'all';
$filter    = $_GET['filter'] ?? 'all';
$search    = trim($_GET['search'] ?? '');
$success   = $_GET['success'] ?? '';
$error     = $_GET['error']   ?? '';
$today     = date('Y-m-d');

$xml   = loadTasks();
$stats = getStats($xml);
$quote = getMotivationalQuote();

// Collect tasks into array
$allTasks = [];
foreach ($xml->task as $task) {
    $allTasks[] = [
        'id'        => (int)$task->id,
        'title'     => (string)$task->title,
        'date'      => (string)$task->date,
        'status'    => (string)$task->status,
        'priority'  => (string)$task->priority,
        'category'  => (string)$task->category,
        'important' => (string)$task->important,
        'computed'  => getTaskStatus($task),
    ];
}

// Sort: important first, then pending before completed, then by date
usort($allTasks, function($a, $b) {
    if ($a['important'] === 'yes' && $b['important'] !== 'yes') return -1;
    if ($b['important'] === 'yes' && $a['important'] !== 'yes') return 1;
    if ($a['status'] === 'completed' && $b['status'] !== 'completed') return 1;
    if ($b['status'] === 'completed' && $a['status'] !== 'completed') return -1;
    return strcmp($a['date'], $b['date']);
});

// Apply view
$filteredTasks = $allTasks;
switch ($view) {
    case 'today':     $filteredTasks = array_filter($filteredTasks, fn($t) => $t['date'] === $today && $t['status'] !== 'completed'); break;
    case 'important': $filteredTasks = array_filter($filteredTasks, fn($t) => $t['important'] === 'yes'); break;
    case 'overdue':   $filteredTasks = array_filter($filteredTasks, fn($t) => $t['computed'] === 'overdue'); break;
    case 'study': case 'work': case 'personal':
        $filteredTasks = array_filter($filteredTasks, fn($t) => strtolower($t['category']) === $view); break;
}

// Apply filter
switch ($filter) {
    case 'completed': $filteredTasks = array_filter($filteredTasks, fn($t) => $t['status'] === 'completed'); break;
    case 'pending':   $filteredTasks = array_filter($filteredTasks, fn($t) => $t['status'] !== 'completed'); break;
    case 'today':     $filteredTasks = array_filter($filteredTasks, fn($t) => $t['date'] === $today); break;
}

// Apply search
if (!empty($search)) {
    $filteredTasks = array_filter($filteredTasks, fn($t) => stripos($t['title'], $search) !== false);
}
$filteredTasks = array_values($filteredTasks);

$viewLabels = [
    'all'=>'All Tasks','today'=>'Due Today','important'=>'Important Tasks',
    'overdue'=>'Overdue Tasks','study'=>'Study Tasks','work'=>'Work Tasks','personal'=>'Personal Tasks',
];
$currentLabel = $viewLabels[$view] ?? 'All Tasks';

// Get initials for avatar
$nameParts = explode(' ', trim($user['name']));
$initials  = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));

function buildQuery($overrides = []) {
    $params = array_merge([
        'view'   => $_GET['view']   ?? 'all',
        'filter' => $_GET['filter'] ?? 'all',
        'search' => $_GET['search'] ?? '',
    ], $overrides);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== 'all');
    return $params ? '?' . http_build_query($params) : '?';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Task Planner — <?= htmlspecialchars($user['name']) ?></title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="auth.css">
</head>
<body>
<div class="app">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-title">Task Planner</div>
            <div class="brand-sub">Daily Focus</div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-label">Views</div>
            <a class="nav-link <?= $view==='all'?'active':'' ?>" href="?view=all"><span class="nav-icon">☰</span> All Tasks</a>
            <a class="nav-link <?= $view==='today'?'active':'' ?>" href="?view=today"><span class="nav-icon">📅</span> Due Today</a>
            <a class="nav-link <?= $view==='important'?'active':'' ?>" href="?view=important"><span class="nav-icon">⭐</span> Important</a>
            <a class="nav-link <?= $view==='overdue'?'active':'' ?>" href="?view=overdue"><span class="nav-icon">⚠️</span> Overdue</a>
            <div class="nav-label" style="margin-top:8px;">Categories</div>
            <a class="nav-link <?= $view==='study'?'active':'' ?>" href="?view=study"><span class="nav-icon">📚</span> Study</a>
            <a class="nav-link <?= $view==='work'?'active':'' ?>" href="?view=work"><span class="nav-icon">💼</span> Work</a>
            <a class="nav-link <?= $view==='personal'?'active':'' ?>" href="?view=personal"><span class="nav-icon">👤</span> Personal</a>
        </nav>

        <!-- Summary -->
        <div class="summary-box">
            <div class="sum-title">Summary</div>
            <div class="sum-row"><span class="sum-label">Total</span><span class="sum-val"><?= $stats['total'] ?></span></div>
            <div class="sum-row"><span class="sum-label">Completed</span><span class="sum-val green"><?= $stats['completed'] ?></span></div>
            <div class="sum-row"><span class="sum-label">Pending</span><span class="sum-val amber"><?= $stats['pending'] ?></span></div>
        </div>

        <!-- Progress Bar -->
        <div class="progress-wrap">
            <div class="prog-header"><span>Progress</span><span><?= $stats['progress'] ?>%</span></div>
            <div class="prog-bar"><div class="prog-fill" style="width:<?= $stats['progress'] ?>%"></div></div>
        </div>

        <!-- Motivational -->
        <div class="motivational">
            <div class="mot-text">"<?= htmlspecialchars($quote) ?>"</div>
        </div>
    </aside>

    <!-- MAIN -->
    <main class="main">
        <div class="topbar">
            <!-- Search -->
            <form method="GET" action="index.php" class="search-wrap">
                <input type="hidden" name="view" value="<?= htmlspecialchars($view) ?>">
                <span class="search-icon">🔍</span>
                <input type="text" name="search" placeholder="Search tasks..."
                       value="<?= htmlspecialchars($search) ?>"
                       autocomplete="off" onchange="this.form.submit()">
            </form>

            <!-- Filter chips -->
            <div class="filters">
                <a class="filter-chip <?= $filter==='all'?'active':'' ?>" href="<?= buildQuery(['filter'=>'all']) ?>">All</a>
                <a class="filter-chip <?= $filter==='pending'?'active':'' ?>" href="<?= buildQuery(['filter'=>'pending']) ?>">Pending</a>
                <a class="filter-chip <?= $filter==='completed'?'active':'' ?>" href="<?= buildQuery(['filter'=>'completed']) ?>">Completed</a>
                <a class="filter-chip <?= $filter==='today'?'active':'' ?>" href="<?= buildQuery(['filter'=>'today']) ?>">Today</a>
            </div>

            <!-- User info + logout -->
            <div class="user-info">
                <div class="user-avatar"><?= htmlspecialchars($initials) ?></div>
                <div>
                    <div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
                    <div class="user-handle">@<?= htmlspecialchars($user['username']) ?></div>
                </div>
                <a href="logout.php" class="logout-btn">Sign out</a>
            </div>
        </div>

        <div class="content">

            <!-- Alerts -->
            <?php if ($success === 'added'): ?><div class="alert alert-success">✅ Task added successfully!</div>
            <?php elseif ($success === 'deleted'): ?><div class="alert alert-success">🗑️ Task deleted.</div>
            <?php elseif ($success === 'updated'): ?><div class="alert alert-success">✔️ Task updated.</div>
            <?php elseif ($success === 'welcome'): ?><div class="alert alert-success">👋 Welcome back, <?= htmlspecialchars($user['name']) ?>!</div>
            <?php elseif ($error === 'missing_fields'): ?><div class="alert alert-error">⚠️ Please fill in all required fields.</div>
            <?php elseif ($error): ?><div class="alert alert-error">⚠️ An error occurred. Please try again.</div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card total"><div class="stat-num"><?= $stats['total'] ?></div><div class="stat-lbl">Total Tasks</div></div>
                <div class="stat-card done"><div class="stat-num"><?= $stats['completed'] ?></div><div class="stat-lbl">Completed</div></div>
                <div class="stat-card pending"><div class="stat-num"><?= $stats['pending'] ?></div><div class="stat-lbl">Pending</div></div>
                <div class="stat-card overdue"><div class="stat-num"><?= $stats['overdue'] ?></div><div class="stat-lbl">Overdue</div></div>
            </div>

            <!-- Add Task Form -->
            <div class="add-form">
                <div class="form-heading">+ New Task</div>
                <form method="POST" action="add.php">
                    <div class="form-grid">
                        <div class="form-field" style="grid-column:span 2;">
                            <label class="form-label" for="title">Task Name *</label>
                            <input class="form-input" type="text" id="title" name="title"
                                   placeholder="What needs to be done?" required autocomplete="off">
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="date">Due Date *</label>
                            <input class="form-input" type="date" id="date" name="date" value="<?= $today ?>" required>
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="priority">Priority</label>
                            <select class="form-input" id="priority" name="priority">
                                <option value="High">🔴 High</option>
                                <option value="Medium" selected>🟡 Medium</option>
                                <option value="Low">🟢 Low</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-bottom">
                        <div class="form-field">
                            <label class="form-label" for="category">Category</label>
                            <select class="form-input" id="category" name="category">
                                <option value="Study">📚 Study</option>
                                <option value="Work">💼 Work</option>
                                <option value="Personal">👤 Personal</option>
                            </select>
                        </div>
                        <div class="form-field">
                            <label class="form-label">Options</label>
                            <label class="important-label">
                                <input type="checkbox" name="important" value="yes"> ⭐ Mark Important
                            </label>
                        </div>
                        <div></div>
                        <button type="submit" class="add-btn">Add Task</button>
                    </div>
                </form>
            </div>

            <!-- Task List -->
            <div class="section-header">
                <span class="section-title"><?= htmlspecialchars($currentLabel) ?></span>
                <span class="task-count-badge"><?= count($filteredTasks) ?> task<?= count($filteredTasks) !== 1 ? 's' : '' ?></span>
            </div>

            <?php if (!empty($search)): ?>
                <p style="font-size:12px;color:var(--muted);margin-bottom:14px;">
                    Results for "<strong style="color:var(--text)"><?= htmlspecialchars($search) ?></strong>"
                    &nbsp;·&nbsp;<a href="?view=<?= $view ?>" style="color:var(--accent)">Clear</a>
                </p>
            <?php endif; ?>

            <div class="tasks-list">
                <?php if (empty($filteredTasks)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📋</div>
                        <div class="empty-msg">No tasks found. Add one above!</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($filteredTasks as $task):
                        $isCompleted = $task['status'] === 'completed';
                        $isImportant = $task['important'] === 'yes';
                        $status      = $task['computed'];
                        $statusLabel = ['overdue'=>'🔴 Overdue','today'=>'🟡 Due Today','upcoming'=>'🟢 Upcoming','completed'=>'✅ Completed'][$status] ?? $status;
                        $statusTagClass = ['overdue'=>'tag-overdue','today'=>'tag-today','upcoming'=>'tag-upcoming','completed'=>'tag-completed'][$status] ?? '';
                        $priTagClass = ['High'=>'tag-high','Medium'=>'tag-medium','Low'=>'tag-low'][$task['priority']] ?? '';
                        $cardClass = ($isCompleted?' completed':'').($isImportant?' important':'').($status==='overdue'&&!$isCompleted?' overdue-card':'');
                        $backParams = http_build_query(array_filter(['view'=>$view!=='all'?$view:'','filter'=>$filter!=='all'?$filter:'','search'=>$search]));
                    ?>
                    <div class="task-card<?= $cardClass ?>">
                        <a href="complete.php?id=<?= $task['id'] ?><?= $backParams?'&'.$backParams:'' ?>"
                           class="task-check <?= $isCompleted?'checked':'' ?>"
                           title="<?= $isCompleted?'Mark pending':'Mark complete' ?>">
                            <?= $isCompleted?'✓':'' ?>
                        </a>
                        <div class="task-info">
                            <div class="task-title"><?= htmlspecialchars($task['title']) ?></div>
                            <div class="task-meta">
                                <span class="tag tag-cat"><?= htmlspecialchars($task['category']) ?></span>
                                <span class="tag <?= $priTagClass ?>"><?= getPriorityLabel($task['priority']) ?></span>
                                <span class="tag <?= $statusTagClass ?>"><?= $statusLabel ?></span>
                                <?php if ($isImportant): ?><span class="tag tag-star">⭐ Important</span><?php endif; ?>
                                <span class="task-date">📅 <?= htmlspecialchars($task['date']) ?></span>
                            </div>
                        </div>
                        <div class="task-actions">
                            <a href="important.php?id=<?= $task['id'] ?><?= $backParams?'&'.$backParams:'' ?>"
                               class="action-btn btn-star <?= $isImportant?'active':'' ?>" title="Toggle important">★</a>
                            <a href="complete.php?id=<?= $task['id'] ?><?= $backParams?'&'.$backParams:'' ?>"
                               class="action-btn btn-complete" title="Toggle complete">✓</a>
                            <a href="delete.php?id=<?= $task['id'] ?><?= $backParams?'&'.$backParams:'' ?>"
                               class="action-btn btn-delete" title="Delete"
                               onclick="return confirm('Delete this task?')">✕</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        </div>
    </main>
</div>

<script>
    setTimeout(function() {
        document.querySelectorAll('.alert').forEach(function(a) {
            a.style.transition = 'opacity 0.4s';
            a.style.opacity = '0';
            setTimeout(function() { a.remove(); }, 400);
        });
    }, 3000);
</script>
</body>
</html>

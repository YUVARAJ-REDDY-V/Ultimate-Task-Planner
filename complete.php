<?php
require_once 'functions.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect('index.php?error=invalid_id');

$xml   = loadTasks();
$found = false;
foreach ($xml->task as $task) {
    if ((int)$task->id === $id) {
        $task->status = ($task->status == 'completed') ? 'pending' : 'completed';
        $found = true;
        break;
    }
}

if ($found) { saveTasks($xml); redirect('index.php?success=updated'); }
else redirect('index.php?error=not_found');

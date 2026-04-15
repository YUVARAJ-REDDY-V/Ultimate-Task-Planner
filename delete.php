<?php
require_once 'functions.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect('index.php?error=invalid_id');

$xml   = loadTasks();
$found = false;
$index = 0;
foreach ($xml->task as $i => $task) {
    if ((int)$task->id === $id) { $index = $i; $found = true; break; }
}

if ($found) {
    $dom = dom_import_simplexml($xml->task[$index]);
    $dom->parentNode->removeChild($dom);
    saveTasks($xml);
    redirect('index.php?success=deleted');
} else redirect('index.php?error=not_found');

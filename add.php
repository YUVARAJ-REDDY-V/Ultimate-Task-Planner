<?php
require_once 'functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');

$title     = clean($_POST['title']    ?? '');
$date      = clean($_POST['date']     ?? '');
$priority  = clean($_POST['priority'] ?? 'Medium');
$category  = clean($_POST['category'] ?? 'Personal');
$important = isset($_POST['important']) ? 'yes' : 'no';

if (empty($title) || empty($date)) redirect('index.php?error=missing_fields');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) redirect('index.php?error=invalid_date');
if (!in_array($priority, ['High','Medium','Low'])) $priority = 'Medium';
if (!in_array($category, ['Study','Work','Personal'])) $category = 'Personal';

$xml  = loadTasks();
$task = $xml->addChild('task');
$task->addChild('id',        generateId($xml));
$task->addChild('title',     htmlspecialchars($title, ENT_XML1, 'UTF-8'));
$task->addChild('date',      $date);
$task->addChild('status',    'pending');
$task->addChild('priority',  $priority);
$task->addChild('category',  $category);
$task->addChild('important', $important);

saveTasks($xml);
redirect('index.php?success=added');

<?php
// functions.php - Shared helper functions

// Auth must be loaded before functions are called
require_once __DIR__ . '/auth.php';

/**
 * Load tasks for the currently logged-in user
 */
function loadTasks() {
    $file = getUserTaskFile();
    if (!file_exists($file)) {
        if (!is_dir(dirname($file))) mkdir(dirname($file), 0755, true);
        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><tasks></tasks>');
        $xml->asXML($file);
    }
    return simplexml_load_file($file);
}

/**
 * Save tasks XML back to the user's task file
 */
function saveTasks($xml) {
    $file = getUserTaskFile();
    $dom  = new DOMDocument('1.0', 'UTF-8');
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput       = true;
    $dom->loadXML($xml->asXML());
    $dom->save($file);
}

/**
 * Generate unique task ID
 */
function generateId($xml) {
    $maxId = 0;
    foreach ($xml->task as $task) {
        if ((int)$task->id > $maxId) $maxId = (int)$task->id;
    }
    return $maxId + 1;
}

/**
 * Get task status: overdue / today / upcoming / completed
 */
function getTaskStatus($task) {
    if ((string)$task->status === 'completed') return 'completed';
    $taskDate = new DateTime((string)$task->date);
    $today    = new DateTime(date('Y-m-d'));
    if ($taskDate < $today) return 'overdue';
    if ($taskDate->format('Y-m-d') === $today->format('Y-m-d')) return 'today';
    return 'upcoming';
}

/**
 * Get priority label with emoji
 */
function getPriorityLabel($priority) {
    switch ($priority) {
        case 'High':   return '🔴 High';
        case 'Medium': return '🟡 Medium';
        case 'Low':    return '🟢 Low';
        default:       return $priority;
    }
}

/**
 * Count statistics from tasks XML
 */
function getStats($xml) {
    $total = $completed = $pending = $overdue = 0;
    foreach ($xml->task as $task) {
        $total++;
        $status = getTaskStatus($task);
        if ($status === 'completed') { $completed++; }
        else { $pending++; if ($status === 'overdue') $overdue++; }
    }
    $progress = $total > 0 ? round(($completed / $total) * 100) : 0;
    return compact('total', 'completed', 'pending', 'overdue', 'progress');
}

/**
 * Get a random motivational quote
 */
function getMotivationalQuote() {
    $quotes = [
        "Focus on progress, not perfection.",
        "One task at a time is the way to go.",
        "Small steps lead to big achievements.",
        "Done is better than perfect.",
        "Your future self will thank you.",
        "Discipline is the bridge between goals and achievement.",
        "Every checked box is a small victory.",
        "Start where you are, use what you have.",
        "Clarity of mind leads to clarity of action.",
        "You don't have to be perfect, just consistent.",
        "The secret of getting ahead is getting started.",
        "Hard work beats talent when talent doesn't work hard."
    ];
    return $quotes[array_rand($quotes)];
}

/**
 * Sanitize user input
 */
function clean($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

/**
 * Redirect helper
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

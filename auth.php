<?php
// auth.php - Authentication functions

define('USERS_FILE', __DIR__ . '/users.xml');
define('TASKS_DIR',  __DIR__ . '/user_tasks/');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Load users XML
 */
function loadUsers() {
    if (!file_exists(USERS_FILE)) {
        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><users></users>');
        $xml->asXML(USERS_FILE);
    }
    return simplexml_load_file(USERS_FILE);
}

/**
 * Save users XML
 */
function saveUsers($xml) {
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = true;
    $dom->loadXML($xml->asXML());
    $dom->save(USERS_FILE);
}

/**
 * Check if username already exists
 */
function userExists($username) {
    $xml = loadUsers();
    foreach ($xml->user as $user) {
        if (strtolower((string)$user->username) === strtolower($username)) {
            return true;
        }
    }
    return false;
}

/**
 * Register a new user
 * Returns true on success, error string on failure
 */
function registerUser($username, $password, $name) {
    $username = trim($username);
    $name     = trim($name);

    if (empty($username) || empty($password) || empty($name)) {
        return 'All fields are required.';
    }
    if (strlen($username) < 3) {
        return 'Username must be at least 3 characters.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        return 'Username can only contain letters, numbers, and underscores.';
    }
    if (strlen($password) < 6) {
        return 'Password must be at least 6 characters.';
    }
    if (userExists($username)) {
        return 'Username already taken. Please choose another.';
    }

    $xml  = loadUsers();
    $user = $xml->addChild('user');
    $user->addChild('id',         uniqid('u_', true));
    $user->addChild('username',   htmlspecialchars($username, ENT_XML1, 'UTF-8'));
    $user->addChild('name',       htmlspecialchars($name,     ENT_XML1, 'UTF-8'));
    $user->addChild('password',   password_hash($password, PASSWORD_DEFAULT));
    $user->addChild('created_at', date('Y-m-d H:i:s'));

    saveUsers($xml);

    // Create personal tasks XML for this user
    $taskFile = TASKS_DIR . strtolower($username) . '_tasks.xml';
    if (!file_exists($taskFile)) {
        if (!is_dir(TASKS_DIR)) mkdir(TASKS_DIR, 0755, true);
        $taskXml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><tasks></tasks>');
        $taskXml->asXML($taskFile);
    }

    return true;
}

/**
 * Attempt login
 * Returns user array on success, error string on failure
 */
function loginUser($username, $password) {
    $username = trim($username);
    if (empty($username) || empty($password)) {
        return 'Please enter your username and password.';
    }

    $xml = loadUsers();
    foreach ($xml->user as $user) {
        if (strtolower((string)$user->username) === strtolower($username)) {
            if (password_verify($password, (string)$user->password)) {
                return [
                    'id'       => (string)$user->id,
                    'username' => (string)$user->username,
                    'name'     => (string)$user->name,
                ];
            } else {
                return 'Incorrect password. Please try again.';
            }
        }
    }
    return 'No account found with that username.';
}

/**
 * Log user in: set session
 */
function setSession($userData) {
    $_SESSION['user_id']       = $userData['id'];
    $_SESSION['user_username'] = $userData['username'];
    $_SESSION['user_name']     = $userData['name'];
    session_regenerate_id(true);
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Require login — redirect to login page if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

/**
 * Get current logged-in user info
 */
function currentUser() {
    return [
        'id'       => $_SESSION['user_id']       ?? '',
        'username' => $_SESSION['user_username'] ?? '',
        'name'     => $_SESSION['user_name']     ?? '',
    ];
}

/**
 * Get the tasks XML file path for the logged-in user
 */
function getUserTaskFile() {
    $username = strtolower($_SESSION['user_username'] ?? '');
    if (!is_dir(TASKS_DIR)) mkdir(TASKS_DIR, 0755, true);
    return TASKS_DIR . $username . '_tasks.xml';
}

/**
 * Logout
 */
function logoutUser() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
?>

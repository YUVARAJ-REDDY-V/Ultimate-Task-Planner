# Daily Task Planner — with User Authentication
**PHP + XML Task Management Web Application**

---

## Requirements
- PHP 7.4 or higher (PHP 8.x recommended)
- XAMPP / WAMP / MAMP or PHP's built-in server
- No database required — uses XML files for all storage

---

## Setup for XAMPP

1. Copy the `daily-task-planner` folder to:
   `C:\xampp\htdocs\daily-task-planner\`

2. Start Apache from XAMPP Control Panel

3. Open your browser: http://localhost/daily-task-planner/

4. You'll be redirected to the **Login** page
   - Click **"Create one"** to register your first account
   - Each user's tasks are stored separately

---

## File Structure

```
daily-task-planner/
│
├── index.php        → Main dashboard (protected)
├── login.php        → Login page
├── register.php     → Register new account
├── logout.php       → Logout and clear session
│
├── add.php          → Add task (protected)
├── complete.php     → Toggle complete (protected)
├── delete.php       → Delete task (protected)
├── important.php    → Toggle important (protected)
│
├── auth.php         → Authentication functions
├── functions.php    → Shared helper functions
│
├── style.css        → Main UI styles
├── auth.css         → Login/Register page styles
│
├── users.xml        → Stores all user accounts (hashed passwords)
├── tasks.xml        → Legacy file (not used with auth)
│
└── user_tasks/      → Auto-created folder
    ├── john_tasks.xml
    ├── jane_tasks.xml
    └── ...          → One XML file per user
```

---

## How Authentication Works

1. User registers → account saved in `users.xml` with bcrypt-hashed password
2. User logs in → PHP session is created
3. Every page checks session → redirects to login if not authenticated
4. Each user's tasks stored in `user_tasks/<username>_tasks.xml`
5. Users can ONLY see and manage their own tasks

---

## Security Features
- Passwords hashed with PHP `password_hash()` (bcrypt)
- Session regenerated on login
- All user input sanitized
- Protected pages redirect to login if session missing

---

## XML Data Format

### users.xml
```xml
<users>
  <user>
    <id>u_abc123</id>
    <username>john</username>
    <name>John Doe</name>
    <password>$2y$10$...</password>
    <created_at>2026-04-14 10:00:00</created_at>
  </user>
</users>
```

### user_tasks/john_tasks.xml
```xml
<tasks>
  <task>
    <id>1</id>
    <title>Study PHP</title>
    <date>2026-04-15</date>
    <status>pending</status>
    <priority>High</priority>
    <category>Study</category>
    <important>yes</important>
  </task>
</tasks>
```

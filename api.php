<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

function post(string $key, string $default = ''): string {
    return trim((string)($_POST[$key] ?? $default));
}

switch ($action) {
    case 'register': {
        $username = post('username');
        $password = post('password');

        if ($username === '' || $password === '') {
            json_response(false, 'Username and password are required.');
        }

        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            json_response(false, 'Username already exists.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role, created_at) VALUES (?, ?, 'user', NOW())");
        $stmt->execute([$username, $hash]);

        json_response(true, 'Registered successfully.');
    }

    case 'login': {
        $username = post('username');
        $password = post('password');

        $stmt = $pdo->prepare("SELECT id, username, password_hash, role FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            json_response(false, 'Invalid username or password.');
        }

        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'username' => $user['username'],
            'role' => $user['role']
        ];

        json_response(true, 'Logged in successfully.', $_SESSION['user']);
    }

    case 'logout': {
        session_destroy();
        json_response(true, 'Logged out.');
    }

    case 'me': {
        $user = current_user();
        if (!$user) {
            json_response(false, 'Not logged in.');
        }
        json_response(true, 'OK', $user);
    }

    case 'dashboard': {
        $user = require_login();

        if (($user['role'] ?? '') === 'admin') {
            $students = $pdo->query("SELECT s.*, u.id AS user_id FROM students s LEFT JOIN users u ON u.id = s.user_id ORDER BY s.id DESC")->fetchAll();
            $guidance = $pdo->query("SELECT gr.*, s.full_name, s.lrn FROM guidance_records gr LEFT JOIN students s ON s.id = gr.student_id ORDER BY gr.id DESC")->fetchAll();
            $users = $pdo->query("SELECT id, username, role, created_at FROM users ORDER BY id DESC")->fetchAll();
        } else {
            $stmt = $pdo->prepare("SELECT s.*, u.id AS user_id FROM students s LEFT JOIN users u ON u.id = s.user_id WHERE s.user_id = ? ORDER BY s.id DESC");
            $stmt->execute([$user['id']]);
            $students = $stmt->fetchAll();

            $stmt = $pdo->prepare("SELECT gr.*, s.full_name, s.lrn FROM guidance_records gr LEFT JOIN students s ON s.id = gr.student_id WHERE gr.user_id = ? ORDER BY gr.id DESC");
            $stmt->execute([$user['id']]);
            $guidance = $stmt->fetchAll();

            $users = [];
        }

        json_response(true, 'OK', [
            'students' => $students,
            'guidance' => $guidance,
            'users' => $users
        ]);
    }

    case 'create_student': {
        $user = require_login();

        $full_name = post('full_name');
        $birthday = post('birthday');
        $sex = post('sex');
        $grade_section = post('grade_section');
        $lrn = post('lrn');

        if ($full_name === '' || $birthday === '' || $sex === '' || $grade_section === '' || $lrn === '') {
            json_response(false, 'Please complete all student fields.');
        }

        $stmt = $pdo->prepare("SELECT id FROM students WHERE lrn = ?");
        $stmt->execute([$lrn]);
        if ($stmt->fetch()) {
            json_response(false, 'This LRN already exists.');
        }

        $stmt = $pdo->prepare("INSERT INTO students (user_id, full_name, birthday, sex, grade_section, lrn, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([$user['id'], $full_name, $birthday, $sex, $grade_section, $lrn]);

        json_response(true, 'Student created.');
    }

    case 'update_student': {
        $user = require_login();

        $id = (int)post('id');
        $full_name = post('full_name');
        $birthday = post('birthday');
        $sex = post('sex');
        $grade_section = post('grade_section');
        $lrn = post('lrn');

        if ($id <= 0) json_response(false, 'Invalid student ID.');

        if (($user['role'] ?? '') !== 'admin') {
            $stmt = $pdo->prepare("SELECT id FROM students WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user['id']]);
            if (!$stmt->fetch()) {
                json_response(false, 'You can only edit your own record.');
            }
        }

        $stmt = $pdo->prepare("SELECT id FROM students WHERE lrn = ? AND id <> ?");
        $stmt->execute([$lrn, $id]);
        if ($stmt->fetch()) {
            json_response(false, 'Another student already uses that LRN.');
        }

        $stmt = $pdo->prepare("UPDATE students SET full_name = ?, birthday = ?, sex = ?, grade_section = ?, lrn = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$full_name, $birthday, $sex, $grade_section, $lrn, $id]);

        json_response(true, 'Student updated.');
    }

    case 'delete_student': {
        $user = require_admin();
        $id = (int)post('id');
        if ($id <= 0) json_response(false, 'Invalid student ID.');

        $pdo->prepare("DELETE FROM guidance_records WHERE student_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM students WHERE id = ?")->execute([$id]);

        json_response(true, 'Student deleted.');
    }

    case 'add_guidance': {
        $user = require_login();

        $student_lrn = post('student_lrn');
        $note = post('note');

        if ($student_lrn === '' || $note === '') {
            json_response(false, 'Student LRN and note are required.');
        }

        $stmt = $pdo->prepare("SELECT id, user_id, full_name, lrn FROM students WHERE lrn = ?");
        $stmt->execute([$student_lrn]);
        $student = $stmt->fetch();

        if (!$student) {
            json_response(false, 'Student not found.');
        }

        if (($user['role'] ?? '') !== 'admin' && (int)$student['user_id'] !== (int)$user['id']) {
            json_response(false, 'You can only add guidance for your own record.');
        }

        $stmt = $pdo->prepare("INSERT INTO guidance_records (student_id, user_id, note, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([(int)$student['id'], $user['id'], $note]);

        json_response(true, 'Guidance record saved.');
    }

    case 'delete_user': {
        $admin = require_admin();
        $id = (int)post('id');
        if ($id <= 0) json_response(false, 'Invalid user ID.');
        if ($id === (int)$admin['id']) json_response(false, 'You cannot delete your own account.');

        $pdo->prepare("DELETE FROM guidance_records WHERE user_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM students WHERE user_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);

        json_response(true, 'User deleted.');
    }

    default:
        json_response(false, 'Unknown action.');
}

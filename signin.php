<?php
// START SESSION
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// INIT DATA
if (!isset($_SESSION['users'])) {
    $_SESSION['users'] = [];
}
if (!isset($_SESSION['students'])) {
    $_SESSION['students'] = [];
}

// HANDLE LOGOUT
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: ".$_SERVER['PHP_SELF']);
    exit;
}

// HANDLE SIGNUP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if ($email !== '' && $password !== '') {
        // Check if user exists
        $exists = false;
        foreach ($_SESSION['users'] as $user) {
            if ($user['email'] === $email) {
                $exists = true;
                break;
            }
        }
        
        if (!$exists) {
            $_SESSION['users'][] = [
                'email' => $email,
                'password' => $password // In real app, use password_hash()
            ];
            $_SESSION['logged_in'] = true;
            $_SESSION['user_email'] = $email;
        }
    }
    header("Location: ".$_SERVER['PHP_SELF']);
    exit;
}

// HANDLE LOGIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    foreach ($_SESSION['users'] as $user) {
        if ($user['email'] === $email && $user['password'] === $password) {
            $_SESSION['logged_in'] = true;
            $_SESSION['user_email'] = $email;
            break;
        }
    }
    header("Location: ".$_SERVER['PHP_SELF']);
    exit;
}

// HANDLE STUDENT OPERATIONS (ONLY IF LOGGED IN)
if (isset($_SESSION['logged_in'])) {
    // ADD/UPDATE STUDENT
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim($_POST['name'] ?? '');
        $course = trim($_POST['course'] ?? '');

        if ($name !== '' && $course !== '') {
            if (isset($_POST['add'])) {
                $_SESSION['students'][] = [
                    'id' => uniqid(),
                    'name' => $name,
                    'course' => $course
                ];
            }

            if (isset($_POST['update']) && !empty($_POST['id'])) {
                foreach ($_SESSION['students'] as &$student) {
                    if ($student['id'] === $_POST['id']) {
                        $student['name'] = $name;
                        $student['course'] = $course;
                        break;
                    }
                }
            }
        }
        header("Location: ".$_SERVER['PHP_SELF']);
        exit;
    }

    // DELETE STUDENT
    if (isset($_GET['delete'])) {
        $_SESSION['students'] = array_values(
            array_filter($_SESSION['students'], function ($s) {
                return $s['id'] !== $_GET['delete'];
            })
        );
        header("Location: ".$_SERVER['PHP_SELF']);
        exit;
    }

    // EDIT STUDENT
    $editStudent = null;
    if (isset($_GET['edit'])) {
        foreach ($_SESSION['students'] as $s) {
            if ($s['id'] === $_GET['edit']) {
                $editStudent = $s;
                break;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Student Management</title>
    <style>
        * { font-family: Arial, sans-serif; margin: 0; padding: 0; box-sizing: border-box; }
        body { padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 5px; }
        h2, h3 { margin-bottom: 15px; color: #333; }
        form { margin-bottom: 20px; padding: 15px; background: #f9f9f9; border-radius: 5px; }
        input[type="text"], input[type="email"], input[type="password"] {
            padding: 8px; margin: 5px 0; width: 200px; border: 1px solid #ddd; border-radius: 3px;
        }
        button, .btn { padding: 8px 15px; background: #4CAF50; color: white; border: none; border-radius: 3px; cursor: pointer; text-decoration: none; display: inline-block; }
        button:hover, .btn:hover { background: #45a049; }
        .btn-red { background: #f44336; }
        .btn-red:hover { background: #d32f2f; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f2f2f2; }
        .auth-form { max-width: 300px; margin: 50px auto; }
        .msg { padding: 10px; margin: 10px 0; background: #dff0d8; color: #3c763d; border-radius: 3px; }
    </style>
</head>
<body>
    <div class="container">
        <?php if (!isset($_SESSION['logged_in'])): ?>
            <!-- LOGIN FORM -->
            <div class="auth-form">
                <h2>Login</h2>
                <form method="POST">
                    <input type="email" name="email" placeholder="Email" required><br>
                    <input type="password" name="password" placeholder="Password" required><br>
                    <button type="submit" name="login">Login</button>
                    <button type="submit" name="signup" style="background: #2196F3;">Sign Up</button>
                
        <?php else: ?>
            <!-- LOGGED IN CONTENT -->
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_email']); ?> 
                <a href="?logout" class="btn btn-red" style="float:right;">Logout</a>
            </h2>
            
            <!-- STUDENT FORM -->
            <h3><?php echo isset($editStudent) ? 'Edit Student' : 'Add Student'; ?></h3>
            <form method="POST">
                <input type="text" name="name" placeholder="Name" 
                    value="<?php echo isset($editStudent) ? htmlspecialchars($editStudent['name']) : ''; ?>" required>
                <input type="text" name="course" placeholder="Course" 
                    value="<?php echo isset($editStudent) ? htmlspecialchars($editStudent['course']) : ''; ?>" required>
                <?php if (isset($editStudent)): ?>
                    <input type="hidden" name="id" value="<?php echo $editStudent['id']; ?>">
                    <button type="submit" name="update">Update</button>
                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-red">Cancel</a>
                <?php else: ?>
                    <button type="submit" name="add">Add Student</button>
                <?php endif; ?>
            </form>
            
            <!-- STUDENTS LIST -->
            <?php if (!empty($_SESSION['students'])): ?>
                <h3>Students List</h3>
                <table>
                    <tr>
                        <th>Name</th>
                        <th>Course</th>
                        <th>Actions</th>
                    </tr>
                    <?php foreach ($_SESSION['students'] as $student): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student['name']); ?></td>
                            <td><?php echo htmlspecialchars($student['course']); ?></td>
                            <td>
                                <a href="?edit=<?php echo $student['id']; ?>" class="btn">Edit</a>
                                <a href="?delete=<?php echo $student['id']; ?>" class="btn btn-red" onclick="return confirm('Delete this student?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php else: ?>
                <p style="color:#666; margin-top:15px;">No students added yet.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>
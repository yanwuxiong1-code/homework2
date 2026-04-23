<?php
// 开启会话，用于保持登录状态（满足关闭网页重开仍可登录）
session_start();

// 数据库配置（完全匹配你提供的MySQL环境）
$host = 'localhost';
$port = 3306;
$dbname = 'school';
$username = 'root';
$password = ''; // 若你设置了MySQL密码，在此填写

// 全局消息变量
$message = '';
$messageType = '';

try {
    // 1. 连接数据库（PDO方式，更安全稳定）
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 2. 注销登录逻辑
    if (isset($_GET['logout'])) {
        session_destroy();
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    // 3. 注册处理（向student表插入数据）
    if (isset($_POST['register'])) {
        $id = trim($_POST['id']);
        $realname = trim($_POST['realname']);
        $gender = trim($_POST['gender']);

        // 非空校验
        if (empty($id) || empty($realname) || empty($gender)) {
            $message = 'ID、姓名、性别均不能为空！';
            $messageType = 'error';
        } else {
            // 检查ID是否已存在（避免重复注册）
            $stmt = $pdo->prepare("SELECT id FROM student WHERE id = ?");
            $stmt->execute([$id]);
            if ($stmt->fetch()) {
                $message = '该ID已存在，请更换ID！';
                $messageType = 'error';
            } else {
                // 插入新学生数据
                $stmt = $pdo->prepare("INSERT INTO student (id, realname, gender) VALUES (?, ?, ?)");
                $stmt->execute([$id, $realname, $gender]);
                $message = '注册成功！请使用ID、姓名、性别登录。';
                $messageType = 'success';
            }
        }
    }

    // 4. 登录处理（验证id+realname+gender三字段）
    if (isset($_POST['login'])) {
        $id = trim($_POST['id']);
        $realname = trim($_POST['realname']);
        $gender = trim($_POST['gender']);

        // 非空校验
        if (empty($id) || empty($realname) || empty($gender)) {
            $message = '请填写完整的ID、姓名、性别！';
            $messageType = 'error';
        } else {
            // 精准匹配三字段，确保身份唯一
            $stmt = $pdo->prepare("SELECT id, realname, gender FROM student WHERE id = ? AND realname = ? AND gender = ?");
            $stmt->execute([$id, $realname, $gender]);
            $userData = $stmt->fetch();

            if ($userData) {
                // 登录成功，将用户信息存入Session（实现持久化登录）
                $_SESSION['user_id'] = $userData['id'];
                $_SESSION['realname'] = $userData['realname'];
                $_SESSION['gender'] = $userData['gender'];
                $message = '登录成功！欢迎 ' . $userData['realname'];
                $messageType = 'success';
            } else {
                $message = 'ID、姓名、性别匹配错误，请重试！';
                $messageType = 'error';
            }
        }
    }

    // 5. 查询所有学生数据（用于网页展示）
    $stmt = $pdo->query("SELECT * FROM student ORDER BY id");
    $studentList = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $message = '数据库操作失败：' . $e->getMessage();
    $messageType = 'error';
    $studentList = [];
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>学生信息管理系统</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }

        /* 顶部导航栏 */
        .header {
            background: #f8f9fa;
            padding: 20px 40px;
            border-bottom: 2px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: #333;
            font-size: 24px;
        }

        .logout-btn {
            padding: 10px 20px;
            background: #dc3545;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: background 0.3s;
        }

        .logout-btn:hover {
            background: #c82333;
        }

        /* 消息提示 */
        .message {
            padding: 15px 40px;
            text-align: center;
            font-weight: 500;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border-bottom: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border-bottom: 1px solid #f5c6cb;
        }

        /* 未登录状态：登录/注册表单 */
        .auth-container {
            display: flex;
            padding: 40px;
            gap: 40px;
        }

        .auth-form {
            flex: 1;
            padding: 30px;
            background: #f8f9fa;
            border-radius: 15px;
        }

        .auth-form h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
        }

        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }

        .input-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }

        .input-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        button[type="submit"] {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }

        button[type="submit"]:hover {
            transform: translateY(-2px);
        }

        /* 已登录状态：数据展示 */
        .data-container {
            padding: 40px;
        }

        .welcome-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .welcome-card h2 {
            margin-bottom: 10px;
        }

        .student-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .student-table th {
            background: #667eea;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }

        .student-table td {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
        }

        .student-table tr:hover {
            background: #f8f9fa;
        }

        .demo-note {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 30px;
            color: #666;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- 顶部导航 -->
        <div class="header">
            <h1>📚 学生信息管理系统</h1>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="?logout=1" class="logout-btn">🚪 退出登录</a>
            <?php endif; ?>
        </div>

        <!-- 消息提示 -->
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (!isset($_SESSION['user_id'])): ?>
            <!-- 未登录：显示登录/注册表单 -->
            <div class="auth-container">
                <!-- 登录表单 -->
                <div class="auth-form">
                    <h2>🔐 学生登录</h2>
                    <form method="POST">
                        <div class="input-group">
                            <label>ID</label>
                            <input type="text" name="id" placeholder="请输入你的ID" required>
                        </div>
                        <div class="input-group">
                            <label>姓名</label>
                            <input type="text" name="realname" placeholder="请输入你的姓名" required>
                        </div>
                        <div class="input-group">
                            <label>性别</label>
                            <input type="text" name="gender" placeholder="男/女" required>
                        </div>
                        <button type="submit" name="login">登录</button>
                    </form>
                </div>

                <!-- 注册表单 -->
                <div class="auth-form">
                    <h2>📝 学生注册</h2>
                    <form method="POST">
                        <div class="input-group">
                            <label>设置ID</label>
                            <input type="text" name="id" placeholder="唯一ID（如 1234）" required>
                        </div>
                        <div class="input-group">
                            <label>姓名</label>
                            <input type="text" name="realname" placeholder="你的姓名" required>
                        </div>
                        <div class="input-group">
                            <label>性别</label>
                            <input type="text" name="gender" placeholder="男/女" required>
                        </div>
                        <button type="submit" name="register">注册</button>
                    </form>
                </div>
            </div>

            <div class="demo-note" style="margin: 0 40px 40px 40px;">
                💡 提示：注册后关闭网页再重新打开，仍可使用ID、姓名、性别登录（Session持久化）。
                你可以直接使用数据库中已有的学生信息（如ID:4567，姓名:小丽，性别:女）进行登录测试。
            </div>
        <?php else: ?>
            <!-- 已登录：显示学生数据 -->
            <div class="data-container">
                <div class="welcome-card">
                    <h2>🎉 欢迎回来，<?php echo htmlspecialchars($_SESSION['realname']); ?>！</h2>
                    <p>你的ID：<?php echo htmlspecialchars($_SESSION['user_id']); ?> | 性别：<?php echo htmlspecialchars($_SESSION['gender']); ?></p>
                    <p style="margin-top: 10px;">以下是完整的学生数据集：</p>
                </div>

                <!-- 学生数据表格 -->
                <table class="student-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>姓名</th>
                            <th>性别</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($studentList as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['id']); ?></td>
                                <td><?php echo htmlspecialchars($student['realname']); ?></td>
                                <td><?php echo htmlspecialchars($student['gender']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="demo-note">
                    💡 说明：本系统基于PHP+Apache+MySQL开发，已实现：
                    <ul style="margin-top: 10px; padding-left: 20px;">
                        <li>学生数据集完整展示</li>
                        <li>基于ID/姓名/性别的注册与登录</li>
                        <li>Session持久化登录（关闭网页重开仍可登录）</li>
                        <li>数据安全校验与防重复注册</li>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
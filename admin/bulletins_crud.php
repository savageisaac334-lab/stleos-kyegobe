<?php
session_start();
require_once '../includes/db.php';

$message = '';
$msg_type = 'success';
$edit_id = null;
$category_id = 1;
$title = '';
$published_date = date('Y-m-d');
$summary = '';

$search = trim($_GET['search'] ?? '');
$filter_category = trim($_GET['filter_category'] ?? '');

$categories = $pdo->query("SELECT id, name FROM news_categories ORDER BY name ASC")->fetchAll();
$valid_cat_ids = array_map(fn($c) => (int) $c['id'], $categories);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id             = $_POST['id'] ?? '';
    $category_id    = (int) ($_POST['category_id'] ?? 0);
    $title          = trim($_POST['title'] ?? '');
    $published_date = trim($_POST['published_date'] ?? date('Y-m-d'));
    $summary        = trim($_POST['summary'] ?? '');

    $errors = [];

    if (!in_array($category_id, $valid_cat_ids, true)) {
        $errors[] = "Invalid category selection.";
    }
    if ($title === '') {
        $errors[] = "Bulletin title is required.";
    } elseif (strlen($title) < 3) {
        $errors[] = "Bulletin title must be at least 3 characters long.";
    }
    if ($published_date === '') {
        $errors[] = "Published date is required.";
    }
    if ($summary === '') {
        $errors[] = "Summary is required.";
    }

    if (empty($errors)) {
        if ($id !== '' && ctype_digit((string) $id)) {
            $stmt = $pdo->prepare(
                "UPDATE bulletins
                 SET category_id = ?, title = ?, summary = ?, published_date = ?
                 WHERE id = ?"
            );
            $stmt->execute([$category_id, $title, $summary, $published_date, (int) $id]);
            $message = "Bulletin updated successfully!";
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO bulletins (category_id, title, summary, published_date)
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([$category_id, $title, $summary, $published_date]);
            $message = "Bulletin added successfully!";
        }
        $title = $summary = '';
        $published_date = date('Y-m-d');
        $edit_id = null;
    } else {
        $message = implode("<br>", $errors);
        $msg_type = "error";
    }
}

if (isset($_GET['delete']) && ctype_digit((string) $_GET['delete'])) {
    $delete_id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM bulletins WHERE id = ?");
    $stmt->execute([$delete_id]);
    header("Location: bulletins_crud.php");
    exit();
}

if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM bulletins WHERE id = ?");
    $stmt->execute([$edit_id]);
    $record = $stmt->fetch();
    if ($record) {
        $category_id    = (int) $record['category_id'];
        $title          = $record['title'];
        $published_date = $record['published_date'];
        $summary        = $record['summary'];
    } else {
        $edit_id = null;
    }
}

$query = "SELECT b.id, b.category_id, b.title, b.summary, b.published_date, c.name AS category_name
          FROM bulletins b
          INNER JOIN news_categories c ON b.category_id = c.id
          WHERE 1=1";
$params = [];

if ($search !== '') {
    $query .= " AND (b.title LIKE ? OR b.summary LIKE ? OR c.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($filter_category !== '' && ctype_digit($filter_category)) {
    $query .= " AND b.category_id = ?";
    $params[] = (int) $filter_category;
}

$query .= " ORDER BY b.published_date DESC, b.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$bulletins = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>St. Leo's College Kyegobe - Bulletins CRUD</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; margin: 0; padding: 0; background: #f4f6f9; color: #2d3748; display: flex; flex-direction: column; min-height: 100vh; }

        .site-header { background: #718e3a; color: #ffffff; padding: 14px 30px; box-shadow: 0 2px 8px rgba(0,0,0,0.12); border-bottom: 4px solid #d4af37; }
        .header-inner { max-width: 950px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .brand-title { font-size: 18px; font-weight: 700; letter-spacing: 0.5px; margin: 0; color: #ffffff; }
        .brand-subtitle { font-size: 12px; color: #f7ecc6; margin-top: 2px; }
        .nav-links { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
        .nav-links a.nav-item { color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 500; transition: color 0.2s; }
        .nav-links a.nav-item:hover { color: #d4af37; }
        .nav-links a.back-home-btn { background: #d4af37; color: #1a2409; padding: 8px 16px; border-radius: 5px; text-decoration: none; font-weight: 700; font-size: 13px; transition: background 0.2s; }
        .nav-links a.back-home-btn:hover { background: #c29e2b; }

        .main-wrapper { flex: 1; padding: 30px 15px; }
        .container { max-width: 950px; margin: auto; background: white; padding: 28px; border-radius: 8px; box-shadow: 0 2px 12px rgba(0,0,0,0.08); }
        h1, h2 { color: #718e3a; margin-top: 0; }
        .page-heading { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #edf2f7; padding-bottom: 12px; margin-bottom: 20px; }
        .page-heading h2 { margin: 0; font-size: 20px; }
        .motto-tag { font-size: 12px; font-style: italic; color: #718096; }

        .msg-success { padding: 12px 15px; background: #d4edda; color: #155724; margin-bottom: 18px; border-radius: 5px; border: 1px solid #c3e6cb; font-weight: 500; }
        .msg-error { padding: 12px 15px; background: #f8d7da; color: #721c24; margin-bottom: 18px; border-radius: 5px; border: 1px solid #f5c6cb; font-weight: 500; }

        form.crud-form { margin-bottom: 30px; display: grid; gap: 15px; grid-template-columns: 1fr 1fr; background: #f8fafc; padding: 20px; border-radius: 6px; border: 1px solid #e2e8f0; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; color: #4a5568; }
        .form-group-full { grid-column: span 2; }
        input, select, textarea, button { padding: 10px 12px; border: 1px solid #cbd5e0; border-radius: 4px; font-size: 14px; width: 100%; font-family: inherit; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #718e3a; box-shadow: 0 0 0 2px rgba(113, 142, 58, 0.15); }
        .form-actions { grid-column: span 2; display: flex; gap: 10px; align-items: center; }
        .crud-form button { background: #718e3a; color: white; border: none; cursor: pointer; font-weight: bold; font-size: 14px; transition: background 0.2s; }
        .crud-form button:hover { background: #5c742f; }
        .cancel-edit-btn { padding: 10px 18px; background: #718096; color: white; text-decoration: none; border-radius: 4px; font-size: 14px; font-weight: bold; white-space: nowrap; }
        .cancel-edit-btn:hover { background: #4a5568; }

        .section-header { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
        .section-header h2 { margin: 0; font-size: 19px; }
        .count-badge { background: #eef4e4; color: #718e3a; border: 1px solid #c5d6a4; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 700; }

        .filter-box { display: flex; gap: 10px; margin-bottom: 18px; background: #edf2f7; padding: 12px; border-radius: 6px; align-items: center; flex-wrap: wrap; }
        .filter-box input { flex: 2; min-width: 200px; }
        .filter-box select { flex: 1; min-width: 150px; }
        .filter-box button { width: auto; padding: 10px 18px; background: #5c742f; color: white; border: none; cursor: pointer; font-weight: 600; }
        .filter-box button:hover { background: #475a24; }
        .filter-box a.reset-btn { padding: 10px 15px; background: #718096; color: white; text-decoration: none; border-radius: 4px; font-size: 14px; }

        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 5px; }
        th, td { border: 1px solid #e2e8f0; padding: 11px 12px; text-align: left; font-size: 14px; }
        th { background: #718e3a; color: white; font-weight: 600; }
        tbody tr:nth-child(even) { background: #f9fbf7; }
        tbody tr:hover { background: #f1f6e8; }
        a.action-btn { display: inline-block; padding: 5px 11px; text-decoration: none; border-radius: 4px; font-size: 12px; font-weight: 600; }
        .edit-btn { background: #d4af37; color: #1a2409; margin-right: 5px; }
        .edit-btn:hover { background: #c29e2b; }
        .delete-btn { background: #e53e3e; color: white; }
        .delete-btn:hover { background: #c53030; }
    </style>
</head>
<body>

<header class="site-header">
    <div class="header-inner">
        <div>
            <div class="brand-title">ST. LEO'S COLLEGE KYEGOBE</div>
            <div class="brand-subtitle">Bulletins &amp; Announcements Management</div>
        </div>
        <nav class="nav-links">
            <a href="/stleos-kyegobe/about.php" class="nav-item">About Us</a>
            <a href="/stleos-kyegobe/services.php" class="nav-item">Services</a>
            <a href="/stleos-kyegobe/gallery.php" class="nav-item">Gallery</a>
            <a href="/stleos-kyegobe/news.php" class="nav-item">News &amp; Updates</a>
            <a href="/stleos-kyegobe/contact.php" class="nav-item">Contact Us</a>
            <a href="/stleos-kyegobe/admin/bulletins_crud.php" class="nav-item">Bulletins CRUD</a>
            <a href="/stleos-kyegobe/index.php" class="back-home-btn">&larr; Back to Main Website</a>
        </nav>
    </div>
</header>

<div class="main-wrapper">
    <div class="container">
        <div class="page-heading">
            <h2>School Bulletins Management (CRUD Module)</h2>
            <span class="motto-tag">Strive for Excellence</span>
        </div>

        <?php if ($message !== ''): ?>
            <div class="<?= $msg_type === 'error' ? 'msg-error' : 'msg-success' ?>">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <form action="bulletins_crud.php" method="POST" class="crud-form">
            <input type="hidden" name="id" value="<?= htmlspecialchars((string) ($edit_id ?? ''), ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label for="category_id">Category:</label>
                <select id="category_id" name="category_id" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= ((int) $cat['id'] === $category_id) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="published_date">Published Date:</label>
                <input type="date" id="published_date" name="published_date" value="<?= htmlspecialchars($published_date, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="form-group form-group-full">
                <label for="title">Bulletin Title:</label>
                <input type="text" id="title" name="title" placeholder="e.g., Term Three UNEB Briefing" value="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="form-group form-group-full">
                <label for="summary">Summary:</label>
                <textarea id="summary" name="summary" rows="3" placeholder="Write a concise update for students, staff, and parents..." required><?= htmlspecialchars($summary, ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit"><?= $edit_id ? 'Update Bulletin' : 'Add Bulletin' ?></button>
                <?php if ($edit_id): ?>
                    <a href="bulletins_crud.php" class="cancel-edit-btn">Cancel Edit</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="section-header">
            <h2>Published Bulletins</h2>
            <span class="count-badge">Total: <?= count($bulletins) ?></span>
        </div>

        <form action="bulletins_crud.php" method="GET" class="filter-box">
            <input type="text" name="search" placeholder="Search by title, summary, or category..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">

            <select name="filter_category">
                <option value="">-- All Categories --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= ($filter_category === (string) $cat['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Search</button>

            <?php if ($search !== '' || $filter_category !== ''): ?>
                <a href="bulletins_crud.php" class="reset-btn">Reset</a>
            <?php endif; ?>
        </form>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Category</th>
                        <th>Title</th>
                        <th>Date</th>
                        <th>Summary</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($bulletins) > 0): ?>
                        <?php foreach ($bulletins as $row): ?>
                            <tr>
                                <td><?= (int) $row['id'] ?></td>
                                <td><?= htmlspecialchars($row['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($row['published_date'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($row['summary'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <a href="bulletins_crud.php?edit=<?= (int) $row['id'] ?>" class="action-btn edit-btn">Edit</a>
                                    <a href="bulletins_crud.php?delete=<?= (int) $row['id'] ?>" class="action-btn delete-btn" onclick="return confirm('Are you sure you want to delete this bulletin?')">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #718096; padding: 20px;">No bulletins found matching your criteria.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>
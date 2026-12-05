<?php
/**
 * Glowwell.com — Navigation Menu Manager
 */
require_once __DIR__ . '/includes/admin-header.php';

$success = '';
$error = '';

// Handle edits populating variables
$edit_id = (int)($_GET['edit_id'] ?? 0);
$is_edit = ($edit_id > 0);

$label = '';
$link_type = 'custom';
$page_id = null;
$custom_url = '';
$parent_id = 0;
$sort_order = 0;
$menu_group = 'header';

try {
    $db = DB::connect();

    // Fetch drop-down lookup choices
    $pages_list = $db->query("SELECT id, title FROM pages WHERE status='published' ORDER BY title ASC")->fetchAll();
    $practices_list = $db->query("SELECT id, title FROM practices WHERE status='published' ORDER BY title ASC")->fetchAll();
    $industries_list = $db->query("SELECT id, title FROM industries WHERE status='published' ORDER BY title ASC")->fetchAll();
    $news_list = $db->query("SELECT id, title FROM news WHERE status='published' ORDER BY title ASC")->fetchAll();

    // Fetch potential parent items (top-level only, parent_id = 0)
    $parents_list = $db->query("SELECT id, label, menu_group FROM menu_items WHERE parent_id = 0 ORDER BY menu_group ASC, sort_order ASC")->fetchAll();
} catch (PDOException $e) {
    $pages_list = $practices_list = $industries_list = $news_list = $parents_list = [];
}

// Fetch record if editing
if ($is_edit) {
    try {
        $stmtEdit = $db->prepare("SELECT * FROM menu_items WHERE id = ? LIMIT 1");
        $stmtEdit->execute([$edit_id]);
        $rec = $stmtEdit->fetch();
        if ($rec) {
            $label = $rec['label'];
            $link_type = $rec['link_type'];
            $page_id = $rec['page_id'];
            $custom_url = $rec['custom_url'];
            $parent_id = (int)$rec['parent_id'];
            $sort_order = (int)$rec['sort_order'];
            $menu_group = $rec['menu_group'];
        } else {
            $is_edit = false;
        }
    } catch (PDOException $e) {
        $error = "Error fetching menu item: " . $e->getMessage();
    }
}

// ==========================================
// HANDLE ACTIONS (Save / Delete)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "Security token mismatch.";
    } else {
        $label = trim($_POST['label'] ?? '');
        $link_type = $_POST['link_type'] ?? 'custom';
        $menu_group = $_POST['menu_group'] ?? 'header';
        $parent_id = (int)($_POST['parent_id'] ?? 0);
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        
        // Target resolving
        $target_id = null;
        $custom_url = '';
        if ($link_type === 'custom') {
            $custom_url = trim($_POST['custom_url'] ?? '');
        } else {
            // Retrieve target based on link type
            $target_id = (int)($_POST['target_id_' . $link_type] ?? 0);
        }

        if (empty($label)) {
            $error = "Menu label is required.";
        } else {
            try {
                if ($is_edit) {
                    $stmtSave = $db->prepare("
                        UPDATE menu_items 
                        SET label = ?, link_type = ?, page_id = ?, custom_url = ?, parent_id = ?, sort_order = ?, menu_group = ? 
                        WHERE id = ?
                    ");
                    $stmtSave->execute([$label, $link_type, $target_id ?: null, $custom_url, $parent_id, $sort_order, $menu_group, $edit_id]);
                    $success = "Menu item updated successfully.";
                } else {
                    $stmtSave = $db->prepare("
                        INSERT INTO menu_items (label, link_type, page_id, custom_url, parent_id, sort_order, menu_group) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmtSave->execute([$label, $link_type, $target_id ?: null, $custom_url, $parent_id, $sort_order, $menu_group]);
                    $success = "Menu item added successfully.";
                }

                // Reset variables
                header("Location: menus.php");
                exit;
            } catch (PDOException $e) {
                $error = "Error saving menu item: " . $e->getMessage();
            }
        }
    }
}

// Handle Delete Action
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $del_id = (int)($_GET['id'] ?? 0);
    $token = $_GET['csrf_token'] ?? '';
    
    if (!verify_csrf_token($token)) {
        $error = "Security validation failed.";
    } else {
        try {
            // Delete menu item (cascading children check: reset children to parent_id = 0)
            $stmtReset = $db->prepare("UPDATE menu_items SET parent_id = 0 WHERE parent_id = ?");
            $stmtReset->execute([$del_id]);

            $stmtDel = $db->prepare("DELETE FROM menu_items WHERE id = ?");
            $stmtDel->execute([$del_id]);
            $success = "Menu item deleted successfully.";
        } catch (PDOException $e) {
            $error = "Database delete error: " . $e->getMessage();
        }
    }
}

// Fetch all menu items
try {
    $menu_items = $db->query("SELECT * FROM menu_items ORDER BY menu_group ASC, parent_id ASC, sort_order ASC, label ASC")->fetchAll();
    
    // Sort items into Header and Footer hierarchical buckets
    $header_tree = [];
    $footer_tree = [];
    $lookup = [];

    foreach ($menu_items as $item) {
        $item['children'] = [];
        $lookup[$item['id']] = $item;
    }

    foreach ($lookup as $id => &$item) {
        if ($item['parent_id'] == 0) {
            if ($item['menu_group'] === 'header') {
                $header_tree[$id] = &$item;
            } else {
                $footer_tree[$id] = &$item;
            }
        } else {
            if (isset($lookup[$item['parent_id']])) {
                $lookup[$item['parent_id']]['children'][] = &$item;
            }
        }
    }
    unset($item);
} catch (PDOException $e) {
    $header_tree = $footer_tree = [];
    $error = "Failed to load menus: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Menu Manager</h1>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Left column: Add/Edit Form -->
    <div class="col-lg-5">
        <div class="card card-custom p-4">
            <h5 class="fw-bold mb-3 text-primary"><?= $is_edit ? 'Edit Menu Item' : 'Add New Menu Item' ?></h5>
            
            <form action="menus.php<?= $is_edit ? '?edit_id=' . $edit_id : '' ?>" method="POST">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Navigation Label *</label>
                    <input type="text" name="label" class="form-control" value="<?= e($label) ?>" required placeholder="e.g. Services">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Menu Group</label>
                    <select name="menu_group" class="form-select">
                        <option value="header" <?= $menu_group === 'header' ? 'selected' : '' ?>>Header Navigation</option>
                        <option value="footer" <?= $menu_group === 'footer' ? 'selected' : '' ?>>Footer Quick Links</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Destination Type</label>
                    <select name="link_type" id="link-type-select" class="form-select" onchange="toggleLinkInputs()">
                        <option value="custom" <?= $link_type === 'custom' ? 'selected' : '' ?>>Custom Link / URL</option>
                        <option value="page" <?= $link_type === 'page' ? 'selected' : '' ?>>Static Page</option>
                        <option value="practice" <?= $link_type === 'practice' ? 'selected' : '' ?>>Practice Area</option>
                        <option value="industry" <?= $link_type === 'industry' ? 'selected' : '' ?>>Industry sector</option>
                        <option value="news" <?= $link_type === 'news' ? 'selected' : '' ?>>News article</option>
                    </select>
                </div>

                <!-- Input widgets display conditionally based on type -->
                <div class="mb-3 link-target-input" id="target-custom">
                    <label class="form-label fw-semibold">Custom URL</label>
                    <input type="text" name="custom_url" class="form-control" value="<?= e($custom_url) ?>" placeholder="e.g. index.php or https://...">
                </div>

                <div class="mb-3 d-none link-target-input" id="target-page">
                    <label class="form-label fw-semibold">Select Static Page</label>
                    <select name="target_id_page" class="form-select">
                        <?php foreach ($pages_list as $pl): ?>
                            <option value="<?= $pl['id'] ?>" <?= $page_id == $pl['id'] ? 'selected' : '' ?>><?= e($pl['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3 d-none link-target-input" id="target-practice">
                    <label class="form-label fw-semibold">Select Practice Area</label>
                    <select name="target_id_practice" class="form-select">
                        <?php foreach ($practices_list as $pl): ?>
                            <option value="<?= $pl['id'] ?>" <?= $page_id == $pl['id'] ? 'selected' : '' ?>><?= e($pl['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3 d-none link-target-input" id="target-industry">
                    <label class="form-label fw-semibold">Select Industry Sector</label>
                    <select name="target_id_industry" class="form-select">
                        <?php foreach ($industries_list as $pl): ?>
                            <option value="<?= $pl['id'] ?>" <?= $page_id == $pl['id'] ? 'selected' : '' ?>><?= e($pl['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3 d-none link-target-input" id="target-news">
                    <label class="form-label fw-semibold">Select News Article</label>
                    <select name="target_id_news" class="form-select">
                        <?php foreach ($news_list as $pl): ?>
                            <option value="<?= $pl['id'] ?>" <?= $page_id == $pl['id'] ? 'selected' : '' ?>><?= e($pl['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Parent Navigation (Optional dropdown nesting)</label>
                    <select name="parent_id" class="form-select">
                        <option value="0">-- None (Top Level) --</option>
                        <?php foreach ($parents_list as $pl): ?>
                            <option value="<?= $pl['id'] ?>" <?= $parent_id === (int)$pl['id'] ? 'selected' : '' ?>>
                                <?= e($pl['label']) ?> (<?= e(ucfirst($pl['menu_group'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Sort Order Weight</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= $sort_order ?>">
                </div>

                <div class="d-flex justify-content-end">
                    <?php if ($is_edit): ?>
                        <a href="menus.php" class="btn btn-sm btn-outline-secondary me-2">Cancel</a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-sm btn-primary"><?= $is_edit ? 'Update Menu Item' : 'Add Menu Item' ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Column: Navigation Trees list -->
    <div class="col-lg-7">
        <!-- 1. Header Navigation Tree -->
        <div class="card card-custom p-4 mb-4">
            <h5 class="fw-bold mb-3 text-primary"><i class="fa-solid fa-list-check me-2"></i>Header Menu Tree</h5>
            
            <?php if (!empty($header_tree)): ?>
                <ul class="list-group">
                    <?php foreach ($header_tree as $h_item): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center bg-light">
                            <div>
                                <i class="fa-solid fa-folder me-2 text-warning"></i><strong><?= e($h_item['label']) ?></strong>
                                <span class="text-muted ms-2 fs-8">(Sort: <?= $h_item['sort_order'] ?>, Type: <?= $h_item['link_type'] ?>)</span>
                            </div>
                            <div>
                                <a href="menus.php?edit_id=<?= $h_item['id'] ?>" class="btn btn-sm btn-link py-0"><i class="fa-solid fa-pen"></i></a>
                                <a href="menus.php?action=delete&id=<?= $h_item['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" class="btn btn-sm btn-link text-danger py-0" onclick="return confirm('Delete this menu item?')"><i class="fa-solid fa-trash"></i></a>
                            </div>
                        </li>
                        <!-- Child links loop -->
                        <?php if (!empty($h_item['children'])): ?>
                            <?php foreach ($h_item['children'] as $child): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center ms-4 border-start border-3 border-accent">
                                    <div>
                                        <i class="fa-solid fa-link me-2 text-primary"></i><?= e($child['label']) ?>
                                        <span class="text-muted ms-2 fs-8">(Sort: <?= $child['sort_order'] ?>, Type: <?= $child['link_type'] ?>)</span>
                                    </div>
                                    <div>
                                        <a href="menus.php?edit_id=<?= $child['id'] ?>" class="btn btn-sm btn-link py-0"><i class="fa-solid fa-pen"></i></a>
                                        <a href="menus.php?action=delete&id=<?= $child['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" class="btn btn-sm btn-link text-danger py-0" onclick="return confirm('Delete this sub-item?')"><i class="fa-solid fa-trash"></i></a>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="text-muted font-italic text-center">Header menu tree is empty.</p>
            <?php endif; ?>
        </div>

        <!-- 2. Footer Navigation Tree -->
        <div class="card card-custom p-4">
            <h5 class="fw-bold mb-3 text-primary"><i class="fa-solid fa-list-check me-2"></i>Footer Menu Tree</h5>
            
            <?php if (!empty($footer_tree)): ?>
                <ul class="list-group">
                    <?php foreach ($footer_tree as $f_item): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center bg-light">
                            <div>
                                <i class="fa-solid fa-folder me-2 text-warning"></i><strong><?= e($f_item['label']) ?></strong>
                                <span class="text-muted ms-2 fs-8">(Sort: <?= $f_item['sort_order'] ?>, Type: <?= $f_item['link_type'] ?>)</span>
                            </div>
                            <div>
                                <a href="menus.php?edit_id=<?= $f_item['id'] ?>" class="btn btn-sm btn-link py-0"><i class="fa-solid fa-pen"></i></a>
                                <a href="menus.php?action=delete&id=<?= $f_item['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" class="btn btn-sm btn-link text-danger py-0" onclick="return confirm('Delete this menu item?')"><i class="fa-solid fa-trash"></i></a>
                            </div>
                        </li>
                        <!-- Child links loop -->
                        <?php if (!empty($f_item['children'])): ?>
                            <?php foreach ($f_item['children'] as $child): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center ms-4 border-start border-3 border-accent">
                                    <div>
                                        <i class="fa-solid fa-link me-2 text-primary"></i><?= e($child['label']) ?>
                                        <span class="text-muted ms-2 fs-8">(Sort: <?= $child['sort_order'] ?>, Type: <?= $child['link_type'] ?>)</span>
                                    </div>
                                    <div>
                                        <a href="menus.php?edit_id=<?= $child['id'] ?>" class="btn btn-sm btn-link py-0"><i class="fa-solid fa-pen"></i></a>
                                        <a href="menus.php?action=delete&id=<?= $child['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" class="btn btn-sm btn-link text-danger py-0" onclick="return confirm('Delete this sub-item?')"><i class="fa-solid fa-trash"></i></a>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="text-muted font-italic text-center">Footer menu tree is empty.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    function toggleLinkInputs() {
        const type = document.getElementById('link-type-select').value;
        // Hide all targets
        document.querySelectorAll('.link-target-input').forEach(el => {
            el.classList.add('d-none');
        });
        
        // Show selected target
        if (type === 'custom') {
            document.getElementById('target-custom').classList.remove('d-none');
        } else if (type === 'page') {
            document.getElementById('target-page').classList.remove('d-none');
        } else if (type === 'practice') {
            document.getElementById('target-practice').classList.remove('d-none');
        } else if (type === 'industry') {
            document.getElementById('target-industry').classList.remove('d-none');
        } else if (type === 'news') {
            document.getElementById('target-news').classList.remove('d-none');
        }
    }

    // Call on load to set correct fields visible
    window.addEventListener('DOMContentLoaded', () => {
        toggleLinkInputs();
    });
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

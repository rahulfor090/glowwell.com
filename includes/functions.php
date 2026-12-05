<?php
/**
 * Glowwell.com — Core Helper Functions
 */

require_once __DIR__ . '/db.php';

/**
 * Escapes HTML outputs safely.
 */
function e(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Generates an SEO friendly slug from text.
 */
function slugify(string $text): string {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    // Transliterate
    if (function_exists('iconv')) {
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    }
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'n-a' : $text;
}

/**
 * Retrieves a dynamic site setting value from settings table, caching values in memory.
 */
function get_setting(string $key, string $default = ''): string {
    static $settings = null;
    if ($settings === null) {
        $settings = [];
        try {
            $db = DB::connect();
            $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
            while ($row = $stmt->fetch()) {
                $settings[$row['setting_key']] = $row['setting_value'] ?? '';
            }
        } catch (PDOException $e) {
            // Silence if table doesn't exist yet
        }
    }
    return $settings[$key] ?? $default;
}

/**
 * Retrieves dynamic, nested menu hierarchy by group ('header' or 'footer').
 */
function get_menu(string $group = 'header'): array {
    try {
        $db = DB::connect();
        $stmt = $db->prepare("
            SELECT m.*, p.slug AS page_slug 
            FROM menu_items m 
            LEFT JOIN pages p ON m.page_id = p.id 
            WHERE m.menu_group = ? 
            ORDER BY m.parent_id ASC, m.sort_order ASC
        ");
        $stmt->execute([$group]);
        $items = $stmt->fetchAll();

        $menu = [];
        $lookup = [];

        foreach ($items as $item) {
            $item['children'] = [];
            // Build navigation URL
            if ($item['link_type'] === 'page') {
                $item['url'] = 'page.php?slug=' . ($item['page_slug'] ?? '');
            } elseif ($item['link_type'] === 'custom') {
                $item['url'] = $item['custom_url'];
            } elseif ($item['link_type'] === 'practice') {
                // Fetch dynamic practice slug
                $stmtPrac = $db->prepare("SELECT slug FROM practices WHERE id = ?");
                $stmtPrac->execute([$item['page_id']]);
                $prac = $stmtPrac->fetch();
                $item['url'] = 'practice.php?slug=' . ($prac['slug'] ?? '');
            } elseif ($item['link_type'] === 'industry') {
                // Fetch dynamic industry slug
                $stmtInd = $db->prepare("SELECT slug FROM industries WHERE id = ?");
                $stmtInd->execute([$item['page_id']]);
                $ind = $stmtInd->fetch();
                $item['url'] = 'industry.php?slug=' . ($ind['slug'] ?? '');
            } elseif ($item['link_type'] === 'news') {
                // Fetch dynamic news slug
                $stmtNews = $db->prepare("SELECT slug FROM news WHERE id = ?");
                $stmtNews->execute([$item['page_id']]);
                $nws = $stmtNews->fetch();
                $item['url'] = 'news-detail.php?slug=' . ($nws['slug'] ?? '');
            } else {
                $item['url'] = '#';
            }
            $lookup[$item['id']] = $item;
        }

        foreach ($lookup as $id => &$item) {
            if ($item['parent_id'] == 0) {
                $menu[$id] = &$item;
            } else {
                if (isset($lookup[$item['parent_id']])) {
                    $lookup[$item['parent_id']]['children'][] = &$item;
                }
            }
        }
        unset($item);
        return $menu;
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * CSRF Token helpers.
 */
function generate_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool {
    if (!$token) return false;
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(generate_csrf_token()) . '">';
}

/**
 * Sanitizes rich-text HTML using a strict whitelist.
 */
function clean_html(?string $html): string {
    if ($html === null) return '';
    $allowed = '<a><p><br><strong><em><h3><h4><h5><h6><ul><li><ol><blockquote><img><table><thead><tbody><tr><td><th><iframe><h2><h1><div><span>';
    return strip_tags($html, $allowed);
}

/**
 * Check if username has been locked out.
 */
function check_login_lockout(string $username): bool {
    try {
        $db = DB::connect();
        $stmt = $db->prepare("SELECT lockout_until FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        if ($admin && $admin['lockout_until']) {
            if (strtotime($admin['lockout_until']) > time()) {
                return true;
            }
        }
    } catch (PDOException $e) {
        // Fallback if not configured yet
    }
    return false;
}

/**
 * Records failed login attempts and applies 15 minute lockout if necessary.
 */
function record_failed_login(string $username): int {
    try {
        $db = DB::connect();
        $stmt = $db->prepare("SELECT id, login_attempts FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        if ($admin) {
            $attempts = $admin['login_attempts'] + 1;
            $lockout_until = null;
            if ($attempts >= 5) {
                $lockout_until = date('Y-m-d H:i:s', time() + (15 * 60)); // Lockout 15 minutes
            }
            $stmtUpdate = $db->prepare("UPDATE admins SET login_attempts = ?, lockout_until = ? WHERE id = ?");
            $stmtUpdate->execute([$attempts, $lockout_until, $admin['id']]);
            return 5 - $attempts;
        }
    } catch (PDOException $e) {
        // Fallback
    }
    return 5;
}

/**
 * Resets failed attempts to 0 on successful login.
 */
function reset_failed_logins(string $username): void {
    try {
        $db = DB::connect();
        $stmt = $db->prepare("UPDATE admins SET login_attempts = 0, lockout_until = NULL, last_login = NOW() WHERE username = ?");
        $stmt->execute([$username]);
    } catch (PDOException $e) {
        // Fallback
    }
}

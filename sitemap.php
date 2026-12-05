<?php
/**
 * Glowwell.com — Dynamic XML Sitemap Generator
 */
header("Content-Type: application/xml; charset=utf-8");

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <!-- Static Main Pages -->
    <url>
        <loc><?= htmlspecialchars(BASE_URL) ?>index.php</loc>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>
    <url>
        <loc><?= htmlspecialchars(BASE_URL) ?>practices.php</loc>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    <url>
        <loc><?= htmlspecialchars(BASE_URL) ?>industries.php</loc>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    <url>
        <loc><?= htmlspecialchars(BASE_URL) ?>team.php</loc>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    <url>
        <loc><?= htmlspecialchars(BASE_URL) ?>news.php</loc>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>
    <url>
        <loc><?= htmlspecialchars(BASE_URL) ?>awards.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
    <url>
        <loc><?= htmlspecialchars(BASE_URL) ?>contact.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.8</priority>
    </url>
    <url>
        <loc><?= htmlspecialchars(BASE_URL) ?>careers.php</loc>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>

    <?php
    try {
        $db = DB::connect();

        // 1. Dynamic Pages
        $stmtPages = $db->query("SELECT slug FROM pages WHERE status = 'published'");
        while ($row = $stmtPages->fetch()) {
            echo "    <url>\n";
            echo "        <loc>" . htmlspecialchars(BASE_URL . 'page.php?slug=' . $row['slug']) . "</loc>\n";
            echo "        <changefreq>monthly</changefreq>\n";
            echo "        <priority>0.7</priority>\n";
            echo "    </url>\n";
        }

        // 2. Dynamic Practices
        $stmtPracs = $db->query("SELECT slug FROM practices WHERE status = 'published'");
        while ($row = $stmtPracs->fetch()) {
            echo "    <url>\n";
            echo "        <loc>" . htmlspecialchars(BASE_URL . 'practice.php?slug=' . $row['slug']) . "</loc>\n";
            echo "        <changefreq>weekly</changefreq>\n";
            echo "        <priority>0.8</priority>\n";
            echo "    </url>\n";
        }

        // 3. Dynamic Industries
        $stmtInds = $db->query("SELECT slug FROM industries WHERE status = 'published'");
        while ($row = $stmtInds->fetch()) {
            echo "    <url>\n";
            echo "        <loc>" . htmlspecialchars(BASE_URL . 'industry.php?slug=' . $row['slug']) . "</loc>\n";
            echo "        <changefreq>weekly</changefreq>\n";
            echo "        <priority>0.7</priority>\n";
            echo "    </url>\n";
        }

        // 4. Dynamic Attorneys
        $stmtAtts = $db->query("SELECT slug FROM attorneys WHERE status = 'published'");
        while ($row = $stmtAtts->fetch()) {
            echo "    <url>\n";
            echo "        <loc>" . htmlspecialchars(BASE_URL . 'attorney.php?slug=' . $row['slug']) . "</loc>\n";
            echo "        <changefreq>weekly</changefreq>\n";
            echo "        <priority>0.8</priority>\n";
            echo "    </url>\n";
        }

        // 5. Dynamic News
        $stmtNews = $db->query("SELECT slug FROM news WHERE status = 'published'");
        while ($row = $stmtNews->fetch()) {
            echo "    <url>\n";
            echo "        <loc>" . htmlspecialchars(BASE_URL . 'news-detail.php?slug=' . $row['slug']) . "</loc>\n";
            echo "        <changefreq>monthly</changefreq>\n";
            echo "        <priority>0.6</priority>\n";
            echo "    </url>\n";
        }

    } catch (Exception $e) {
        // Suppress errors within sitemap tags
    }
    ?>
</urlset>

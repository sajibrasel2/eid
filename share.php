<?php
/**
 * share.php
 * DB-backed Open Graph generator for per-result sharing.
 *
 * Behavior:
 * - Reads `res` GET parameter (result id) and fetches `title`,
 *   `description`, `image_file` from `results` table.
 * - Generates OG meta tags (og:title, og:description, og:image, og:url).
 * - If a human visits the page it redirects to the main site (index.php).
 * - Keeps output minimal so crawlers (Facebook) can read meta tags.
 */

error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/includes/config.php';
// includes/db.php provides getPDO()
require_once __DIR__ . '/includes/db.php';

$resId = isset($_GET['res']) ? intval($_GET['res']) : null;
$debug = isset($_GET['debug']) && in_array(strtolower($_GET['debug']), ['1', 'true', 'yes'], true);

$siteUrl = rtrim(SITE_URL, '/');
$defaultImage = $siteUrl . '/assets/images/template.jpg';
$title = SITE_NAME;
$description = ($resId === null) ? 'Play the quiz and see your result!' : 'Check out my quiz result!';
$imageUrl = $defaultImage;
$resolvedFile = '';

if ($resId !== null) {
	try {
		$pdo = getPDO();
		if ($pdo) {
			$stmt = $pdo->prepare('SELECT title, description, image_file FROM results WHERE id = ? LIMIT 1');
			$stmt->execute([$resId]);
			$row = $stmt->fetch(PDO::FETCH_ASSOC);
			if ($row) {
				if (!empty($row['title'])) $title = $row['title'];
				if (!empty($row['description'])) $description = $row['description'];
				if (!empty($row['image_file'])) {
					$file = basename($row['image_file']);
					$uploadsDir = __DIR__ . '/uploads/';
					// prefer og_ prefixed image if present
					if (file_exists($uploadsDir . 'og_' . $file)) {
						$resolvedFile = 'og_' . $file;
						$imageUrl = $siteUrl . '/uploads/' . $resolvedFile;
					} elseif (file_exists($uploadsDir . $file)) {
						$resolvedFile = $file;
						$imageUrl = $siteUrl . '/uploads/' . $resolvedFile;
					}
				}
			}
		}
	} catch (Exception $e) {
		// fail silently; crawlers will get default image/title/description
		error_log('share.php DB error: ' . $e->getMessage());
	}
}

$ogUrl = $siteUrl . '/share.php' . ($resId !== null ? ('?res=' . $resId) : '');

?><!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title><?php echo htmlspecialchars($title); ?></title>

	<!-- Open Graph -->
	<meta property="og:title" content="<?php echo htmlspecialchars($title); ?>">
	<meta property="og:description" content="<?php echo htmlspecialchars($description); ?>">
	<meta property="og:type" content="website">
	<meta property="og:url" content="<?php echo htmlspecialchars($ogUrl); ?>">
	<meta property="og:image" content="<?php echo htmlspecialchars($imageUrl); ?>">
	<meta property="og:image:secure_url" content="<?php echo htmlspecialchars($imageUrl); ?>">
	<meta property="og:image:type" content="image/jpeg">
	<meta property="og:image:width" content="1200">
	<meta property="og:image:height" content="630">

	<!-- Twitter -->
	<meta name="twitter:card" content="summary_large_image">
	<meta name="twitter:title" content="<?php echo htmlspecialchars($title); ?>">
	<meta name="twitter:description" content="<?php echo htmlspecialchars($description); ?>">
	<meta name="twitter:image" content="<?php echo htmlspecialchars($imageUrl); ?>">
</head>
<body>
	<script>
		// Redirect human visitors to the main quiz page
		try {
			if (window && window.location) {
				window.location.replace('<?php echo addslashes($siteUrl); ?>');
			}
		} catch (e) {
			// ignore
		}
	</script>

	<?php if ($debug): ?>
		<div style="padding:12px;background:#fff3cd;color:#856404;border:1px solid #ffeeba;margin:16px;">
			<h3>Debug</h3>
			<pre style="white-space:pre-wrap;word-break:break-word;">
ID: <?php echo htmlspecialchars((string)$resId); ?>
Title: <?php echo htmlspecialchars($title); ?>
Description: <?php echo htmlspecialchars($description); ?>
Image file (resolved): <?php echo htmlspecialchars($resolvedFile); ?>
Image URL: <?php echo htmlspecialchars($imageUrl); ?>
OG URL: <?php echo htmlspecialchars($ogUrl); ?>
			</pre>
		</div>
	<?php endif; ?>

	<noscript>
		<p>If you are not redirected automatically, <a href="<?php echo htmlspecialchars($siteUrl); ?>">go to the quiz</a>.</p>
	</noscript>
</body>
</html>

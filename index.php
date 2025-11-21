<?php
// WeMoove Ranking - index.php
// Conexión a MySQL usando las credenciales proporcionadas
ini_set('display_errors', 1);
error_reporting(E_ALL);

function loadSimpleEnv($path)
{
	if (!is_readable($path)) {
		return;
	}
	$lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	foreach ($lines as $line) {
		if (strpos(trim($line), '#') === 0) continue;
		if (!strpos($line, '=')) continue;
		list($name, $value) = explode('=', $line, 2);
		$name = trim($name);
		$value = trim($value);
		if ((strlen($value) >= 2) && ($value[0] === '"' && $value[strlen($value)-1] === '"' || $value[0] === "'" && $value[strlen($value)-1] === "'")) {
			$value = substr($value, 1, -1);
		}
		if (getenv($name) === false) {
			putenv("{$name}={$value}");
			$_ENV[$name] = $value;
			$_SERVER[$name] = $value;
		}
	}
}

loadSimpleEnv(__DIR__ . DIRECTORY_SEPARATOR . '.env');

function env($key, $default = null)
{
	$val = getenv($key);
	if ($val === false) {
		if (isset($_ENV[$key])) return $_ENV[$key];
		return $default;
	}
	return $val;
}

function getPdo()
{
	static $pdo = null;
	if ($pdo === null) {
		$DB_HOST = env('DB_HOST', 'mysql.wemoove.app');
		$DB_PORT = env('DB_PORT', 3306);
		$DB_DATABASE = env('DB_DATABASE', 'db_wemoove');
		$DB_USERNAME = env('DB_USERNAME', 'cabonin');
		$DB_PASSWORD = env('DB_PASSWORD', 'Alvar3z3341');

		$dsn = "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_DATABASE};charset=utf8mb4";
		try {
			$pdo = new PDO($dsn, $DB_USERNAME, $DB_PASSWORD, [
				PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
				PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
			]);
		} catch (PDOException $e) {
			http_response_code(500);
			echo "<h2>Database connection error</h2><pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
			exit;
		}
	}
	return $pdo;
}

function caloriesRanking()
{
	$pdo = getPdo();
	$sql = "SELECT u.id, u.firstname, u.lastname, SUM(a.total_calories) AS calories_burned
			FROM activities a
			JOIN users u ON a.user_id = u.id
			GROUP BY a.user_id
			ORDER BY calories_burned DESC
			LIMIT 10";
	$stmt = $pdo->query($sql);
	return $stmt->fetchAll();
}

function caloriesPositionByUserId($userId)
{
	$pdo = getPdo();
	$sql = "SELECT a.user_id, SUM(a.total_calories) as calories_burned
			FROM activities a
			GROUP BY a.user_id
			ORDER BY calories_burned DESC";
	$stmt = $pdo->query($sql);
	$users = $stmt->fetchAll();

	$rank = 0;
	$lastCalories = null;
	$currentRank = 0;
	foreach ($users as $index => $user) {
		if ($lastCalories !== (float)$user['calories_burned']) {
			$currentRank = $index + 1;
			$lastCalories = (float)$user['calories_burned'];
		}
		if ((string)$user['user_id'] === (string)$userId) {
			return [
				'user_id' => $user['user_id'],
				'calories_burned' => (float)$user['calories_burned'],
				'rank' => $currentRank
			];
		}
	}
	return null;
}

$top = [];
try {
	$top = caloriesRanking();
} catch (Exception $e) {
	$top = [];
}

$requestedUser = isset($_GET['user_id']) ? $_GET['user_id'] : null;
$userInfo = null;
if ($requestedUser) {
	try {
		$userInfo = caloriesPositionByUserId($requestedUser);
	} catch (Exception $e) {
		$userInfo = null;
	}
}
?>
<!doctype html>
<html lang="es">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>WeMoove Ranking</title>
	<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
	<style>
		:root{
			--bg: #4b00d6; /* deep purple */
			--accent: #00ffb3; /* neon green */
			--accent-2: #ffd24d; /* yellowish */
			--card: rgba(255,255,255,0.03);
			--text: #ffffff;
		}
		html,body{height:100%;margin:0;font-family:'Poppins',system-ui,Arial;background:var(--bg);color:var(--text)}
		.container{max-width:1100px;margin:40px auto;padding:24px}
		header{display:flex;align-items:center;justify-content:space-between}
		.logo{font-weight:800;color:var(--accent);font-size:28px}
		h1{font-size:56px;margin:30px 0 10px}
		.lead{max-width:520px;color:rgba(255,255,255,0.9);font-size:20px}
		.ranking-card{background:var(--card);padding:20px;border-radius:8px;margin-top:30px}
		table{width:100%;border-collapse:collapse;margin-top:10px;color:var(--text)}
		th,td{padding:14px 12px;text-align:left}
		thead th{font-weight:700;color:rgba(255,255,255,0.95);border-bottom:2px solid rgba(255,255,255,0.06)}
		tbody tr{border-bottom:1px solid rgba(255,255,255,0.03)}
		.rank-badge{display:inline-block;padding:6px 10px;border-radius:8px;background:var(--accent);color:#0b0b0b;font-weight:700}
		.calories{font-weight:700;color:var(--accent-2)}
		.highlight{background:linear-gradient(90deg, rgba(0,0,0,0.08), rgba(255,255,255,0.02));}
		.user-position{margin-top:18px;padding:12px;border-radius:8px;background:rgba(255,255,255,0.03)}
		.muted{color:rgba(255,255,255,0.7);font-size:14px}
		@media(max-width:700px){h1{font-size:36px}.lead{font-size:16px}}
	</style>
</head>
<body>
<div class="container">
	<header>
		<div class="logo">WeMoove</div>
		<nav class="muted">WeMoove Ranking</nav>
	</header>

	<div style="display:flex;gap:40px;flex-wrap:wrap;align-items:flex-start">
		<div style="flex:1 1 420px">
			<h1>We are not here by chance</h1>
			<p class="lead">Wemoove user ranking.</p>
		</div>
		<div style="width:320px">
			<div class="ranking-card">
				<div style="display:flex;justify-content:space-between;align-items:center">
					<div style="font-weight:700">Top 10</div>
					<div class="muted">Last view: <?php echo date('Y-m-d H:i'); ?></div>
				</div>
				<table>
					<thead>
						<tr>
							<th>#</th>
							<th>User</th>
							<th>Calories</th>
						</tr>
					</thead>
					<tbody>
					<?php if (count($top) === 0): ?>
						<tr><td colspan="3" class="muted">No data to display.</td></tr>
					<?php else: ?>
						<?php foreach ($top as $i => $row): ?>
							<?php $pos = $i + 1; ?>
							<tr <?php echo ($requestedUser && $requestedUser == $row['id']) ? 'class="highlight"' : ''; ?> >
								<td><span class="rank-badge"><?php echo $pos; ?></span></td>
								<td><?php echo htmlspecialchars(($row['firstname'] ?? '') . ' ' . ($row['lastname'] ?? '')); ?></td>
								<td class="calories"><?php echo number_format((float)$row['calories_burned'], 0, ',', '.'); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
					</tbody>
				</table>

				<?php if ($requestedUser): ?>
					<div class="user-position">
						<?php if ($userInfo): ?>
							<div><strong>Your position:</strong> <span class="rank-badge"><?php echo $userInfo['rank']; ?></span></div>
							<div class="muted">Total calories: <strong><?php echo number_format($userInfo['calories_burned'],0,',','.'); ?></strong></div>
						<?php else: ?>
							<div class="muted">The user does not appear in the general ranking or does not exist.</div>
						<?php endif; ?>
					</div>
				<?php else: ?>
					<div class="muted" style="margin-top:12px">To see your position add <code>?user_id=YOUR_ID</code> to the URL.</div>
				<?php endif; ?>

			</div>
		</div>
	</div>

	<footer style="margin-top:26px;color:rgba(255,255,255,0.6);font-size:13px">
		Wemoove ranking page.
	</footer>
</div>
</body>
</html>

<?php
// modules/analysis/api.php
require '../../core/config.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (!hasPrivilege('tile_information_analysis')) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit;
}

$action = $_GET['action'] ?? 'overview';
$date_from = trim($_GET['date_from'] ?? '');
$date_to   = trim($_GET['date_to'] ?? '');

// Build sargable date filter (index-friendly)
function buildDateFilter(string $date_from, string $date_to, string $alias = 'v'): array {
    $sql = '';
    $params = [];
    if ($date_from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from)) {
        $sql .= " AND {$alias}.visit_datetime >= ?";
        $params[] = $date_from . ' 00:00:00';
    }
    if ($date_to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to)) {
        $nextDay = date('Y-m-d', strtotime($date_to . ' +1 day'));
        $sql .= " AND {$alias}.visit_datetime < ?";
        $params[] = $nextDay . ' 00:00:00';
    }
    return [$sql, $params];
}

// Get breadcrumb trail from root (Level 1) down to $office_id (max 6 hops)
function getBreadcrumb(PDO $pdo, int $office_id): array {
    $trail = [];
    $current = $office_id;
    $seen = [];
    $stmt = $pdo->prepare("SELECT id, office_name, office_level, parent_office_id FROM provincial_offices WHERE id = ?");
    for ($i = 0; $i < 6 && $current; $i++) {
        if (isset($seen[$current])) break;
        $seen[$current] = true;
        $stmt->execute([$current]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) break;
        $trail[] = [
            'id' => (string)$row['id'],
            'office_name' => $row['office_name'],
            'office_level' => $row['office_level'],
        ];
        $current = $row['parent_office_id'] ? (int)$row['parent_office_id'] : 0;
    }
    return array_reverse($trail);
}

// Get descendant office IDs for a single root office via iterative indexed BFS (max depth 5)
function getSubtreeOfficeIds(PDO $pdo, int $root_id): array {
    $all = [$root_id];
    $frontier = [$root_id];
    for ($depth = 0; $depth < 5 && !empty($frontier); $depth++) {
        $placeholders = implode(',', array_fill(0, count($frontier), '?'));
        $stmt = $pdo->prepare("SELECT id FROM provincial_offices WHERE parent_office_id IN ($placeholders)");
        $stmt->execute($frontier);
        $next = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (empty($next)) break;
        $nextInts = array_map('intval', $next);
        $nextFiltered = array_values(array_diff($nextInts, $all));
        if (empty($nextFiltered)) break;
        $all = array_merge($all, $nextFiltered);
        $frontier = $nextFiltered;
    }
    return $all;
}

// Count direct visits grouped by office_id for a small list of office IDs
function getDirectStatsForOffices(PDO $pdo, array $officeIds, string $dateSql, array $dateParams): array {
    if (empty($officeIds)) return [];
    $placeholders = implode(',', array_fill(0, count($officeIds), '?'));
    $sql = "
        SELECT s.office_id,
               COUNT(v.visit_id) AS total,
               SUM(CASE WHEN v.status = 'pending'   THEN 1 ELSE 0 END) AS pending,
               SUM(CASE WHEN v.status = 'ongoing'   THEN 1 ELSE 0 END) AS ongoing,
               SUM(CASE WHEN v.status = 'completed' THEN 1 ELSE 0 END) AS completed
        FROM sections s
        INNER JOIN visits v ON v.section_id = s.id
        WHERE s.office_id IN ($placeholders) $dateSql
        GROUP BY s.office_id
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge($officeIds, $dateParams));
    $map = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $map[(string)$r['office_id']] = [
            'total' => (int)$r['total'],
            'pending' => (int)$r['pending'],
            'ongoing' => (int)$r['ongoing'],
            'completed' => (int)$r['completed'],
        ];
    }
    return $map;
}

// Count direct child offices for a small list of parent IDs
function getChildCounts(PDO $pdo, array $officeIds): array {
    if (empty($officeIds)) return [];
    $placeholders = implode(',', array_fill(0, count($officeIds), '?'));
    $stmt = $pdo->prepare("
        SELECT parent_office_id, COUNT(*) AS cnt
        FROM provincial_offices
        WHERE parent_office_id IN ($placeholders)
        GROUP BY parent_office_id
    ");
    $stmt->execute($officeIds);
    $map = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $map[(string)$r['parent_office_id']] = (int)$r['cnt'];
    }
    return $map;
}

try {
    [$dateSql, $dateParams] = buildDateFilter($date_from, $date_to, 'v');

    if ($action === 'overview') {
        // 1. Overall summary (single indexed scan)
        $stmtSum = $pdo->prepare("
            SELECT COUNT(v.visit_id) AS total,
                   COALESCE(SUM(CASE WHEN v.status = 'pending'   THEN 1 ELSE 0 END), 0) AS pending,
                   COALESCE(SUM(CASE WHEN v.status = 'ongoing'   THEN 1 ELSE 0 END), 0) AS ongoing,
                   COALESCE(SUM(CASE WHEN v.status = 'completed' THEN 1 ELSE 0 END), 0) AS completed
            FROM visits v
            WHERE 1=1 $dateSql
        ");
        $stmtSum->execute($dateParams);
        $summary = array_map('intval', $stmtSum->fetch(PDO::FETCH_ASSOC));

        // 2. Top 10 Institutes with the most direct visitors
        $stmtTop = $pdo->prepare("
            SELECT o.id, o.office_name, o.office_level, p.office_name AS parent_name,
                   COUNT(v.visit_id) AS total,
                   SUM(CASE WHEN v.status = 'pending'   THEN 1 ELSE 0 END) AS pending,
                   SUM(CASE WHEN v.status = 'ongoing'   THEN 1 ELSE 0 END) AS ongoing,
                   SUM(CASE WHEN v.status = 'completed' THEN 1 ELSE 0 END) AS completed
            FROM visits v
            INNER JOIN sections s ON s.id = v.section_id
            INNER JOIN provincial_offices o ON o.id = s.office_id
            LEFT JOIN provincial_offices p ON p.id = o.parent_office_id
            WHERE 1=1 $dateSql
            GROUP BY o.id, o.office_name, o.office_level, p.office_name
            ORDER BY total DESC
            LIMIT 10
        ");
        $stmtTop->execute($dateParams);
        $top10 = [];
        foreach ($stmtTop->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $top10[] = [
                'id' => (string)$r['id'],
                'office_name' => $r['office_name'],
                'office_level' => $r['office_level'],
                'parent_name' => $r['parent_name'],
                'total' => (int)$r['total'],
                'pending' => (int)$r['pending'],
                'ongoing' => (int)$r['ongoing'],
                'completed' => (int)$r['completed'],
            ];
        }

        // 3. Level 1 Institutes (only Level 1 rows — fast via idx_office_level_parent)
        $l1Rows = $pdo->query("
            SELECT id, office_name, office_level
            FROM provincial_offices
            WHERE office_level = 'Level 1' OR parent_office_id IS NULL
            ORDER BY office_name
        ")->fetchAll(PDO::FETCH_ASSOC);

        $l1Ids = array_map(fn($r) => (int)$r['id'], $l1Rows);
        $l1DirectStats = getDirectStatsForOffices($pdo, $l1Ids, $dateSql, $dateParams);
        $l1ChildCounts = getChildCounts($pdo, $l1Ids);

        // Compute subtree totals for Level 1 cards (there are only ~10 Level 1 institutes, so this is tiny & super fast)
        $level1 = [];
        foreach ($l1Rows as $r) {
            $oid = (int)$r['id'];
            $subtreeIds = getSubtreeOfficeIds($pdo, $oid);
            $direct = $l1DirectStats[(string)$oid] ?? ['total' => 0, 'pending' => 0, 'ongoing' => 0, 'completed' => 0];
            $subtree = $direct;
            if (count($subtreeIds) > 1) {
                $placeholders = implode(',', array_fill(0, count($subtreeIds), '?'));
                $stSub = $pdo->prepare("
                    SELECT COUNT(v.visit_id) AS total,
                           COALESCE(SUM(CASE WHEN v.status = 'pending'   THEN 1 ELSE 0 END), 0) AS pending,
                           COALESCE(SUM(CASE WHEN v.status = 'ongoing'   THEN 1 ELSE 0 END), 0) AS ongoing,
                           COALESCE(SUM(CASE WHEN v.status = 'completed' THEN 1 ELSE 0 END), 0) AS completed
                    FROM sections s
                    INNER JOIN visits v ON v.section_id = s.id
                    WHERE s.office_id IN ($placeholders) $dateSql
                ");
                $stSub->execute(array_merge($subtreeIds, $dateParams));
                $subtree = array_map('intval', $stSub->fetch(PDO::FETCH_ASSOC));
            }
            $level1[] = [
                'id' => (string)$oid,
                'office_name' => $r['office_name'],
                'office_level' => $r['office_level'],
                'child_count' => $l1ChildCounts[(string)$oid] ?? 0,
                'direct' => $direct,
                'subtree' => $subtree,
            ];
        }

        // Sort Level 1 by subtree total desc, then name
        usort($level1, function ($a, $b) {
            if ($b['subtree']['total'] !== $a['subtree']['total']) {
                return $b['subtree']['total'] <=> $a['subtree']['total'];
            }
            return strcmp($a['office_name'], $b['office_name']);
        });

        echo json_encode([
            'summary' => $summary,
            'top10' => $top10,
            'level1' => $level1,
            'date_from' => $date_from,
            'date_to' => $date_to,
        ]);
        exit;
    }

    if ($action === 'institute') {
        $office_id = isset($_GET['office_id']) ? (int)$_GET['office_id'] : 0;
        $scope = ($_GET['scope'] ?? 'subtree') === 'direct' ? 'direct' : 'subtree';
        $child_page = max(1, (int)($_GET['child_page'] ?? 1));
        $child_limit = 20;
        $child_offset = ($child_page - 1) * $child_limit;
        $child_search = trim($_GET['child_search'] ?? '');

        if ($office_id <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid office ID']);
            exit;
        }

        $stmtOffice = $pdo->prepare("SELECT id, office_name, office_level, parent_office_id FROM provincial_offices WHERE id = ?");
        $stmtOffice->execute([$office_id]);
        $office = $stmtOffice->fetch(PDO::FETCH_ASSOC);
        if (!$office) {
            http_response_code(404);
            echo json_encode(['error' => 'Institute not found']);
            exit;
        }

        $breadcrumb = getBreadcrumb($pdo, $office_id);
        $subtreeIds = getSubtreeOfficeIds($pdo, $office_id);
        $targetIds = ($scope === 'subtree') ? $subtreeIds : [$office_id];
        $ph = implode(',', array_fill(0, count($targetIds), '?'));
        $baseParams = array_merge($targetIds, $dateParams);

        // 1. Summary stats (pending / ongoing / completed)
        $stmtSummary = $pdo->prepare("
            SELECT COUNT(v.visit_id) AS total,
                   COALESCE(SUM(CASE WHEN v.status = 'pending'   THEN 1 ELSE 0 END), 0) AS pending,
                   COALESCE(SUM(CASE WHEN v.status = 'ongoing'   THEN 1 ELSE 0 END), 0) AS ongoing,
                   COALESCE(SUM(CASE WHEN v.status = 'completed' THEN 1 ELSE 0 END), 0) AS completed
            FROM sections s
            INNER JOIN visits v ON v.section_id = s.id
            WHERE s.office_id IN ($ph) $dateSql
        ");
        $stmtSummary->execute($baseParams);
        $stats = array_map('intval', $stmtSummary->fetch(PDO::FETCH_ASSOC));

        // 2. Direct-only count (so user knows difference when viewing a parent)
        $directStats = $stats;
        if ($scope === 'subtree' && count($subtreeIds) > 1) {
            $dMap = getDirectStatsForOffices($pdo, [$office_id], $dateSql, $dateParams);
            $directStats = $dMap[(string)$office_id] ?? ['total' => 0, 'pending' => 0, 'ongoing' => 0, 'completed' => 0];
        }

        // 3. Section breakdown (limit 50 to protect UI on huge parents)
        $stmtSec = $pdo->prepare("
            SELECT s.id, s.section_name, o.office_name,
                   COUNT(v.visit_id) AS total,
                   SUM(CASE WHEN v.status = 'pending'   THEN 1 ELSE 0 END) AS pending,
                   SUM(CASE WHEN v.status = 'ongoing'   THEN 1 ELSE 0 END) AS ongoing,
                   SUM(CASE WHEN v.status = 'completed' THEN 1 ELSE 0 END) AS completed
            FROM sections s
            INNER JOIN visits v ON v.section_id = s.id
            LEFT JOIN provincial_offices o ON o.id = s.office_id
            WHERE s.office_id IN ($ph) $dateSql
            GROUP BY s.id, s.section_name, o.office_name
            ORDER BY total DESC
            LIMIT 50
        ");
        $stmtSec->execute($baseParams);
        $sections = array_map(fn($r) => [
            'id' => (int)$r['id'],
            'section_name' => $r['section_name'],
            'office_name' => $r['office_name'],
            'total' => (int)$r['total'],
            'pending' => (int)$r['pending'],
            'ongoing' => (int)$r['ongoing'],
            'completed' => (int)$r['completed'],
        ], $stmtSec->fetchAll(PDO::FETCH_ASSOC));

        // 4. Reason breakdown (top 20)
        $stmtReas = $pdo->prepare("
            SELECT COALESCE(NULLIF(TRIM(v.reason), ''), 'Not specified') AS reason_label,
                   COUNT(v.visit_id) AS total,
                   SUM(CASE WHEN v.status = 'pending'   THEN 1 ELSE 0 END) AS pending,
                   SUM(CASE WHEN v.status = 'ongoing'   THEN 1 ELSE 0 END) AS ongoing,
                   SUM(CASE WHEN v.status = 'completed' THEN 1 ELSE 0 END) AS completed
            FROM sections s
            INNER JOIN visits v ON v.section_id = s.id
            WHERE s.office_id IN ($ph) $dateSql
            GROUP BY reason_label
            ORDER BY total DESC
            LIMIT 20
        ");
        $stmtReas->execute($baseParams);
        $reasons = array_map(fn($r) => [
            'reason' => $r['reason_label'],
            'total' => (int)$r['total'],
            'pending' => (int)$r['pending'],
            'ongoing' => (int)$r['ongoing'],
            'completed' => (int)$r['completed'],
        ], $stmtReas->fetchAll(PDO::FETCH_ASSOC));

        // 5. Subject Officer breakdown (top 25)
        $stmtOff = $pdo->prepare("
            SELECT COALESCE(off.name, 'Unassigned') AS officer_name,
                   COALESCE(s.section_name, '-') AS section_name,
                   COUNT(v.visit_id) AS total,
                   SUM(CASE WHEN v.status = 'pending'   THEN 1 ELSE 0 END) AS pending,
                   SUM(CASE WHEN v.status = 'ongoing'   THEN 1 ELSE 0 END) AS ongoing,
                   SUM(CASE WHEN v.status = 'completed' THEN 1 ELSE 0 END) AS completed
            FROM sections s
            INNER JOIN visits v ON v.section_id = s.id
            LEFT JOIN officers off ON off.id = v.officer_id
            WHERE s.office_id IN ($ph) $dateSql
            GROUP BY v.officer_id, officer_name, s.section_name
            ORDER BY total DESC
            LIMIT 25
        ");
        $stmtOff->execute($baseParams);
        $officers = array_map(fn($r) => [
            'officer_name' => $r['officer_name'],
            'section_name' => $r['section_name'],
            'total' => (int)$r['total'],
            'pending' => (int)$r['pending'],
            'ongoing' => (int)$r['ongoing'],
            'completed' => (int)$r['completed'],
        ], $stmtOff->fetchAll(PDO::FETCH_ASSOC));

        // 6. Paginated direct Child Institutes (lazy-loaded: only current page!)
        $childWhere = "WHERE parent_office_id = ?";
        $childParams = [$office_id];
        if ($child_search !== '') {
            $childWhere .= " AND office_name LIKE ?";
            $childParams[] = '%' . $child_search . '%';
        }

        $stmtChildCount = $pdo->prepare("SELECT COUNT(*) FROM provincial_offices $childWhere");
        $stmtChildCount->execute($childParams);
        $childTotal = (int)$stmtChildCount->fetchColumn();
        $childTotalPages = (int)ceil($childTotal / $child_limit);

        $stmtChildren = $pdo->prepare("
            SELECT id, office_name, office_level
            FROM provincial_offices
            $childWhere
            ORDER BY office_name
            LIMIT $child_limit OFFSET $child_offset
        ");
        $stmtChildren->execute($childParams);
        $childRows = $stmtChildren->fetchAll(PDO::FETCH_ASSOC);

        $childIds = array_map(fn($r) => (int)$r['id'], $childRows);
        $childStatsMap = getDirectStatsForOffices($pdo, $childIds, $dateSql, $dateParams);
        $grandChildCounts = getChildCounts($pdo, $childIds);

        $children = [];
        foreach ($childRows as $r) {
            $cid = (string)$r['id'];
            $st = $childStatsMap[$cid] ?? ['total' => 0, 'pending' => 0, 'ongoing' => 0, 'completed' => 0];
            $children[] = [
                'id' => $cid,
                'office_name' => $r['office_name'],
                'office_level' => $r['office_level'],
                'child_count' => $grandChildCounts[$cid] ?? 0,
                'total' => $st['total'],
                'pending' => $st['pending'],
                'ongoing' => $st['ongoing'],
                'completed' => $st['completed'],
            ];
        }

        echo json_encode([
            'office' => [
                'id' => (string)$office['id'],
                'office_name' => $office['office_name'],
                'office_level' => $office['office_level'],
                'has_subtree' => count($subtreeIds) > 1,
                'subtree_count' => count($subtreeIds) - 1,
            ],
            'scope' => $scope,
            'breadcrumb' => $breadcrumb,
            'stats' => $stats,
            'direct_stats' => $directStats,
            'sections' => $sections,
            'reasons' => $reasons,
            'officers' => $officers,
            'children' => [
                'items' => $children,
                'total' => $childTotal,
                'page' => $child_page,
                'total_pages' => $childTotalPages,
            ],
            'date_from' => $date_from,
            'date_to' => $date_to,
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Invalid action']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}

<?php
/**
 * Past Papers Hub - Sciences Papers Page
 */

require_once 'includes/db.php';

// Set page variables
$page_title = 'Sciences Papers';
$page_description = 'Browse and download past examination papers for science subjects including Mathematics, Physics, Chemistry, Biology, and Computer Science';

// Get Sciences category ID
$sciences_category = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE name = 'Sciences'");
    $stmt->execute();
    $sciences_category = $stmt->fetch();
} catch(PDOException $e) {
    // Handle error
}

if (!$sciences_category) {
    header("Location: index.php");
    exit();
}

// Get search parameters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$subject_filter = isset($_GET['subject']) ? (int)$_GET['subject'] : '';
$year_filter = isset($_GET['year']) ? (int)$_GET['year'] : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Build WHERE clause
$where_conditions = ["p.category_id = ?"];
$params = [$sciences_category['id']];

if ($search) {
    $where_conditions[] = "(p.title LIKE ? OR p.description LIKE ? OR p.institution LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if ($subject_filter) {
    $where_conditions[] = "p.subject_id = ?";
    $params[] = $subject_filter;
}

if ($year_filter) {
    $where_conditions[] = "p.year = ?";
    $params[] = $year_filter;
}

$where_clause = implode(' AND ', $where_conditions);

// Get total count
try {
    $count_sql = "SELECT COUNT(*) as total FROM past_papers p WHERE $where_clause";
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_papers = $stmt->fetch()['total'];
} catch(PDOException $e) {
    $total_papers = 0;
}

// Get papers
$papers = [];
try {
    $sql = "
        SELECT p.*, s.name as subject_name
        FROM past_papers p
        JOIN subjects s ON p.subject_id = s.id
        WHERE $where_clause
        ORDER BY p.created_at DESC
        LIMIT $per_page OFFSET $offset
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $papers = $stmt->fetchAll();
} catch(PDOException $e) {
    $papers = [];
}

// Get subjects for filter
$subjects = get_subjects_by_category($sciences_category['id']);

// Get available years
$years = [];
try {
    $stmt = $pdo->prepare("SELECT DISTINCT year FROM past_papers WHERE category_id = ? ORDER BY year DESC");
    $stmt->execute([$sciences_category['id']]);
    $years = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch(PDOException $e) {
    $years = [];
}

// Calculate pagination
$total_pages = ceil($total_papers / $per_page);

include 'includes/header.php';
?>

<!-- Page Header -->
<section class="hero" style="padding: 3rem 0;">
    <div class="container">
        <h1><i class="fas fa-flask"></i> Sciences Papers</h1>
        <p>Browse and download past examination papers for science subjects</p>
        <div style="margin-top: 1rem;">
            <span class="badge" style="background: var(--success-color); color: white; padding: 0.5rem 1rem; border-radius: 20px;">
                <?php echo number_format($total_papers); ?> papers available
            </span>
        </div>
    </div>
</section>

<!-- Search and Filter Section -->
<section class="container">
    <div class="search-filter-section">
        <h3 style="margin-bottom: 1.5rem;"><i class="fas fa-search"></i> Search & Filter</h3>

        <form method="GET" class="search-form">
            <div class="form-group">
                <label for="search" class="form-label">Search Papers</label>
                <input type="text" id="search" name="search" class="form-input"
                       placeholder="Search by title, description, or institution..."
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>

            <div class="form-group">
                <label for="subject" class="form-label">Subject</label>
                <select id="subject" name="subject" class="form-select">
                    <option value="">All Subjects</option>
                    <?php foreach ($subjects as $subject): ?>
                    <option value="<?php echo $subject['id']; ?>"
                            <?php echo $subject_filter == $subject['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($subject['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="year" class="form-label">Year</label>
                <select id="year" name="year" class="form-select">
                    <option value="">All Years</option>
                    <?php foreach ($years as $year): ?>
                    <option value="<?php echo $year; ?>"
                            <?php echo $year_filter == $year ? 'selected' : ''; ?>>
                        <?php echo $year; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Search
                </button>
                <a href="sciences.php" class="btn btn-secondary" style="margin-left: 0.5rem;">
                    <i class="fas fa-times"></i> Clear
                </a>
            </div>
        </form>
    </div>
</section>

<!-- Papers Listing Section -->
<section class="container">
    <?php if (empty($papers)): ?>
    <div class="card" style="text-align: center; padding: 3rem;">
        <i class="fas fa-search" style="font-size: 4rem; color: var(--text-light); margin-bottom: 1rem;"></i>
        <h3>No Papers Found</h3>
        <p>No papers match your search criteria. Try adjusting your filters or search terms.</p>
        <a href="sciences.php" class="btn btn-primary" style="margin-top: 1rem;">
            <i class="fas fa-refresh"></i> View All Papers
        </a>
    </div>
    <?php else: ?>

    <!-- Results Info -->
    <div style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
        <div>
            <h3>Search Results</h3>
            <p>Showing <?php echo count($papers); ?> of <?php echo number_format($total_papers); ?> papers</p>
        </div>
        <div>
            <span>Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
        </div>
    </div>

    <!-- Papers Grid -->
    <div class="papers-list">
        <?php foreach ($papers as $paper): ?>
        <div class="paper-item">
            <div class="paper-header">
                <div>
                    <h3 class="paper-title"><?php echo htmlspecialchars($paper['title']); ?></h3>
                    <div class="paper-meta">
                        <span><i class="fas fa-book"></i> <?php echo htmlspecialchars($paper['subject_name']); ?></span>
                        <span><i class="fas fa-calendar"></i> <?php echo $paper['year']; ?></span>
                        <?php if ($paper['institution']): ?>
                        <span><i class="fas fa-university"></i> <?php echo htmlspecialchars($paper['institution']); ?></span>
                        <?php endif; ?>
                        <span><i class="fas fa-download"></i> <?php echo number_format($paper['downloads']); ?> downloads</span>
                    </div>
                </div>
                <div class="paper-actions">
                    <a href="paper.php?id=<?php echo $paper['id']; ?>" class="btn btn-primary btn-sm">
                        <i class="fas fa-eye"></i> View
                    </a>
                    <a href="download.php?id=<?php echo $paper['id']; ?>" class="btn btn-success btn-sm"
                       onclick="downloadPaper(<?php echo $paper['id']; ?>, '<?php echo htmlspecialchars($paper['title']); ?>.pdf'); return false;">
                        <i class="fas fa-download"></i> Download
                    </a>
                </div>
            </div>

            <?php if ($paper['description']): ?>
            <div class="paper-description">
                <?php echo htmlspecialchars(substr($paper['description'], 0, 200)) . (strlen($paper['description']) > 200 ? '...' : ''); ?>
            </div>
            <?php endif; ?>

            <div style="margin-top: 1rem; font-size: 0.9rem; color: var(--text-light);">
                <i class="fas fa-clock"></i> Added on <?php echo date('M j, Y', strtotime($paper['created_at'])); ?>
                <?php if ($paper['file_size']): ?>
                | <i class="fas fa-file"></i> <?php echo format_file_size($paper['file_size']); ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
            <i class="fas fa-chevron-left"></i> Previous
        </a>
        <?php endif; ?>

        <?php
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);

        if ($start_page > 1): ?>
        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => 1])); ?>">1</a>
        <?php if ($start_page > 2): ?>
        <span>...</span>
        <?php endif; ?>
        <?php endif; ?>

        <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
        <?php if ($i == $page): ?>
        <span class="current"><?php echo $i; ?></span>
        <?php else: ?>
        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
        <?php endif; ?>
        <?php endfor; ?>

        <?php if ($end_page < $total_pages): ?>
        <?php if ($end_page < $total_pages - 1): ?>
        <span>...</span>
        <?php endif; ?>
        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $total_pages])); ?>"><?php echo $total_pages; ?></a>
        <?php endif; ?>

        <?php if ($page < $total_pages): ?>
        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
            Next <i class="fas fa-chevron-right"></i>
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php endif; ?>
</section>

<!-- Quick Links Section -->
<section class="container">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-link"></i> Quick Links</h3>
        </div>
        <div class="card-body">
            <div class="grid grid-4">
                <?php foreach ($subjects as $subject): ?>
                <a href="?subject=<?php echo $subject['id']; ?>" class="btn btn-secondary btn-sm">
                    <i class="fas fa-book"></i> <?php echo htmlspecialchars($subject['name']); ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
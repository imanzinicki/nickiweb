<?php
/**
 * Past Papers Hub - Home Page
 */

require_once 'includes/db.php';

// Set page variables
$page_title = 'Home';
$page_description = 'Browse and download past examination papers for Sciences and TVET courses';

// Get statistics
try {
    $stats = [];

    // Total papers
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM past_papers");
    $stats['total_papers'] = $stmt->fetch()['total'];

    // Sciences papers
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM past_papers p JOIN categories c ON p.category_id = c.id WHERE c.name = 'Sciences'");
    $stats['sciences_papers'] = $stmt->fetch()['total'];

    // TVET papers
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM past_papers p JOIN categories c ON p.category_id = c.id WHERE c.name = 'TVET'");
    $stats['tvet_papers'] = $stmt->fetch()['total'];

    // Total downloads
    $stmt = $pdo->query("SELECT SUM(downloads) as total FROM past_papers");
    $stats['total_downloads'] = $stmt->fetch()['total'] ?? 0;

    // Recent papers (last 5)
    $stmt = $pdo->query("
        SELECT p.*, c.name as category_name, s.name as subject_name
        FROM past_papers p
        JOIN categories c ON p.category_id = c.id
        JOIN subjects s ON p.subject_id = s.id
        ORDER BY p.created_at DESC
        LIMIT 5
    ");
    $recent_papers = $stmt->fetchAll();

} catch(PDOException $e) {
    $stats = [
        'total_papers' => 0,
        'sciences_papers' => 0,
        'tvet_papers' => 0,
        'total_downloads' => 0
    ];
    $recent_papers = [];
}

include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero">
    <div class="container">
        <h1><i class="fas fa-graduation-cap"></i> Past Papers Hub</h1>
        <p>Your comprehensive resource for accessing past examination papers across Sciences and TVET disciplines</p>
        <div class="hero-buttons">
            <a href="sciences.php" class="btn btn-primary">
                <i class="fas fa-flask"></i> Browse Sciences
            </a>
            <a href="tvet.php" class="btn btn-secondary">
                <i class="fas fa-tools"></i> Browse TVET
            </a>
        </div>
    </div>
</section>

<!-- Statistics Section -->
<section class="container">
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="color: var(--secondary-color);">
                <i class="fas fa-file-alt"></i>
            </div>
            <div class="stat-number"><?php echo number_format($stats['total_papers']); ?></div>
            <div class="stat-label">Total Papers</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="color: var(--success-color);">
                <i class="fas fa-flask"></i>
            </div>
            <div class="stat-number"><?php echo number_format($stats['sciences_papers']); ?></div>
            <div class="stat-label">Sciences Papers</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="color: var(--warning-color);">
                <i class="fas fa-tools"></i>
            </div>
            <div class="stat-number"><?php echo number_format($stats['tvet_papers']); ?></div>
            <div class="stat-label">TVET Papers</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="color: var(--accent-color);">
                <i class="fas fa-download"></i>
            </div>
            <div class="stat-number"><?php echo number_format($stats['total_downloads']); ?></div>
            <div class="stat-label">Total Downloads</div>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="container">
    <div class="grid grid-2">
        <!-- Sciences Category -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-flask" style="color: var(--success-color);"></i>
                    Sciences
                </h2>
            </div>
            <div class="card-body">
                <p>Access past papers for science subjects including Mathematics, Physics, Chemistry, Biology, Computer Science, and more.</p>
                <ul style="margin: 1rem 0; padding-left: 1.5rem;">
                    <li><i class="fas fa-calculator"></i> Mathematics</li>
                    <li><i class="fas fa-atom"></i> Physics</li>
                    <li><i class="fas fa-vial"></i> Chemistry</li>
                    <li><i class="fas fa-dna"></i> Biology</li>
                    <li><i class="fas fa-laptop-code"></i> Computer Science</li>
                </ul>
            </div>
            <div class="card-footer">
                <span class="text-muted"><?php echo number_format($stats['sciences_papers']); ?> papers available</span>
                <a href="sciences.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-arrow-right"></i> Browse Sciences
                </a>
            </div>
        </div>

        <!-- TVET Category -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-tools" style="color: var(--warning-color);"></i>
                    TVET
                </h2>
            </div>
            <div class="card-body">
                <p>Explore Technical and Vocational Education and Training past papers covering various technical disciplines and trades.</p>
                <ul style="margin: 1rem 0; padding-left: 1.5rem;">
                    <li><i class="fas fa-bolt"></i> Electrical Engineering</li>
                    <li><i class="fas fa-cogs"></i> Mechanical Engineering</li>
                    <li><i class="fas fa-building"></i> Civil Engineering</li>
                    <li><i class="fas fa-server"></i> Information Technology</li>
                    <li><i class="fas fa-chart-line"></i> Business Studies</li>
                </ul>
            </div>
            <div class="card-footer">
                <span class="text-muted"><?php echo number_format($stats['tvet_papers']); ?> papers available</span>
                <a href="tvet.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-arrow-right"></i> Browse TVET
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Recent Papers Section -->
<?php if (!empty($recent_papers)): ?>
<section class="container">
    <h2 style="text-align: center; margin-bottom: 2rem; color: var(--primary-color);">
        <i class="fas fa-clock"></i> Recently Added Papers
    </h2>

    <div class="papers-list">
        <?php foreach ($recent_papers as $paper): ?>
        <div class="paper-item">
            <div class="paper-header">
                <div>
                    <h3 class="paper-title"><?php echo htmlspecialchars($paper['title']); ?></h3>
                    <div class="paper-meta">
                        <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($paper['category_name']); ?></span>
                        <span><i class="fas fa-book"></i> <?php echo htmlspecialchars($paper['subject_name']); ?></span>
                        <span><i class="fas fa-calendar"></i> <?php echo $paper['year']; ?></span>
                        <?php if ($paper['institution']): ?>
                        <span><i class="fas fa-university"></i> <?php echo htmlspecialchars($paper['institution']); ?></span>
                        <?php endif; ?>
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
                <?php echo htmlspecialchars(substr($paper['description'], 0, 150)) . (strlen($paper['description']) > 150 ? '...' : ''); ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <div style="text-align: center; margin-top: 2rem;">
        <a href="sciences.php" class="btn btn-primary" style="margin-right: 1rem;">
            <i class="fas fa-flask"></i> View All Sciences Papers
        </a>
        <a href="tvet.php" class="btn btn-primary">
            <i class="fas fa-tools"></i> View All TVET Papers
        </a>
    </div>
</section>
<?php endif; ?>

<!-- Features Section -->
<section class="container">
    <h2 style="text-align: center; margin-bottom: 2rem; color: var(--primary-color);">
        <i class="fas fa-star"></i> Why Choose Past Papers Hub?
    </h2>

    <div class="grid grid-3">
        <div class="card">
            <div style="text-align: center; margin-bottom: 1rem;">
                <i class="fas fa-search" style="font-size: 3rem; color: var(--secondary-color);"></i>
            </div>
            <h3 style="text-align: center; margin-bottom: 1rem;">Easy Search</h3>
            <p style="text-align: center;">Quickly find the papers you need with our advanced search and filtering system.</p>
        </div>

        <div class="card">
            <div style="text-align: center; margin-bottom: 1rem;">
                <i class="fas fa-mobile-alt" style="font-size: 3rem; color: var(--success-color);"></i>
            </div>
            <h3 style="text-align: center; margin-bottom: 1rem;">Mobile Friendly</h3>
            <p style="text-align: center;">Access papers from any device - desktop, tablet, or mobile phone.</p>
        </div>

        <div class="card">
            <div style="text-align: center; margin-bottom: 1rem;">
                <i class="fas fa-shield-alt" style="font-size: 3rem; color: var(--accent-color);"></i>
            </div>
            <h3 style="text-align: center; margin-bottom: 1rem;">Secure & Reliable</h3>
            <p style="text-align: center;">All papers are verified and stored securely for reliable access.</p>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
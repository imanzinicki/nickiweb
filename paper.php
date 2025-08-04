<?php
/**
 * Past Papers Hub - Paper Detail Page
 */

require_once 'includes/db.php';

// Get paper ID
$paper_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$paper_id) {
    header("Location: index.php");
    exit();
}

// Get paper details
$paper = null;
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name, s.name as subject_name
        FROM past_papers p
        JOIN categories c ON p.category_id = c.id
        JOIN subjects s ON p.subject_id = s.id
        WHERE p.id = ?
    ");
    $stmt->execute([$paper_id]);
    $paper = $stmt->fetch();
} catch(PDOException $e) {
    // Handle error
}

if (!$paper) {
    header("Location: index.php");
    exit();
}

// Get related papers (same subject, different year)
$related_papers = [];
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name
        FROM past_papers p
        JOIN categories c ON p.category_id = c.id
        WHERE p.subject_id = ? AND p.id != ?
        ORDER BY p.year DESC
        LIMIT 5
    ");
    $stmt->execute([$paper['subject_id'], $paper_id]);
    $related_papers = $stmt->fetchAll();
} catch(PDOException $e) {
    $related_papers = [];
}

// Set page variables
$page_title = $paper['title'];
$page_description = $paper['description'] ? substr($paper['description'], 0, 160) : "Download {$paper['title']} - {$paper['subject_name']} past paper from {$paper['year']}";

include 'includes/header.php';
?>

<!-- Paper Detail Section -->
<section class="container" style="margin-top: 2rem;">
    <div class="grid grid-2" style="gap: 3rem;">
        <!-- Main Paper Info -->
        <div>
            <div class="card">
                <div class="card-header">
                    <h1 class="card-title" style="font-size: 1.5rem;">
                        <?php echo htmlspecialchars($paper['title']); ?>
                    </h1>
                    <div class="card-meta">
                        <span style="background: var(--<?php echo $paper['category_name'] == 'Sciences' ? 'success' : 'warning'; ?>-color); color: white; padding: 0.25rem 0.75rem; border-radius: 15px; font-size: 0.8rem;">
                            <i class="fas fa-<?php echo $paper['category_name'] == 'Sciences' ? 'flask' : 'tools'; ?>"></i>
                            <?php echo htmlspecialchars($paper['category_name']); ?>
                        </span>
                    </div>
                </div>

                <div class="card-body">
                    <div class="paper-meta" style="margin-bottom: 2rem;">
                        <span><i class="fas fa-book"></i> <strong>Subject:</strong> <?php echo htmlspecialchars($paper['subject_name']); ?></span>
                        <span><i class="fas fa-calendar"></i> <strong>Year:</strong> <?php echo $paper['year']; ?></span>
                        <?php if ($paper['institution']): ?>
                        <span><i class="fas fa-university"></i> <strong>Institution:</strong> <?php echo htmlspecialchars($paper['institution']); ?></span>
                        <?php endif; ?>
                        <span><i class="fas fa-download"></i> <strong>Downloads:</strong> <?php echo number_format($paper['downloads']); ?></span>
                        <?php if ($paper['file_size']): ?>
                        <span><i class="fas fa-file"></i> <strong>File Size:</strong> <?php echo format_file_size($paper['file_size']); ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if ($paper['description']): ?>
                    <div style="margin-bottom: 2rem;">
                        <h3 style="margin-bottom: 1rem;"><i class="fas fa-info-circle"></i> Description</h3>
                        <p style="line-height: 1.8;"><?php echo nl2br(htmlspecialchars($paper['description'])); ?></p>
                    </div>
                    <?php endif; ?>

                    <div style="margin-bottom: 1rem;">
                        <h3 style="margin-bottom: 1rem;"><i class="fas fa-clock"></i> Details</h3>
                        <div style="background: var(--light-color); padding: 1rem; border-radius: var(--border-radius);">
                            <p><strong>Added:</strong> <?php echo date('F j, Y \a\t g:i A', strtotime($paper['created_at'])); ?></p>
                            <?php if ($paper['updated_at'] != $paper['created_at']): ?>
                            <p><strong>Last Updated:</strong> <?php echo date('F j, Y \a\t g:i A', strtotime($paper['updated_at'])); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="card-footer">
                    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                        <a href="download.php?id=<?php echo $paper['id']; ?>" class="btn btn-success"
                           onclick="downloadPaper(<?php echo $paper['id']; ?>, '<?php echo htmlspecialchars($paper['title']); ?>.pdf'); return false;">
                            <i class="fas fa-download"></i> Download PDF
                        </a>
                        <a href="<?php echo $paper['category_name'] == 'Sciences' ? 'sciences' : 'tvet'; ?>.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to <?php echo $paper['category_name']; ?>
                        </a>
                        <button onclick="sharePaper()" class="btn btn-primary">
                            <i class="fas fa-share"></i> Share
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div>
            <!-- Quick Actions -->
            <div class="card" style="margin-bottom: 2rem;">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-bolt"></i> Quick Actions</h3>
                </div>
                <div class="card-body">
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <a href="download.php?id=<?php echo $paper['id']; ?>" class="btn btn-success"
                           onclick="downloadPaper(<?php echo $paper['id']; ?>, '<?php echo htmlspecialchars($paper['title']); ?>.pdf'); return false;">
                            <i class="fas fa-download"></i> Download Now
                        </a>
                        <a href="<?php echo $paper['category_name'] == 'Sciences' ? 'sciences' : 'tvet'; ?>.php?subject=<?php echo $paper['subject_id']; ?>" class="btn btn-primary">
                            <i class="fas fa-search"></i> More <?php echo htmlspecialchars($paper['subject_name']); ?> Papers
                        </a>
                        <a href="<?php echo $paper['category_name'] == 'Sciences' ? 'sciences' : 'tvet'; ?>.php?year=<?php echo $paper['year']; ?>" class="btn btn-primary">
                            <i class="fas fa-calendar"></i> More <?php echo $paper['year']; ?> Papers
                        </a>
                    </div>
                </div>
            </div>

            <!-- Paper Stats -->
            <div class="card" style="margin-bottom: 2rem;">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-chart-bar"></i> Statistics</h3>
                </div>
                <div class="card-body">
                    <div style="text-align: center;">
                        <div style="margin-bottom: 1rem;">
                            <div style="font-size: 2rem; font-weight: bold; color: var(--primary-color);">
                                <?php echo number_format($paper['downloads']); ?>
                            </div>
                            <div style="color: var(--text-light);">Total Downloads</div>
                        </div>
                        <div style="margin-bottom: 1rem;">
                            <div style="font-size: 1.5rem; font-weight: bold; color: var(--secondary-color);">
                                <?php echo $paper['year']; ?>
                            </div>
                            <div style="color: var(--text-light);">Examination Year</div>
                        </div>
                        <?php if ($paper['file_size']): ?>
                        <div>
                            <div style="font-size: 1.2rem; font-weight: bold; color: var(--success-color);">
                                <?php echo format_file_size($paper['file_size']); ?>
                            </div>
                            <div style="color: var(--text-light);">File Size</div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Related Papers -->
            <?php if (!empty($related_papers)): ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-list"></i> Related Papers</h3>
                </div>
                <div class="card-body">
                    <?php foreach ($related_papers as $related): ?>
                    <div style="padding: 1rem; border: 1px solid var(--border-color); border-radius: var(--border-radius); margin-bottom: 1rem; transition: var(--transition);"
                         onmouseover="this.style.backgroundColor='var(--light-color)'"
                         onmouseout="this.style.backgroundColor='white'">
                        <h4 style="font-size: 1rem; margin-bottom: 0.5rem;">
                            <a href="paper.php?id=<?php echo $related['id']; ?>" style="color: var(--primary-color);">
                                <?php echo htmlspecialchars($related['title']); ?>
                            </a>
                        </h4>
                        <div style="font-size: 0.9rem; color: var(--text-light);">
                            <i class="fas fa-calendar"></i> <?php echo $related['year']; ?>
                            | <i class="fas fa-download"></i> <?php echo number_format($related['downloads']); ?> downloads
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <a href="<?php echo $paper['category_name'] == 'Sciences' ? 'sciences' : 'tvet'; ?>.php?subject=<?php echo $paper['subject_id']; ?>"
                       class="btn btn-primary btn-sm" style="width: 100%;">
                        <i class="fas fa-search"></i> View All <?php echo htmlspecialchars($paper['subject_name']); ?> Papers
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
function sharePaper() {
    if (navigator.share) {
        navigator.share({
            title: '<?php echo htmlspecialchars($paper['title']); ?>',
            text: 'Check out this past paper: <?php echo htmlspecialchars($paper['title']); ?> - <?php echo htmlspecialchars($paper['subject_name']); ?> (<?php echo $paper['year']; ?>)',
            url: window.location.href
        }).then(() => {
            showToast('Paper shared successfully!', 'success');
        }).catch((error) => {
            fallbackShare();
        });
    } else {
        fallbackShare();
    }
}

function fallbackShare() {
    const url = window.location.href;
    const title = '<?php echo htmlspecialchars($paper['title']); ?>';

    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(() => {
            showToast('Link copied to clipboard!', 'success');
        }).catch(() => {
            showShareModal(url, title);
        });
    } else {
        showShareModal(url, title);
    }
}

function showShareModal(url, title) {
    const modal = document.createElement('div');
    modal.style.cssText = `
        position: fixed; top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0,0,0,0.5); z-index: 10000; display: flex;
        align-items: center; justify-content: center;
    `;

    modal.innerHTML = `
        <div style="background: white; padding: 2rem; border-radius: 8px; max-width: 400px; width: 90%;">
            <h3 style="margin-bottom: 1rem;">Share this paper</h3>
            <p style="margin-bottom: 1rem;">Copy the link below to share:</p>
            <input type="text" value="${url}" readonly style="width: 100%; padding: 0.5rem; margin-bottom: 1rem; border: 1px solid #ccc; border-radius: 4px;">
            <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                <button onclick="this.parentElement.parentElement.parentElement.remove()" style="padding: 0.5rem 1rem; border: 1px solid #ccc; background: white; border-radius: 4px; cursor: pointer;">Close</button>
                <button onclick="navigator.clipboard.writeText('${url}').then(() => { showToast('Link copied!', 'success'); this.parentElement.parentElement.parentElement.remove(); })" style="padding: 0.5rem 1rem; background: var(--primary-color); color: white; border: none; border-radius: 4px; cursor: pointer;">Copy Link</button>
            </div>
        </div>
    `;

    document.body.appendChild(modal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) modal.remove();
    });
}
</script>

<?php include 'includes/footer.php'; ?>
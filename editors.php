<?php
// ============================================================
// editors.php — Browse / Search Editors
// ============================================================
$pageTitle = 'Browse Editors';
require_once 'includes/header.php';

// Get distinct skills for filter dropdown
$skillsRaw = $pdo->query("SELECT skills FROM editors WHERE skills IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
$allSkills  = [];
foreach ($skillsRaw as $row) {
    foreach (explode(',', $row) as $s) {
        $s = trim($s);
        if ($s) $allSkills[$s] = true;
    }
}
ksort($allSkills);
$allSkills = array_keys($allSkills);
?>

<div class="page-header">
    <div class="container">
        <div class="section-label">Talent Marketplace</div>
        <h1 class="section-title mb-1">Find Your Perfect Editor</h1>
        <p class="text-muted-ec">Browse our community of skilled editors and find the right fit for your project.</p>
    </div>
</div>

<div class="container pb-5">
    <!-- Search & Filter Bar -->
    <div class="search-wrapper mb-5">
        <form id="editor-search-form" class="row g-3 align-items-end">
            <div class="col-lg-5">
                <label class="form-label small">Search</label>
                <div class="search-input-group">
                    <input type="text" id="search-query" name="q" placeholder="Search by name, skill..."
                           value="<?= e($_GET['q'] ?? '') ?>">
                    <button type="submit" class="search-btn"><i class="bi bi-search"></i></button>
                </div>
            </div>
            <div class="col-lg-3">
                <label class="form-label small">Skill</label>
                <select id="filter-skill" name="skill" class="form-select">
                    <option value="">All Skills</option>
                    <?php foreach ($allSkills as $skill): ?>
                        <option value="<?= e($skill) ?>" <?= (($_GET['skill'] ?? '') === $skill) ? 'selected' : '' ?>>
                            <?= e($skill) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-3">
                <label class="form-label small">Experience</label>
                <select id="filter-exp" name="exp" class="form-select">
                    <option value="">Any Experience</option>
                    <option value="1" <?= (($_GET['exp'] ?? '') === '1') ? 'selected' : '' ?>>1+ Year</option>
                    <option value="3" <?= (($_GET['exp'] ?? '') === '3') ? 'selected' : '' ?>>3+ Years</option>
                    <option value="5" <?= (($_GET['exp'] ?? '') === '5') ? 'selected' : '' ?>>5+ Years</option>
                    <option value="10" <?= (($_GET['exp'] ?? '') === '10') ? 'selected' : '' ?>>10+ Years</option>
                </select>
            </div>
            <div class="col-lg-1">
                <a href="<?= BASE_URL ?>editors.php" class="btn btn-outline-secondary w-100" title="Clear filters">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Loading Indicator -->
    <div id="ajax-loading">
        <div class="spinner-border text-accent" role="status" style="color:var(--ec-accent)"></div>
        <p class="mt-2">Searching editors...</p>
    </div>

    <!-- Results -->
    <div id="search-results">
        <?php
        // Default load — include the same partial the AJAX handler uses
        include __DIR__ . '/ajax/search_editors.php';
        ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

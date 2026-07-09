<?php
// ============================================================
// index.php — Home Page
// ============================================================
$pageTitle = 'Find Top Freelance Editors';
require_once 'includes/header.php';

// Fetch featured editors (top 6 by rating)
$featuredStmt = $pdo->query("
    SELECT u.id, u.name, u.profile_picture, e.skills, e.experience, e.hourly_rate, e.location,
           COALESCE(AVG(r.rating), 0) AS avg_rating,
           COUNT(DISTINCT r.id) AS review_count
    FROM users u
    JOIN editors e ON e.user_id = u.id
    LEFT JOIN reviews r ON r.editor_id = u.id
    WHERE u.role = 'editor'
    GROUP BY u.id
    ORDER BY avg_rating DESC, u.id ASC
    LIMIT 6
");
$featured = $featuredStmt->fetchAll();

// Count stats
$editorCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role='editor'")->fetchColumn();
$clientCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role='client'")->fetchColumn();
$msgCount    = $pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
?>

<!-- ===== HERO ===== -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="section-label">🎬 The Creative Talent Platform</div>
                <h1 class="hero-title">
                    Hire Expert <span class="hero-accent">Editors</span><br>
                    for Any Project
                </h1>
                <p class="hero-subtitle">
                    Connect with skilled video editors, photo retouchers, and content creators ready to bring your vision to life.
                </p>
                <div class="d-flex gap-3 flex-wrap">
                    <a href="<?= BASE_URL ?>editors.php" class="ec-btn-primary">
                        <i class="bi bi-search me-2"></i>Browse Editors
                    </a>
                    <?php if (!isLoggedIn()): ?>
                    <a href="<?= BASE_URL ?>register.php?role=editor" class="btn btn-outline-ec">
                        <i class="bi bi-person-plus me-2"></i>Join as Editor
                    </a>
                    <?php endif; ?>
                </div>

                <!-- Quick search -->
                <div class="mt-4">
                    <form action="<?= BASE_URL ?>editors.php" method="GET" class="d-flex gap-2">
                        <input type="text" name="q" class="form-control" placeholder="Search by skill, e.g. Video Editing...">
                        <button type="submit" class="btn btn-ec px-4">Search</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-6">
                <!-- Stats Grid -->
                <div class="row g-3">
                    <div class="col-6">
                        <div class="stats-bar text-center">
                            <div class="stat-number"><?= $editorCount ?>+</div>
                            <div class="stat-label">Expert Editors</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="stats-bar text-center">
                            <div class="stat-number"><?= $clientCount ?>+</div>
                            <div class="stat-label">Happy Clients</div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="stats-bar">
                            <div class="row text-center">
                                <div class="col-4 stat-item">
                                    <div class="stat-number">98%</div>
                                    <div class="stat-label">Satisfaction</div>
                                </div>
                                <div class="col-4 stat-item">
                                    <div class="stat-number"><?= $msgCount ?>+</div>
                                    <div class="stat-label">Projects Started</div>
                                </div>
                                <div class="col-4 stat-item">
                                    <div class="stat-number">24h</div>
                                    <div class="stat-label">Avg. Response</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== HOW IT WORKS ===== -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-label">Simple Process</div>
            <h2 class="section-title">How EditorConnect Works</h2>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="step-number">01</div>
                    <div class="feature-icon"><i class="bi bi-search"></i></div>
                    <h5>Browse & Discover</h5>
                    <p class="text-muted-ec">Search for editors by skill, experience level, or hourly rate. View portfolios and reviews to find the perfect match.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="step-number">02</div>
                    <div class="feature-icon"><i class="bi bi-chat-dots"></i></div>
                    <h5>Connect & Discuss</h5>
                    <p class="text-muted-ec">Send a message directly to any editor. Discuss your project requirements, timeline, and budget.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="step-number">03</div>
                    <div class="feature-icon"><i class="bi bi-star"></i></div>
                    <h5>Hire & Review</h5>
                    <p class="text-muted-ec">Hire the editor and collaborate on your project. Leave a review when done to help others find great talent.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== FEATURED EDITORS ===== -->
<?php if (!empty($featured)): ?>
<section class="py-5" style="background: var(--ec-surface); border-top: 1px solid var(--ec-border); border-bottom: 1px solid var(--ec-border);">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <div class="section-label">Top Talent</div>
                <h2 class="section-title mb-0">Featured Editors</h2>
            </div>
            <a href="<?= BASE_URL ?>editors.php" class="btn btn-outline-ec">View All <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
        <div class="row g-4">
            <?php foreach ($featured as $ed): ?>
            <div class="col-lg-4 col-md-6">
                <div class="editor-card">
                    <div class="p-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <?php if (!empty($ed['profile_picture'])): ?>
                                <img src="<?= BASE_URL ?>uploads/avatars/<?= e($ed['profile_picture']) ?>" class="card-avatar" alt="<?= e($ed['name']) ?>">
                            <?php else: ?>
                                <div class="avatar-placeholder"><?= strtoupper(substr($ed['name'], 0, 1)) ?></div>
                            <?php endif; ?>
                            <div>
                                <h6 class="mb-0"><?= e($ed['name']) ?></h6>
                                <small class="text-muted-ec"><i class="bi bi-geo-alt me-1"></i><?= e($ed['location'] ?: 'Remote') ?></small>
                            </div>
                            <?php if ($ed['hourly_rate'] > 0): ?>
                            <div class="ms-auto rate-badge">₹<?= number_format($ed['hourly_rate']) ?>/hr</div>
                            <?php endif; ?>
                        </div>

                        <!-- Stars -->
                        <div class="mb-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="bi bi-star<?= $i <= round($ed['avg_rating']) ? '-fill' : '' ?> star-rating"></i>
                            <?php endfor; ?>
                            <span class="text-muted-ec small ms-1">(<?= $ed['review_count'] ?>)</span>
                        </div>

                        <p class="text-muted-ec small mb-3">
                            <i class="bi bi-briefcase me-1"></i><?= $ed['experience'] ?> year<?= $ed['experience'] != 1 ? 's' : '' ?> experience
                        </p>

                        <!-- Skills -->
                        <div class="mb-3">
                            <?php
                            $skills = array_slice(explode(',', $ed['skills']), 0, 3);
                            foreach ($skills as $s): ?>
                                <span class="skill-badge"><?= e(trim($s)) ?></span>
                            <?php endforeach; ?>
                        </div>

                        <a href="<?= BASE_URL ?>editor_profile.php?id=<?= $ed['id'] ?>" class="btn btn-ec btn-sm w-100">View Profile</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ===== CTA ===== -->
<?php if (!isLoggedIn()): ?>
<section class="py-5">
    <div class="container">
        <div class="ec-card p-5 text-center" style="background: radial-gradient(ellipse at 50% 50%, rgba(245,166,35,0.08), transparent 70%);">
            <h2 class="mb-3">Ready to get started?</h2>
            <p class="text-muted-ec mb-4">Join thousands of editors and clients already using EditorConnect.</p>
            <div class="d-flex gap-3 justify-content-center flex-wrap">
                <a href="<?= BASE_URL ?>register.php?role=client" class="ec-btn-primary">Hire an Editor</a>
                <a href="<?= BASE_URL ?>register.php?role=editor" class="btn btn-outline-ec">Become an Editor</a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>

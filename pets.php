<?php
require_once 'includes/config.php';
require_once 'php/db_connection.php';
require_once 'php/auth.php';

$auth = new Auth($pdo);

// Get filter parameters
$type = isset($_GET['type']) ? $_GET['type'] : '';
$gender = isset($_GET['gender']) ? $_GET['gender'] : '';
$size = isset($_GET['size']) ? $_GET['size'] : '';
$activity_level = isset($_GET['activity_level']) ? $_GET['activity_level'] : '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 12;

// Build the query
$where_conditions = ["status = 'available'"];
$params = [];

if ($type) {
    $where_conditions[] = "type = :type";
    $params['type'] = $type;
}
if ($gender) {
    $where_conditions[] = "gender = :gender";
    $params['gender'] = $gender;
}
if ($size) {
    $where_conditions[] = "size = :size";
    $params['size'] = $size;
}
if ($activity_level) {
    $where_conditions[] = "activity_level = :activity_level";
    $params['activity_level'] = $activity_level;
}

$where_clause = implode(' AND ', $where_conditions);

// Get total count for pagination
try {
    $count_sql = "SELECT COUNT(*) FROM pets WHERE " . $where_clause;
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_pets = $stmt->fetchColumn();
    $total_pages = ceil($total_pets / $per_page);
    $page = min($page, $total_pages);

    // Get pets for current page
    $offset = ($page - 1) * $per_page;
    $sql = "
        SELECT p.*, pi.image_url 
        FROM pets p 
        LEFT JOIN pet_images pi ON p.id = pi.pet_id AND pi.is_primary = 1
        WHERE " . $where_clause . "
        ORDER BY p.created_at DESC 
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    $stmt->execute();
    $pets = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

$page_title = "Available Pets - " . SITE_NAME;
include 'includes/header.php';
?>

<!-- Hero Section with Auto Slideshow -->
<div class="hero-section-full">
    <div class="hero-slideshow">
        <div class="hero-slide active" style="background-image: url('assets/images/available.jpg');"></div>
        <div class="hero-slide" style="background-image: url('assets/images/available2.jpg');"></div>
    </div>
    <div class="hero-overlay-full"></div>
    <div class="hero-content-full">
        <div class="container text-center">
            <h1 class="hero-title-full">Available Pets</h1>
            <p class="hero-subtitle-full">Browse our adorable pets waiting for their forever homes</p>
        </div>
    </div>
</div>

<style>
.hero-slideshow {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    overflow: hidden;
}

.hero-slide {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    opacity: 0;
    transition: opacity 1.5s ease-in-out;
}

.hero-slide.active {
    opacity: 1;
}

@keyframes heroFade {
    0%, 100% { opacity: 0; }
    50% { opacity: 1; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const slides = document.querySelectorAll('.hero-slide');
    let currentSlide = 0;
    
    function showNextSlide() {
        // Hide current slide
        slides[currentSlide].classList.remove('active');
        
        // Move to next slide
        currentSlide = (currentSlide + 1) % slides.length;
        
        // Show next slide
        slides[currentSlide].classList.add('active');
    }
    
    // Auto-advance slides every 5 seconds
    setInterval(showNextSlide, 5000);
    
    // Initialize first slide
    if (slides.length > 0) {
        slides[0].classList.add('active');
    }
});
</script>


<div class="container py-5">
    <div class="text-center mb-5 fade-in-up">
        <h2 class="card-title-modern">Browse Available Pets</h2>
        <p class="card-text-modern">Find your perfect companion from our loving pets</p>
    </div>

    <!-- Compact Modern Filters -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div style="
                background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                padding: 1.2rem;
                box-shadow: 0 4px 20px rgba(59, 130, 246, 0.08), 0 2px 8px rgba(59, 130, 246, 0.06);
                position: relative;
                overflow: hidden;
                animation: slideInUp 0.6s ease-out;
                transform: translateY(0);
                transition: all 0.3s ease;
            " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 8px 28px rgba(59, 130, 246, 0.12), 0 4px 12px rgba(59, 130, 246, 0.08)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 20px rgba(59, 130, 246, 0.08), 0 2px 8px rgba(59, 130, 246, 0.06)'">
                <!-- Filter Header -->
                <div style="
                    display: flex;
                    align-items: center;
                    margin-bottom: 1rem;
                    position: relative;
                    z-index: 2;
                ">
                    <div style="
                        display: inline-flex;
                        align-items: center;
                        justify-content: center;
                        width: 32px;
                        height: 32px;
                        background: rgba(59, 130, 246, 0.1);
                        border: 2px solid rgba(147, 197, 253, 0.3);
                        border-radius: 50%;
                        font-size: 1rem;
                        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.15);
                        margin-right: 0.8rem;
                    ">
                        <i class="fas fa-filter" style="color: #3b82f6;"></i>
                    </div>
                    <h3 style="
                        font-size: 1.1rem;
                        font-weight: 700;
                        margin: 0;
                        color: #1e40af;
                    ">Filter Pets</h3>
                </div>
                
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label for="type" style="
                            display: block;
                            font-size: 0.8rem;
                            font-weight: 600;
                            color: #475569;
                            margin-bottom: 0.4rem;
                        ">Pet Type</label>
                        <select class="form-control" id="type" name="type" style="
                            border: 2px solid #e2e8f0;
                            border-radius: 8px;
                            padding: 0.5rem;
                            font-size: 0.875rem;
                            background: white;
                            color: #1e293b;
                            transition: all 0.3s ease;
                        " onfocus="this.style.borderColor='#3b82f6'; this.style.boxShadow='0 0 0 3px rgba(59, 130, 246, 0.1)'" onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none'">
                            <option value="">All Types</option>
                            <option value="cat" <?php echo $type === 'cat' ? 'selected' : ''; ?>>🐱 Cat</option>
                            <option value="dog" <?php echo $type === 'dog' ? 'selected' : ''; ?>>🐕 Dog</option>
                            <option value="bird" <?php echo $type === 'bird' ? 'selected' : ''; ?>>🦜 Bird</option>
                            <option value="other" <?php echo $type === 'other' ? 'selected' : ''; ?>>🐾 Other</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="gender" style="
                            display: block;
                            font-size: 0.8rem;
                            font-weight: 600;
                            color: #475569;
                            margin-bottom: 0.4rem;
                        ">Gender</label>
                        <select class="form-control" id="gender" name="gender" style="
                            border: 2px solid #e2e8f0;
                            border-radius: 8px;
                            padding: 0.5rem;
                            font-size: 0.875rem;
                            background: white;
                            color: #1e293b;
                            transition: all 0.3s ease;
                        " onfocus="this.style.borderColor='#3b82f6'; this.style.boxShadow='0 0 0 3px rgba(59, 130, 246, 0.1)'" onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none'">
                            <option value="">Any Gender</option>
                            <option value="Male" <?php echo $gender === 'Male' ? 'selected' : ''; ?>>♂️ Male</option>
                            <option value="Female" <?php echo $gender === 'Female' ? 'selected' : ''; ?>>♀️ Female</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="size" style="
                            display: block;
                            font-size: 0.8rem;
                            font-weight: 600;
                            color: #475569;
                            margin-bottom: 0.4rem;
                        ">Size</label>
                        <select class="form-control" id="size" name="size" style="
                            border: 2px solid #e2e8f0;
                            border-radius: 8px;
                            padding: 0.5rem;
                            font-size: 0.875rem;
                            background: white;
                            color: #1e293b;
                            transition: all 0.3s ease;
                        " onfocus="this.style.borderColor='#3b82f6'; this.style.boxShadow='0 0 0 3px rgba(59, 130, 246, 0.1)'" onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none'">
                            <option value="">Any Size</option>
                            <option value="Small" <?php echo $size === 'Small' ? 'selected' : ''; ?>>📏 Small</option>
                            <option value="Medium" <?php echo $size === 'Medium' ? 'selected' : ''; ?>>📐 Medium</option>
                            <option value="Large" <?php echo $size === 'Large' ? 'selected' : ''; ?>>📏 Large</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="activity_level" style="
                            display: block;
                            font-size: 0.8rem;
                            font-weight: 600;
                            color: #475569;
                            margin-bottom: 0.4rem;
                        ">Activity Level</label>
                        <select class="form-control" id="activity_level" name="activity_level" style="
                            border: 2px solid #e2e8f0;
                            border-radius: 8px;
                            padding: 0.5rem;
                            font-size: 0.875rem;
                            background: white;
                            color: #1e293b;
                            transition: all 0.3s ease;
                        " onfocus="this.style.borderColor='#3b82f6'; this.style.boxShadow='0 0 0 3px rgba(59, 130, 246, 0.1)'" onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none'">
                            <option value="">Any Activity</option>
                            <option value="Low" <?php echo $activity_level === 'Low' ? 'selected' : ''; ?>>🛌 Low</option>
                            <option value="Moderate" <?php echo $activity_level === 'Moderate' ? 'selected' : ''; ?>>🚶 Moderate</option>
                            <option value="High" <?php echo $activity_level === 'High' ? 'selected' : ''; ?>>🏃 High</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <div style="display: flex; gap: 0.8rem; margin-top: 0.5rem;">
                            <button type="submit" style="
                                display: inline-flex;
                                align-items: center;
                                padding: 0.6rem 1.2rem;
                                background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
                                color: white;
                                border: none;
                                border-radius: 8px;
                                font-size: 0.875rem;
                                font-weight: 600;
                                cursor: pointer;
                                transition: all 0.3s ease;
                                box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
                            " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(59, 130, 246, 0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(59, 130, 246, 0.3)'">
                                <i class="fas fa-filter" style="margin-right: 0.5rem;"></i>Apply Filters
                            </button>
                            <a href="pets.php" style="
                                display: inline-flex;
                                align-items: center;
                                padding: 0.6rem 1.2rem;
                                background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
                                color: #64748b;
                                border: 2px solid #e2e8f0;
                                border-radius: 8px;
                                font-size: 0.875rem;
                                font-weight: 600;
                                text-decoration: none;
                                cursor: pointer;
                                transition: all 0.3s ease;
                            " onmouseover="this.style.background='linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%)'; this.style.borderColor='#cbd5e1'; this.style.transform='translateY(-2px)'" onmouseout="this.style.background='linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%)'; this.style.borderColor='#e2e8f0'; this.style.transform='translateY(0)'">
                                <i class="fas fa-times" style="margin-right: 0.5rem;"></i>Clear Filters
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Pets Grid -->
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
        <?php foreach ($pets as $pet): ?>
            <div class="col">
                <div class="pet-card-modern fade-in-up">
                    <div class="position-relative">
                        <img src="<?php 
                            if (!empty($pet['image_url'])) {
                                echo htmlspecialchars('uploads/' . $pet['image_url']);
                            } else {
                                echo htmlspecialchars('assets/images/user.png');
                            }
                        ?>" 
                             class="pet-card-image" 
                             alt="<?php echo htmlspecialchars($pet['name']); ?>"
                             onerror="this.src='assets/images/user.png'">
                        <div class="position-absolute top-0 end-0 p-3">
                            <span class="badge" style="background: var(--blue-500); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-weight: 600;">
                                <?php echo ucfirst(htmlspecialchars($pet['type'])); ?>
                            </span>
                        </div>
                    </div>
                    <div class="pet-card-content">
                        <h3 class="pet-card-name">
                            <?php echo htmlspecialchars($pet['name']); ?>
                            <small style="color: var(--modern-gray-500); font-weight: 400; font-size: 0.9rem;"><?php echo htmlspecialchars($pet['age']); ?> years</small>
                        </h3>
                        <div class="pet-card-info">
                            <div class="d-flex align-items-center mb-2">
                                <i class="fas fa-venus-mars me-2" style="color: var(--blue-500);"></i>
                                <span><?php echo ucfirst(htmlspecialchars($pet['gender'])); ?></span>
                            </div>
                            <div class="d-flex align-items-center mb-2">
                                <i class="fas fa-ruler-vertical me-2" style="color: var(--blue-500);"></i>
                                <span><?php echo ucfirst(htmlspecialchars($pet['size'])); ?></span>
                            </div>
                            <div class="d-flex align-items-center">
                                <i class="fas fa-running me-2" style="color: var(--blue-500);"></i>
                                <span>Activity: <?php echo ucfirst(htmlspecialchars($pet['activity_level'])); ?></span>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="pet-card-status">Available</span>
                        </div>
                        <a href="pet-details.php?id=<?php echo $pet['id']; ?>" class="btn-modern btn-primary-modern w-100 mt-3">
                            <i class="fas fa-paw me-2"></i>View Details
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Modern Pagination -->
    <?php if ($total_pages > 1): ?>
        <nav aria-label="Pet navigation" class="mt-5">
            <div class="d-flex justify-content-center">
                <div class="modern-pagination">
                    <?php if ($page > 1): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                           class="btn-modern btn-secondary-modern me-2">
                            <i class="fas fa-chevron-left me-1"></i>Previous
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="btn-modern btn-primary-modern mx-1" style="cursor: default;"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                               class="btn-modern btn-outline-modern mx-1"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                           class="btn-modern btn-secondary-modern ms-2">
                            Next<i class="fas fa-chevron-right ms-1"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?> 
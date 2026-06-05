<?php
require_once "../db.php";

$view = $_GET["view"] ?? "categories";

$search = $_GET["search"] ?? "";
$category_filter = $_GET["category_id"] ?? "";
$subject_filter = $_GET["subject_id"] ?? "";
$semester_filter = $_GET["semester_id"] ?? "";
$featured_filter = isset($_GET["featured"]) ? 1 : 0;

$categories = $conn->query("SELECT id, name, description FROM categories ORDER BY name ASC");

$selected_category = null;
$selected_subject = null;

if (!empty($category_filter)) {
    $stmt = $conn->prepare("SELECT id, name, description FROM categories WHERE id = ?");
    $stmt->bind_param("i", $category_filter);
    $stmt->execute();
    $selected_category = $stmt->get_result()->fetch_assoc();
}

if (!empty($subject_filter)) {
    $stmt = $conn->prepare("SELECT id, name, semester_id FROM subjects WHERE id = ?");
    $stmt->bind_param("i", $subject_filter);
    $stmt->execute();
    $selected_subject = $stmt->get_result()->fetch_assoc();
}

function isDirectVideo($url) {
    return preg_match('/\.(mp4|webm|ogg)(\?.*)?$/i', $url);
}

function getMediaPath($url) {
    if (empty($url)) {
        return "";
    }

    if (strpos($url, "uploads/") === 0) {
        return "../" . $url;
    }

    return $url;
}

function getYoutubeEmbedUrl($url) {
    if (preg_match('/youtube\.com\/watch\?v=([^&]+)/', $url, $matches)) {
        return "https://www.youtube.com/embed/" . $matches[1];
    }

    if (preg_match('/youtu\.be\/([^?]+)/', $url, $matches)) {
        return "https://www.youtube.com/embed/" . $matches[1];
    }

    if (preg_match('/youtube\.com\/shorts\/([^?]+)/', $url, $matches)) {
        return "https://www.youtube.com/embed/" . $matches[1];
    }

    return null;
}

function getVimeoEmbedUrl($url) {
    if (preg_match('/vimeo\.com\/([0-9]+)/', $url, $matches)) {
        return "https://player.vimeo.com/video/" . $matches[1];
    }

    return null;
}

function getEmbedUrl($url) {
    $youtube = getYoutubeEmbedUrl($url);

    if ($youtube) {
        return $youtube;
    }

    $vimeo = getVimeoEmbedUrl($url);

    if ($vimeo) {
        return $vimeo;
    }

    return null;
}

function shortText($text, $limit = 170) {
    $text = trim($text);

    if (function_exists("mb_strimwidth")) {
        return mb_strimwidth($text, 0, $limit, "...");
    }

    if (strlen($text) > $limit) {
        return substr($text, 0, $limit) . "...";
    }

    return $text;
}

function formatNumber($number) {
    return str_pad($number, 2, "0", STR_PAD_LEFT);
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Galeria animacji studenckich</title>
    <link rel="icon" type="image/png" href="favicon.png">
    <link rel="stylesheet" href="gallery.css">
</head>

<body class="gallery-page" id="top">

<header class="site-header">
    <div class="site-brand">
        <img src="wit-logo.png" alt="Logo Akademii WIT" class="wit-logo">
    </div>

    <nav class="site-nav">
        <a href="gallery.php">Start</a>
        <a href="gallery.php?view=works">Wszystkie prace</a>
        <a href="#about">O galerii</a>
        <a href="https://www.wit.edu.pl/" target="_blank" rel="noopener noreferrer">Akademia WIT</a>
        <a href="#top" class="nav-back-top">↑ Góra</a>
    </nav>
</header>

<main class="selection-page">

<?php if ($view === "categories"): ?>

    <section class="selection-hero" id="about">
        <p class="selection-label">Galeria prac studenckich</p>

        <h1>Galeria animacji</h1>

        <p>
            Wybierz kategorię, aby przejść do prac studentów z obszaru animacji, filmu, motion designu, multimediów i grafiki.
        </p>
    </section>

    <section class="selection-list">
        <a class="selection-row all-row" href="gallery.php?view=works">
            <span class="selection-number">00</span>

            <div class="selection-row-content">
                <span>Wszystkie</span>
                <strong>Przeglądaj wszystkie prace</strong>
                <small>Zobacz pełną galerię bez filtrowania.</small>
            </div>

            <span class="selection-arrow">Zobacz →</span>
        </a>

        <?php $counter = 1; ?>
        <?php while ($category = $categories->fetch_assoc()): ?>
            <a 
                class="selection-row" 
                href="gallery.php?view=subjects&category_id=<?php echo htmlspecialchars($category["id"]); ?>"
            >
                <span class="selection-number">
                    <?php echo formatNumber($counter); ?>
                </span>

                <div class="selection-row-content">
                    <span>Kategoria</span>
                    <strong><?php echo htmlspecialchars($category["name"]); ?></strong>

                    <?php if (!empty($category["description"])): ?>
                        <small><?php echo htmlspecialchars($category["description"]); ?></small>
                    <?php endif; ?>
                </div>

                <span class="selection-arrow">Zobacz →</span>
            </a>

            <?php $counter++; ?>
        <?php endwhile; ?>
    </section>

<?php endif; ?>


<?php if ($view === "subjects" && $selected_category): ?>

    <?php
        $subjects_stmt = $conn->prepare("
            SELECT DISTINCT subjects.id, subjects.name
            FROM subjects
            INNER JOIN works ON works.subject_id = subjects.id
            WHERE works.category_id = ?
            ORDER BY subjects.name ASC
        ");
        $subjects_stmt->bind_param("i", $category_filter);
        $subjects_stmt->execute();
        $subjects_result = $subjects_stmt->get_result();
    ?>

    <section class="selection-hero" id="about">
        <p class="selection-label">Wybrana kategoria</p>

        <h1><?php echo htmlspecialchars($selected_category["name"]); ?></h1>

        <p>
            Wybierz przedmiot przypisany do tej kategorii albo przejdź od razu do wszystkich prac z wybranego obszaru.
        </p>
    </section>

    <section class="selection-list">
        <a 
            class="selection-row all-row" 
            href="gallery.php?view=works&category_id=<?php echo htmlspecialchars($category_filter); ?>"
        >
            <span class="selection-number">00</span>

            <div class="selection-row-content">
                <span>Wszystkie</span>
                <strong>Przeglądaj wszystkie prace z tej kategorii</strong>
                <small>Bez wybierania przedmiotu i semestru.</small>
            </div>

            <span class="selection-arrow">Zobacz →</span>
        </a>

        <?php if ($subjects_result && $subjects_result->num_rows > 0): ?>
            <?php $counter = 1; ?>

            <?php while ($subject = $subjects_result->fetch_assoc()): ?>
                <a 
                    class="selection-row" 
                    href="gallery.php?view=semesters&category_id=<?php echo htmlspecialchars($category_filter); ?>&subject_id=<?php echo htmlspecialchars($subject["id"]); ?>"
                >
                    <span class="selection-number">
                        <?php echo formatNumber($counter); ?>
                    </span>

                    <div class="selection-row-content">
                        <span>Przedmiot</span>
                        <strong><?php echo htmlspecialchars($subject["name"]); ?></strong>
                    </div>

                    <span class="selection-arrow">Zobacz →</span>
                </a>

                <?php $counter++; ?>
            <?php endwhile; ?>

        <?php else: ?>
            <div class="selection-row">
                <span class="selection-number">--</span>

                <div class="selection-row-content">
                    <span>Brak danych</span>
                    <strong>Brak przedmiotów</strong>
                    <small>Nie znaleziono przedmiotów przypisanych do tej kategorii.</small>
                </div>

                <span class="selection-arrow">Brak</span>
            </div>
        <?php endif; ?>
    </section>

    <div class="selection-back">
        <a href="gallery.php">← Wróć do kategorii</a>
    </div>

<?php endif; ?>


<?php if ($view === "semesters" && $selected_category && $selected_subject): ?>

    <?php
        $semesters_stmt = $conn->prepare("
            SELECT DISTINCT semesters.id, semesters.name, semesters.semester_number
            FROM semesters
            INNER JOIN works ON works.semester_id = semesters.id
            WHERE works.category_id = ? AND works.subject_id = ?
            ORDER BY semesters.semester_number ASC
        ");
        $semesters_stmt->bind_param("ii", $category_filter, $subject_filter);
        $semesters_stmt->execute();
        $semesters_result = $semesters_stmt->get_result();
    ?>

    <section class="selection-hero" id="about">
        <p class="selection-label">
            <?php echo htmlspecialchars($selected_category["name"]); ?>
        </p>

        <h1><?php echo htmlspecialchars($selected_subject["name"]); ?></h1>

        <p>
            Wybierz semestr albo wyświetl wszystkie prace z tego przedmiotu.
        </p>
    </section>

    <section class="selection-list">
        <a 
            class="selection-row all-row" 
            href="gallery.php?view=works&category_id=<?php echo htmlspecialchars($category_filter); ?>&subject_id=<?php echo htmlspecialchars($subject_filter); ?>"
        >
            <span class="selection-number">00</span>

            <div class="selection-row-content">
                <span>Wszystkie</span>
                <strong>Przeglądaj wszystkie prace z tego przedmiotu</strong>
                <small>Bez filtrowania po semestrze.</small>
            </div>

            <span class="selection-arrow">Zobacz →</span>
        </a>

        <?php if ($semesters_result && $semesters_result->num_rows > 0): ?>
            <?php $counter = 1; ?>

            <?php while ($semester = $semesters_result->fetch_assoc()): ?>
                <a 
                    class="selection-row" 
                    href="gallery.php?view=works&category_id=<?php echo htmlspecialchars($category_filter); ?>&subject_id=<?php echo htmlspecialchars($subject_filter); ?>&semester_id=<?php echo htmlspecialchars($semester["id"]); ?>"
                >
                    <span class="selection-number">
                        <?php echo formatNumber($counter); ?>
                    </span>

                    <div class="selection-row-content">
                        <span>Semestr</span>
                        <strong><?php echo htmlspecialchars($semester["name"]); ?></strong>
                    </div>

                    <span class="selection-arrow">Zobacz →</span>
                </a>

                <?php $counter++; ?>
            <?php endwhile; ?>

        <?php else: ?>
            <div class="selection-row">
                <span class="selection-number">--</span>

                <div class="selection-row-content">
                    <span>Brak danych</span>
                    <strong>Brak semestrów</strong>
                    <small>Nie znaleziono semestrów dla tego przedmiotu.</small>
                </div>

                <span class="selection-arrow">Brak</span>
            </div>
        <?php endif; ?>
    </section>

    <div class="selection-back">
        <a href="gallery.php?view=subjects&category_id=<?php echo htmlspecialchars($category_filter); ?>">
            ← Wróć do przedmiotów
        </a>
    </div>

<?php endif; ?>


<?php if ($view === "works"): ?>

    <?php
        $categories_filter = $conn->query("SELECT id, name FROM categories ORDER BY name ASC");
        $semesters_filter = $conn->query("SELECT id, name FROM semesters ORDER BY semester_number ASC");
        $subjects_filter = $conn->query("SELECT id, name FROM subjects ORDER BY name ASC");

        $sql = "
            SELECT 
                works.id,
                works.title,
                works.author,
                works.description,
                works.video_url,
                works.thumbnail_url,
                works.is_featured,
                works.created_at,
                categories.name AS category_name,
                semesters.name AS semester_name,
                subjects.name AS subject_name
            FROM works
            LEFT JOIN categories ON works.category_id = categories.id
            LEFT JOIN semesters ON works.semester_id = semesters.id
            LEFT JOIN subjects ON works.subject_id = subjects.id
            WHERE 1 = 1
        ";

        $params = [];
        $types = "";

        if (!empty($search)) {
            $sql .= " AND (works.title LIKE ? OR works.author LIKE ? OR works.description LIKE ?)";
            $search_param = "%" . $search . "%";
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
            $types .= "sss";
        }

        if (!empty($category_filter)) {
            $sql .= " AND works.category_id = ?";
            $params[] = intval($category_filter);
            $types .= "i";
        }

        if (!empty($subject_filter)) {
            $sql .= " AND works.subject_id = ?";
            $params[] = intval($subject_filter);
            $types .= "i";
        }

        if (!empty($semester_filter)) {
            $sql .= " AND works.semester_id = ?";
            $params[] = intval($semester_filter);
            $types .= "i";
        }

        if ($featured_filter) {
            $sql .= " AND works.is_featured = 1";
        }

        $sql .= " ORDER BY works.is_featured DESC, works.created_at DESC";

        $stmt = $conn->prepare($sql);

        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $works = $stmt->get_result();
    ?>

    <section class="selection-hero gallery-list-hero" id="about">
        <p class="selection-label">Galeria</p>

        <h1>Wybrane prace</h1>

        <p>
            Przeglądaj prace zgodne z wybranymi filtrami albo zmień kategorię, przedmiot lub semestr.
        </p>
    </section>

    <section class="gallery-filters" id="filters">
        <div class="filters-heading">
            <h2>Filtry</h2>
            <p>Możesz zawęzić wyniki według tytułu, autora, kategorii, przedmiotu lub semestru.</p>
        </div>

        <form method="GET" class="filter-form">
            <input type="hidden" name="view" value="works">

            <div class="filter-group search-group">
                <label>Szukaj</label>
                <input 
                    type="text" 
                    name="search" 
                    placeholder="Tytuł, autor lub opis"
                    value="<?php echo htmlspecialchars($search); ?>"
                >
            </div>

            <div class="filter-group">
                <label>Kategoria</label>
                <select name="category_id">
                    <option value="">Wszystkie</option>

                    <?php while ($category = $categories_filter->fetch_assoc()): ?>
                        <option 
                            value="<?php echo htmlspecialchars($category["id"]); ?>"
                            <?php if ($category_filter == $category["id"]) echo "selected"; ?>
                        >
                            <?php echo htmlspecialchars($category["name"]); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="filter-group">
                <label>Przedmiot</label>
                <select name="subject_id">
                    <option value="">Wszystkie</option>

                    <?php while ($subject = $subjects_filter->fetch_assoc()): ?>
                        <option 
                            value="<?php echo htmlspecialchars($subject["id"]); ?>"
                            <?php if ($subject_filter == $subject["id"]) echo "selected"; ?>
                        >
                            <?php echo htmlspecialchars($subject["name"]); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="filter-group">
                <label>Semestr</label>
                <select name="semester_id">
                    <option value="">Wszystkie</option>

                    <?php while ($semester = $semesters_filter->fetch_assoc()): ?>
                        <option 
                            value="<?php echo htmlspecialchars($semester["id"]); ?>"
                            <?php if ($semester_filter == $semester["id"]) echo "selected"; ?>
                        >
                            <?php echo htmlspecialchars($semester["name"]); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <?php
    $toggle_featured_query = [
        "view" => "works"
    ];

    if (!empty($search)) {
        $toggle_featured_query["search"] = $search;
    }

    if (!empty($category_filter)) {
        $toggle_featured_query["category_id"] = $category_filter;
    }

    if (!empty($subject_filter)) {
        $toggle_featured_query["subject_id"] = $subject_filter;
    }

    if (!empty($semester_filter)) {
        $toggle_featured_query["semester_id"] = $semester_filter;
    }

    if (!$featured_filter) {
        $toggle_featured_query["featured"] = 1;
    }

    $toggle_featured_url = "gallery.php?" . http_build_query($toggle_featured_query);
?>

<a 
    href="<?php echo htmlspecialchars($toggle_featured_url); ?>" 
    class="featured-button <?php if ($featured_filter) echo 'active'; ?>"
>
    <?php echo $featured_filter ? "★ Wyróżnione aktywne" : "☆ Wyróżnione"; ?>
</a>

            <div class="filter-actions">
                <button type="submit">Filtruj</button>
                <a href="gallery.php?view=works">Wyczyść</a>
            </div>
        </form>
    </section>

    <section class="gallery-grid-section" id="works">
        <div class="section-heading">
            <p class="section-kicker">Projekty</p>
            <h2>Dodane prace</h2>
        </div>

        <div class="selection-back gallery-back">
            <a href="gallery.php">← Wróć do wyboru kategorii</a>
        </div>

        <?php if ($works && $works->num_rows > 0): ?>
            <div class="gallery-grid">

                <?php while ($work = $works->fetch_assoc()): ?>
                    <?php
                        $video_url = $work["video_url"];
                        $thumbnail_url = $work["thumbnail_url"];

                        $video_src = getMediaPath($video_url);
                        $thumbnail_src = getMediaPath($thumbnail_url);

                        $embed_url = getEmbedUrl($video_url);
                        $modal_id = "work-modal-" . intval($work["id"]);
                    ?>

                    <article class="work-card">
                        <div class="work-media">
                            <?php if (!empty($thumbnail_src)): ?>
                                <img 
                                    src="<?php echo htmlspecialchars($thumbnail_src); ?>" 
                                    alt="Miniatura pracy: <?php echo htmlspecialchars($work["title"]); ?>"
                                >
                            <?php elseif (!empty($video_src) && isDirectVideo($video_url)): ?>
                                <video muted>
                                    <source src="<?php echo htmlspecialchars($video_src); ?>">
                                </video>
                            <?php else: ?>
                                <div class="work-placeholder">
                                    Brak miniatury
                                </div>
                            <?php endif; ?>

                            <?php if ($work["is_featured"]): ?>
                                <span class="featured-badge">Wyróżniona</span>
                            <?php endif; ?>
                        </div>

                        <div class="work-content">
                            <div class="work-topline">
                                <p class="work-author">
                                    <?php echo htmlspecialchars($work["author"]); ?>
                                </p>
                            </div>

                            <h2><?php echo htmlspecialchars($work["title"]); ?></h2>

                            <div class="work-meta">
                                <span><?php echo htmlspecialchars($work["category_name"] ?? "Brak kategorii"); ?></span>
                                <span><?php echo htmlspecialchars($work["semester_name"] ?? "Brak semestru"); ?></span>
                                <span><?php echo htmlspecialchars($work["subject_name"] ?? "Brak przedmiotu"); ?></span>
                            </div>

                            <?php if (!empty($work["description"])): ?>
                                <p class="work-description">
                                    <?php echo htmlspecialchars(shortText($work["description"], 170)); ?>
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($video_url) || !empty($thumbnail_src)): ?>
                                <button 
                                    type="button" 
                                    class="work-modal-open"
                                    data-modal-target="<?php echo $modal_id; ?>"
                                >
                                    Zobacz pracę
                                </button>

                                <dialog class="work-modal" id="<?php echo $modal_id; ?>">
                                    <div class="work-modal-inner">
                                        <button 
                                            type="button" 
                                            class="work-modal-close"
                                            data-modal-close
                                            aria-label="Zamknij podgląd"
                                        >
                                            ×
                                        </button>

                                        <div class="work-modal-media">
                                            <?php if (!empty($video_url)): ?>

                                                <?php if (isDirectVideo($video_url)): ?>
                                                    <video class="modal-video-player" controls>
                                                        <source src="<?php echo htmlspecialchars($video_src); ?>">
                                                        Twoja przeglądarka nie obsługuje wideo.
                                                    </video>

                                                <?php elseif ($embed_url): ?>
                                                    <div class="modal-embed-wrapper">
                                                        <iframe 
                                                            src="<?php echo htmlspecialchars($embed_url); ?>" 
                                                            title="<?php echo htmlspecialchars($work["title"]); ?>"
                                                            frameborder="0"
                                                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                                            allowfullscreen>
                                                        </iframe>
                                                    </div>

                                                <?php else: ?>
                                                    <div class="modal-link-box">
                                                        <p>Ten materiał jest dostępny jako zewnętrzny link.</p>
                                                        <a 
                                                            href="<?php echo htmlspecialchars($video_url); ?>" 
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                        >
                                                            Otwórz materiał
                                                        </a>
                                                    </div>
                                                <?php endif; ?>

                                            <?php elseif (!empty($thumbnail_src)): ?>
                                                <img 
                                                    class="modal-image-preview"
                                                    src="<?php echo htmlspecialchars($thumbnail_src); ?>" 
                                                    alt="Podgląd pracy: <?php echo htmlspecialchars($work["title"]); ?>"
                                                >
                                            <?php endif; ?>
                                        </div>

                                        <div class="work-modal-content">
                                            <p class="modal-author">
                                                <?php echo htmlspecialchars($work["author"]); ?>
                                            </p>

                                            <h2>
                                                <?php echo htmlspecialchars($work["title"]); ?>
                                            </h2>

                                            <div class="work-meta modal-meta">
                                                <span><?php echo htmlspecialchars($work["category_name"] ?? "Brak kategorii"); ?></span>
                                                <span><?php echo htmlspecialchars($work["semester_name"] ?? "Brak semestru"); ?></span>
                                                <span><?php echo htmlspecialchars($work["subject_name"] ?? "Brak przedmiotu"); ?></span>
                                            </div>

                                            <?php if (!empty($work["description"])): ?>
                                                <p class="modal-description">
                                                    <?php echo nl2br(htmlspecialchars($work["description"])); ?>
                                                </p>
                                            <?php else: ?>
                                                <p class="modal-description">
                                                    Brak dodatkowego opisu pracy.
                                                </p>
                                            <?php endif; ?>

                                            <?php if (!empty($video_url) && !isDirectVideo($video_url) && !$embed_url): ?>
                                                <a 
                                                    class="modal-external-link"
                                                    href="<?php echo htmlspecialchars($video_url); ?>" 
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    Otwórz materiał w nowej karcie
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </dialog>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endwhile; ?>

            </div>
        <?php else: ?>
            <div class="empty-gallery">
                <h2>Brak prac do wyświetlenia</h2>
                <p>Nie znaleziono prac pasujących do wybranych filtrów.</p>
            </div>
        <?php endif; ?>
    </section>

<?php endif; ?>

</main>

<footer class="gallery-footer">
    <p>Galeria prac studenckich — Akademia WIT</p>
</footer>

<script>
    document.querySelectorAll(".selection-row, .selection-back a, .site-nav a").forEach(function(link) {
        link.addEventListener("click", function(event) {
            const href = link.getAttribute("href");

            if (!href) {
                return;
            }

            if (href.startsWith("#")) {
                return;
            }

            if (link.target === "_blank") {
                return;
            }

            event.preventDefault();

            document.body.classList.add("page-leaving");

            setTimeout(function() {
                window.location.href = href;
            }, 800);
        });
    });

    function stopModalMedia(modal) {
        const videos = modal.querySelectorAll("video");

        videos.forEach(function(video) {
            video.pause();
        });

        const iframes = modal.querySelectorAll("iframe");

        iframes.forEach(function(iframe) {
            const currentSrc = iframe.src;
            iframe.src = currentSrc;
        });
    }

    function setModalStartPosition(modal, card) {
        const rect = card.getBoundingClientRect();

        modal.style.setProperty("--start-left", rect.left + "px");
        modal.style.setProperty("--start-top", rect.top + "px");
        modal.style.setProperty("--start-width", rect.width + "px");
        modal.style.setProperty("--start-height", rect.height + "px");
    }

    function openModal(modal, button) {
        const card = button.closest(".work-card");

        if (card) {
            setModalStartPosition(modal, card);
        }

        modal.showModal();

        requestAnimationFrame(function() {
            modal.classList.add("is-open");
            document.body.classList.add("modal-open");
        });
    }

    function closeModal(modal) {
        modal.classList.remove("is-open");
        document.body.classList.remove("modal-open");
        stopModalMedia(modal);

        setTimeout(function() {
            if (modal.open) {
                modal.close();
            }
        }, 320);
    }

    document.querySelectorAll(".work-modal-open").forEach(function(button) {
        button.addEventListener("click", function() {
            const modalId = button.getAttribute("data-modal-target");
            const modal = document.getElementById(modalId);

            if (modal) {
                openModal(modal, button);
            }
        });
    });

    document.querySelectorAll(".work-modal").forEach(function(modal) {
        const closeButton = modal.querySelector("[data-modal-close]");

        if (closeButton) {
            closeButton.addEventListener("click", function() {
                closeModal(modal);
            });
        }

        modal.addEventListener("click", function(event) {
            if (event.target === modal) {
                closeModal(modal);
            }
        });

        modal.addEventListener("cancel", function(event) {
            event.preventDefault();
            closeModal(modal);
        });
    });
</script>

</body>
</html>
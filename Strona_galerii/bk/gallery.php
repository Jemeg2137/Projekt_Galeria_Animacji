<?php
require_once "../db.php";

/*
|--------------------------------------------------------------------------
| Galeria prac studenckich
|--------------------------------------------------------------------------
| Plik obsługuje publiczną część galerii:
| - stronę startową z kategoriami,
| - wybór przedmiotów i semestrów,
| - widok wszystkich prac,
| - osobny widok prowadzących.
*/

$view = $_GET["view"] ?? "categories";

$search = trim($_GET["search"] ?? "");
$category_filter = $_GET["category_id"] ?? "";
$subject_filter = $_GET["subject_id"] ?? "";
$semester_filter = $_GET["semester_id"] ?? "";
$featured_filter = isset($_GET["featured"]) ? 1 : 0;

/* =========================
   HELPERS
========================= */

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function formatNumber($number) {
    return str_pad((string)$number, 2, "0", STR_PAD_LEFT);
}

function shortText($text, $limit = 170) {
    $text = trim((string)$text);

    if ($text === "") {
        return "";
    }

    if (function_exists("mb_strimwidth")) {
        return mb_strimwidth($text, 0, $limit, "...");
    }

    return strlen($text) > $limit ? substr($text, 0, $limit) . "..." : $text;
}

function isDirectVideo($url) {
    return preg_match('/\.(mp4|webm|ogg)(\?.*)?$/i', (string)$url);
}

function getMediaPath($url) {
    if (empty($url)) {
        return "";
    }

    /*
        Galeria znajduje się w folderze Strona_galerii.
        Pliki prac uploadowane przez panel są zapisywane w katalogu głównym projektu /uploads,
        dlatego w widoku galerii potrzebują ścieżki ../uploads/...
    */
    if (strpos($url, "uploads/") === 0) {
        return "../" . $url;
    }

    return $url;
}

function getYoutubeEmbedUrl($url) {
    if (preg_match('/youtube\.com\/watch\?v=([^&]+)/', (string)$url, $matches)) {
        return "https://www.youtube.com/embed/" . $matches[1];
    }

    if (preg_match('/youtu\.be\/([^?]+)/', (string)$url, $matches)) {
        return "https://www.youtube.com/embed/" . $matches[1];
    }

    if (preg_match('/youtube\.com\/shorts\/([^?]+)/', (string)$url, $matches)) {
        return "https://www.youtube.com/embed/" . $matches[1];
    }

    return null;
}

function getVimeoEmbedUrl($url) {
    if (preg_match('/vimeo\.com\/([0-9]+)/', (string)$url, $matches)) {
        return "https://player.vimeo.com/video/" . $matches[1];
    }

    return null;
}

function getEmbedUrl($url) {
    return getYoutubeEmbedUrl($url) ?: getVimeoEmbedUrl($url);
}

function tableExists($conn, $table_name) {
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS table_count
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = ?
    ");

    $stmt->bind_param("s", $table_name);
    $stmt->execute();

    $result = $stmt->get_result()->fetch_assoc();

    return !empty($result["table_count"]);
}

function fetchAllRows($result) {
    $rows = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }

    return $rows;
}

function getSelectedName($items, $selected_id, $default = "Wszystkie") {
    foreach ($items as $item) {
        if ((string)$selected_id === (string)$item["id"]) {
            return $item["name"];
        }
    }

    return $default;
}

function buildWorkFilterUrl($changes = []) {
    $query = $_GET;
    $query["view"] = "works";

    foreach ($changes as $key => $value) {
        if ($value === "" || $value === null) {
            unset($query[$key]);
        } else {
            $query[$key] = $value;
        }
    }

    return "gallery.php?" . http_build_query($query);
}

function renderHero($label, $title, $description, $extra_class = "") {
    ?>
    <section class="selection-hero <?php echo h($extra_class); ?>" id="about">
        <p class="selection-label"><?php echo h($label); ?></p>
        <h1><?php echo h($title); ?></h1>
        <p><?php echo h($description); ?></p>
    </section>
    <?php
}

function renderSelectionRow($url, $number, $label, $title, $description = "", $extra_class = "") {
    ?>
    <a class="selection-row <?php echo h($extra_class); ?>" href="<?php echo h($url); ?>">
        <span class="selection-number"><?php echo h($number); ?></span>

        <div class="selection-row-content">
            <span><?php echo h($label); ?></span>
            <strong><?php echo h($title); ?></strong>

            <?php if (!empty($description)): ?>
                <small><?php echo h($description); ?></small>
            <?php endif; ?>
        </div>

        <span class="selection-arrow">Zobacz →</span>
    </a>
    <?php
}

function getTeacherDisplayName($work) {
    if (empty($work["teacher_full_name"])) {
        return "";
    }

    return trim((!empty($work["teacher_title"]) ? $work["teacher_title"] . " " : "") . $work["teacher_full_name"]);
}

function renderWorkModal($work, $modal_id) {
    $video_url = $work["video_url"] ?? "";
    $thumbnail_url = $work["thumbnail_url"] ?? "";

    $video_src = getMediaPath($video_url);
    $thumbnail_src = getMediaPath($thumbnail_url);
    $embed_url = getEmbedUrl($video_url);
    $teacher_display_name = getTeacherDisplayName($work);
    ?>
    <dialog class="work-modal" id="<?php echo h($modal_id); ?>">
        <div class="work-modal-inner">
            <button type="button" class="work-modal-close" data-modal-close aria-label="Zamknij podgląd">
                ×
            </button>

            <div class="work-modal-media">
                <?php if (!empty($video_url)): ?>

                    <?php if (isDirectVideo($video_url)): ?>
                        <video class="modal-video-player" controls>
                            <source src="<?php echo h($video_src); ?>">
                            Twoja przeglądarka nie obsługuje wideo.
                        </video>

                    <?php elseif ($embed_url): ?>
                        <div class="modal-embed-wrapper">
                            <iframe
                                src="<?php echo h($embed_url); ?>"
                                title="<?php echo h($work["title"] ?? "Podgląd pracy"); ?>"
                                frameborder="0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                allowfullscreen>
                            </iframe>
                        </div>

                    <?php else: ?>
                        <div class="modal-link-box">
                            <p>Ten materiał jest dostępny jako zewnętrzny link.</p>
                            <a href="<?php echo h($video_url); ?>" target="_blank" rel="noopener noreferrer">
                                Otwórz materiał
                            </a>
                        </div>
                    <?php endif; ?>

                <?php elseif (!empty($thumbnail_src)): ?>
                    <img
                        class="modal-image-preview"
                        src="<?php echo h($thumbnail_src); ?>"
                        alt="Podgląd pracy: <?php echo h($work["title"] ?? ""); ?>"
                    >
                <?php endif; ?>
            </div>

            <div class="work-modal-content">
                <p class="modal-author"><?php echo h($work["author"] ?? ""); ?></p>
                <h2><?php echo h($work["title"] ?? ""); ?></h2>

                <div class="work-meta modal-meta">
                    <span><?php echo h($work["category_name"] ?? "Brak kategorii"); ?></span>
                    <span><?php echo h($work["semester_name"] ?? "Brak semestru"); ?></span>
                    <span><?php echo h($work["subject_name"] ?? "Brak przedmiotu"); ?></span>

                    <?php if (!empty($teacher_display_name)): ?>
                        <span>Prowadzący: <?php echo h($teacher_display_name); ?></span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($work["description"])): ?>
                    <p class="modal-description">
                        <?php echo nl2br(h($work["description"])); ?>
                    </p>
                <?php else: ?>
                    <p class="modal-description">Brak dodatkowego opisu pracy.</p>
                <?php endif; ?>

                <?php if (!empty($video_url) && $embed_url): ?>
                    <div class="modal-actions">
                        <a class="modal-external-link" href="<?php echo h($video_url); ?>" target="_blank" rel="noopener noreferrer">
                            Otwórz film w YouTube →
                        </a>
                    </div>
                <?php elseif (!empty($video_url) && !isDirectVideo($video_url) && !$embed_url): ?>
                    <div class="modal-actions">
                        <a class="modal-external-link" href="<?php echo h($video_url); ?>" target="_blank" rel="noopener noreferrer">
                            Otwórz materiał w nowej karcie →
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </dialog>
    <?php
}

function renderWorkCard($work, $context = "gallery") {
    $is_home = $context === "home";
    $card_class = $is_home ? "home-featured-card" : "work-card";
    $media_class = $is_home ? "home-featured-media" : "work-media";
    $content_class = $is_home ? "home-featured-content" : "work-content";
    $modal_id = ($is_home ? "home-work-modal-" : "work-modal-") . intval($work["id"]);

    $video_url = $work["video_url"] ?? "";
    $thumbnail_url = $work["thumbnail_url"] ?? "";
    $video_src = getMediaPath($video_url);
    $thumbnail_src = getMediaPath($thumbnail_url);
    ?>
    <article class="<?php echo h($card_class); ?>">
        <div class="<?php echo h($media_class); ?>">
            <?php if (!empty($thumbnail_src)): ?>
                <img
                    src="<?php echo h($thumbnail_src); ?>"
                    alt="Miniatura pracy: <?php echo h($work["title"] ?? ""); ?>"
                >
            <?php elseif (!empty($video_src) && isDirectVideo($video_url)): ?>
                <video muted>
                    <source src="<?php echo h($video_src); ?>">
                </video>
            <?php else: ?>
                <div class="work-placeholder">Brak miniatury</div>
            <?php endif; ?>

            <?php if (!empty($work["is_featured"])): ?>
                <span class="featured-badge">Wyróżniona</span>
            <?php endif; ?>
        </div>

        <div class="<?php echo h($content_class); ?>">
            <p class="work-author"><?php echo h($work["author"] ?? ""); ?></p>

            <<?php echo $is_home ? "h3" : "h2"; ?>>
                <?php echo h($work["title"] ?? ""); ?>
            </<?php echo $is_home ? "h3" : "h2"; ?>>

            <div class="work-meta">
                <span><?php echo h($work["category_name"] ?? "Brak kategorii"); ?></span>
                <span><?php echo h($work["semester_name"] ?? "Brak semestru"); ?></span>
                <span><?php echo h($work["subject_name"] ?? "Brak przedmiotu"); ?></span>
            </div>

            <?php if (!empty($work["description"])): ?>
                <p class="work-description">
                    <?php echo h(shortText($work["description"], $is_home ? 120 : 170)); ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($video_url) || !empty($thumbnail_src)): ?>
                <button type="button" class="work-modal-open" data-modal-target="<?php echo h($modal_id); ?>">
                    Zobacz pracę
                </button>

                <?php renderWorkModal($work, $modal_id); ?>
            <?php endif; ?>
        </div>
    </article>
    <?php
}

/* =========================
   DATA
========================= */

$categories = $conn->query("SELECT id, name, description FROM categories ORDER BY name ASC");

$featured_home_stmt = $conn->prepare("
    SELECT
        works.id,
        works.title,
        works.author,
        works.description,
        works.video_url,
        works.thumbnail_url,
        works.is_featured,
        works.created_at,
        teachers.full_name AS teacher_full_name,
        teachers.title AS teacher_title,
        categories.name AS category_name,
        semesters.name AS semester_name,
        subjects.name AS subject_name
    FROM works
    LEFT JOIN categories ON works.category_id = categories.id
    LEFT JOIN semesters ON works.semester_id = semesters.id
    LEFT JOIN subjects ON works.subject_id = subjects.id
    LEFT JOIN teachers ON works.teacher_id = teachers.id
    WHERE works.is_featured = 1
      AND works.is_published = 1
    ORDER BY works.created_at DESC
    LIMIT 3
");
$featured_home_stmt->execute();
$featured_home_works = $featured_home_stmt->get_result();

$teachers_table_exists = tableExists($conn, "teachers");
$teachers_result = null;

if ($teachers_table_exists && $view === "teachers") {
    $teachers_stmt = $conn->prepare("
        SELECT
            id,
            full_name,
            title,
            photo_url,
            bio,
            specialization,
            profile_url,
            is_visible,
            created_at
        FROM teachers
        WHERE is_visible = 1
        ORDER BY full_name ASC
    ");
    $teachers_stmt->execute();
    $teachers_result = $teachers_stmt->get_result();
}

$selected_category = null;
$selected_subject = null;

if (!empty($category_filter)) {
    $stmt = $conn->prepare("SELECT id, name, description FROM categories WHERE id = ?");
    $stmt->bind_param("i", $category_filter);
    $stmt->execute();
    $selected_category = $stmt->get_result()->fetch_assoc();
}

if (!empty($subject_filter)) {
    $stmt = $conn->prepare("
        SELECT
            id,
            name,
            semester_id,
            subject_description,
            competencies,
            work_types,
            semester_count,
            class_character
        FROM subjects
        WHERE id = ?
    ");
    $stmt->bind_param("i", $subject_filter);
    $stmt->execute();
    $selected_subject = $stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galeria animacji studenckich</title>
    <link rel="icon" type="image/png" href="favicon.png">
    <link rel="stylesheet" href="gallery.css">
</head>

<body class="gallery-page" id="top">

<header class="site-header">
    <a class="site-brand" href="https://www.wit.edu.pl/" target="_blank" rel="noopener noreferrer" aria-label="Strona Akademii WIT">
        <img src="wit-logo.png" alt="Logo Akademii WIT" class="wit-logo">
    </a>

    <nav class="site-nav">
    <a href="gallery.php">Start</a>
    <a href="gallery.php?view=works">Wszystkie prace</a>
    <a href="gallery.php?view=teachers">Prowadzący</a>
    <a href="https://www.wit.edu.pl/" target="_blank" rel="noopener noreferrer">Akademia WIT</a>
    <a href="#top" class="nav-back-top">↑ Góra</a>
</nav>
</header>

<main class="selection-page">

<?php if ($view === "categories"): ?>

    <?php
        renderHero(
            "Galeria prac studenckich",
            "Galeria animacji",
            "Wybierz kategorię, aby przejść do prac studentów z obszaru animacji, filmu, motion designu, multimediów i grafiki."
        );
    ?>

    <section class="selection-list">
        <?php renderSelectionRow("gallery.php?view=works", "00", "Wszystkie", "Przeglądaj wszystkie prace", "Zobacz pełną galerię bez filtrowania.", "all-row"); ?>

        <?php $counter = 1; ?>
        <?php while ($category = $categories->fetch_assoc()): ?>
            <?php
                renderSelectionRow(
                    "gallery.php?view=subjects&category_id=" . $category["id"],
                    formatNumber($counter),
                    "Kategoria",
                    $category["name"],
                    $category["description"] ?? ""
                );
                $counter++;
            ?>
        <?php endwhile; ?>
    </section>

    <?php if ($featured_home_works && $featured_home_works->num_rows > 0): ?>
        <section class="home-featured-section">
            <div class="section-heading home-featured-heading">
                <p class="section-kicker">Wyróżnione</p>
                <h2>Wyróżnione prace</h2>
                <p class="home-featured-intro">
                    Wybrane realizacje studentów dostępne od razu po wejściu do galerii.
                </p>
            </div>

            <div class="home-featured-grid">
                <?php while ($work = $featured_home_works->fetch_assoc()): ?>
                    <?php renderWorkCard($work, "home"); ?>
                <?php endwhile; ?>
            </div>

            <div class="home-featured-actions">
                <a href="gallery.php?view=works&featured=1">Zobacz wszystkie wyróżnione →</a>
            </div>
        </section>
    <?php endif; ?>

<?php endif; ?>


<?php if ($view === "teachers"): ?>

    <?php
        renderHero(
            "Prowadzący",
            "Prowadzący zajęcia",
            "Poznaj osoby prowadzące zajęcia związane z animacją, grafiką, multimediami i projektowaniem wizualnym.",
            "teachers-page-hero"
        );
    ?>

    <section class="teachers-section teachers-page-section" id="teachers">
        <?php if (!$teachers_table_exists): ?>
            <div class="empty-gallery">
                <h2>Brak tabeli prowadzących</h2>
                <p>
                    Aby wyświetlać prowadzących, utwórz w bazie danych tabelę <strong>teachers</strong>.
                </p>
            </div>

        <?php elseif ($teachers_result && $teachers_result->num_rows > 0): ?>
            <div class="teachers-grid">
                <?php while ($teacher = $teachers_result->fetch_assoc()): ?>
                    <?php
                        $teacher_photo = getMediaPath($teacher["photo_url"] ?? "");
                        $teacher_name = trim(($teacher["title"] ? $teacher["title"] . " " : "") . $teacher["full_name"]);
                        $specializations = [];

                        if (!empty($teacher["specialization"])) {
                            $specializations = array_filter(array_map("trim", explode(",", $teacher["specialization"])));
                        }
                    ?>

                    <article class="teacher-card">
                        <?php if (!empty($teacher_photo)): ?>
                            <div class="teacher-photo">
                                <img
                                    src="<?php echo h($teacher_photo); ?>"
                                    alt="Zdjęcie prowadzącego: <?php echo h($teacher_name); ?>"
                                >
                            </div>
                        <?php else: ?>
                            <div class="teacher-photo teacher-photo-placeholder">
                                <span><?php echo h(function_exists("mb_substr") ? mb_substr($teacher["full_name"], 0, 1) : substr($teacher["full_name"], 0, 1)); ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="teacher-content">
                            <p class="teacher-role">Prowadzący zajęcia</p>
                            <h3><?php echo h($teacher_name); ?></h3>

                            <?php if (!empty($teacher["bio"])): ?>
                                <p><?php echo nl2br(h($teacher["bio"])); ?></p>
                            <?php else: ?>
                                <p>Bio prowadzącego nie zostało jeszcze uzupełnione.</p>
                            <?php endif; ?>

                            <?php if (!empty($specializations)): ?>
                                <div class="teacher-tags">
                                    <?php foreach ($specializations as $specialization): ?>
                                        <span><?php echo h($specialization); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($teacher["profile_url"])): ?>
                                <a class="teacher-link" href="<?php echo h($teacher["profile_url"]); ?>" target="_blank" rel="noopener noreferrer">
                                    Portfolio / profil →
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endwhile; ?>
            </div>

        <?php else: ?>
            <div class="empty-gallery">
                <h2>Brak prowadzących do wyświetlenia</h2>
                <p>Lista prowadzących nie została jeszcze uzupełniona w panelu administratora.</p>
            </div>
        <?php endif; ?>
    </section>

<?php endif; ?>


<?php if ($view === "subjects" && $selected_category): ?>

    <?php
        $subjects_stmt = $conn->prepare("
            SELECT DISTINCT subjects.id, subjects.name
            FROM subjects
            INNER JOIN works ON works.subject_id = subjects.id
            WHERE works.category_id = ?
              AND works.is_published = 1
            ORDER BY subjects.name ASC
        ");
        $subjects_stmt->bind_param("i", $category_filter);
        $subjects_stmt->execute();
        $subjects_result = $subjects_stmt->get_result();

        renderHero(
            "Wybrana kategoria",
            $selected_category["name"],
            "Wybierz przedmiot przypisany do tej kategorii albo przejdź od razu do wszystkich prac z wybranego obszaru."
        );
    ?>

    <section class="selection-list">
        <?php
            renderSelectionRow(
                "gallery.php?view=works&category_id=" . h($category_filter),
                "00",
                "Wszystkie",
                "Przeglądaj wszystkie prace z tej kategorii",
                "Bez wybierania przedmiotu i semestru.",
                "all-row"
            );
        ?>

        <?php if ($subjects_result && $subjects_result->num_rows > 0): ?>
            <?php $counter = 1; ?>
            <?php while ($subject = $subjects_result->fetch_assoc()): ?>
                <?php
                    renderSelectionRow(
                        "gallery.php?view=semesters&category_id=" . h($category_filter) . "&subject_id=" . h($subject["id"]),
                        formatNumber($counter),
                        "Przedmiot",
                        $subject["name"]
                    );
                    $counter++;
                ?>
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
            WHERE works.category_id = ?
              AND works.subject_id = ?
              AND works.is_published = 1
            ORDER BY semesters.semester_number ASC
        ");
        $semesters_stmt->bind_param("ii", $category_filter, $subject_filter);
        $semesters_stmt->execute();
        $semesters_result = $semesters_stmt->get_result();

        renderHero(
            $selected_category["name"],
            $selected_subject["name"],
            "Wybierz semestr albo wyświetl wszystkie prace z tego przedmiotu."
        );

        $has_subject_details =
            !empty($selected_subject["subject_description"]) ||
            !empty($selected_subject["competencies"]) ||
            !empty($selected_subject["work_types"]) ||
            !empty($selected_subject["semester_count"]) ||
            !empty($selected_subject["class_character"]);
    ?>

    <?php if ($has_subject_details): ?>
        <section class="subject-info-box">
            <div class="subject-info-header">
                <p class="section-kicker">Informacje o przedmiocie</p>
                <h2>Opis przedmiotu lub obszaru</h2>
            </div>

            <div class="subject-info-grid">
                <?php if (!empty($selected_subject["subject_description"])): ?>
                    <article class="subject-info-item">
                        <h3>Czego dotyczy przedmiot lub obszar?</h3>
                        <p><?php echo nl2br(h($selected_subject["subject_description"])); ?></p>
                    </article>
                <?php endif; ?>

                <?php if (!empty($selected_subject["competencies"])): ?>
                    <article class="subject-info-item">
                        <h3>Jakie kompetencje rozwijają studenci?</h3>
                        <p><?php echo nl2br(h($selected_subject["competencies"])); ?></p>
                    </article>
                <?php endif; ?>

                <?php if (!empty($selected_subject["work_types"])): ?>
                    <article class="subject-info-item">
                        <h3>Jakie typy prac powstają w ramach zajęć?</h3>
                        <p><?php echo nl2br(h($selected_subject["work_types"])); ?></p>
                    </article>
                <?php endif; ?>

                <?php if (!empty($selected_subject["semester_count"])): ?>
                    <article class="subject-info-item subject-info-small">
                        <h3>Na ilu semestrach realizowany jest przedmiot?</h3>
                        <p><?php echo h($selected_subject["semester_count"]); ?></p>
                    </article>
                <?php endif; ?>

                <?php if (!empty($selected_subject["class_character"])): ?>
                    <article class="subject-info-item subject-info-small">
                        <h3>Jaki jest charakter zajęć?</h3>
                        <p><?php echo h($selected_subject["class_character"]); ?></p>
                    </article>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="selection-list">
        <?php
            renderSelectionRow(
                "gallery.php?view=works&category_id=" . h($category_filter) . "&subject_id=" . h($subject_filter),
                "00",
                "Wszystkie",
                "Przeglądaj wszystkie prace z tego przedmiotu",
                "Bez filtrowania po semestrze.",
                "all-row"
            );
        ?>

        <?php if ($semesters_result && $semesters_result->num_rows > 0): ?>
            <?php $counter = 1; ?>
            <?php while ($semester = $semesters_result->fetch_assoc()): ?>
                <?php
                    renderSelectionRow(
                        "gallery.php?view=works&category_id=" . h($category_filter) . "&subject_id=" . h($subject_filter) . "&semester_id=" . h($semester["id"]),
                        formatNumber($counter),
                        "Semestr",
                        $semester["name"]
                    );
                    $counter++;
                ?>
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
        <a href="gallery.php?view=subjects&category_id=<?php echo h($category_filter); ?>">
            ← Wróć do przedmiotów
        </a>
    </div>

<?php endif; ?>


<?php if ($view === "works"): ?>

    <?php
        $categories_list = fetchAllRows($conn->query("SELECT id, name FROM categories ORDER BY name ASC"));
        $subjects_list = fetchAllRows($conn->query("SELECT id, name FROM subjects ORDER BY name ASC"));
        $semesters_list = fetchAllRows($conn->query("SELECT id, name FROM semesters ORDER BY semester_number ASC"));

        $selected_category_name = getSelectedName($categories_list, $category_filter);
        $selected_subject_name = getSelectedName($subjects_list, $subject_filter);
        $selected_semester_name = getSelectedName($semesters_list, $semester_filter);

        $sql = "
            SELECT
                works.id,
                works.title,
                works.author,
                works.description,
                works.video_url,
                works.thumbnail_url,
                works.is_featured,
                works.is_published,
                works.created_at,
                teachers.full_name AS teacher_full_name,
                teachers.title AS teacher_title,
                categories.name AS category_name,
                semesters.name AS semester_name,
                subjects.name AS subject_name
            FROM works
            LEFT JOIN categories ON works.category_id = categories.id
            LEFT JOIN semesters ON works.semester_id = semesters.id
            LEFT JOIN subjects ON works.subject_id = subjects.id
            LEFT JOIN teachers ON works.teacher_id = teachers.id
            WHERE works.is_published = 1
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

        $toggle_featured_query = ["view" => "works"];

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

    <?php
        renderHero(
            "Galeria",
            "Wybrane prace",
            "Przeglądaj prace zgodne z wybranymi filtrami albo zmień kategorię, przedmiot lub semestr.",
            "gallery-list-hero"
        );
    ?>

    <section class="gallery-filters" id="filters">
        <div class="filters-heading">
            <h2>Filtry</h2>
            <p>Możesz zawęzić wyniki według tytułu, autora, kategorii, przedmiotu lub semestru.</p>
        </div>

        <form method="GET" class="filter-form">
            <input type="hidden" name="view" value="works">

            <?php if (!empty($category_filter)): ?>
                <input type="hidden" name="category_id" value="<?php echo h($category_filter); ?>">
            <?php endif; ?>

            <?php if (!empty($subject_filter)): ?>
                <input type="hidden" name="subject_id" value="<?php echo h($subject_filter); ?>">
            <?php endif; ?>

            <?php if (!empty($semester_filter)): ?>
                <input type="hidden" name="semester_id" value="<?php echo h($semester_filter); ?>">
            <?php endif; ?>

            <?php if ($featured_filter): ?>
                <input type="hidden" name="featured" value="1">
            <?php endif; ?>

            <div class="filter-group search-group">
                <label>Szukaj</label>
                <input type="text" name="search" placeholder="Tytuł, autor lub opis" value="<?php echo h($search); ?>">
            </div>

            <div class="filter-group custom-filter">
                <label>Kategoria</label>
                <div class="custom-select">
                    <button type="button" class="custom-select-toggle">
                        <span><?php echo h($selected_category_name); ?></span>
                        <strong>⌄</strong>
                    </button>

                    <div class="custom-select-menu">
                        <a href="<?php echo h(buildWorkFilterUrl(["category_id" => ""])); ?>" class="custom-option <?php if (empty($category_filter)) echo "active"; ?>">
                            Wszystkie
                        </a>

                        <?php foreach ($categories_list as $category): ?>
                            <a href="<?php echo h(buildWorkFilterUrl(["category_id" => $category["id"]])); ?>" class="custom-option <?php if ($category_filter == $category["id"]) echo "active"; ?>">
                                <?php echo h($category["name"]); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="filter-group custom-filter">
                <label>Przedmiot</label>
                <div class="custom-select">
                    <button type="button" class="custom-select-toggle">
                        <span><?php echo h($selected_subject_name); ?></span>
                        <strong>⌄</strong>
                    </button>

                    <div class="custom-select-menu">
                        <a href="<?php echo h(buildWorkFilterUrl(["subject_id" => ""])); ?>" class="custom-option <?php if (empty($subject_filter)) echo "active"; ?>">
                            Wszystkie
                        </a>

                        <?php foreach ($subjects_list as $subject): ?>
                            <a href="<?php echo h(buildWorkFilterUrl(["subject_id" => $subject["id"]])); ?>" class="custom-option <?php if ($subject_filter == $subject["id"]) echo "active"; ?>">
                                <?php echo h($subject["name"]); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="filter-group custom-filter">
                <label>Semestr</label>
                <div class="custom-select">
                    <button type="button" class="custom-select-toggle">
                        <span><?php echo h($selected_semester_name); ?></span>
                        <strong>⌄</strong>
                    </button>

                    <div class="custom-select-menu">
                        <a href="<?php echo h(buildWorkFilterUrl(["semester_id" => ""])); ?>" class="custom-option <?php if (empty($semester_filter)) echo "active"; ?>">
                            Wszystkie
                        </a>

                        <?php foreach ($semesters_list as $semester): ?>
                            <a href="<?php echo h(buildWorkFilterUrl(["semester_id" => $semester["id"]])); ?>" class="custom-option <?php if ($semester_filter == $semester["id"]) echo "active"; ?>">
                                <?php echo h($semester["name"]); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <a href="<?php echo h($toggle_featured_url); ?>" class="featured-button <?php if ($featured_filter) echo "active"; ?>">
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
            <div class="gallery-back selection-back">
                <a href="gallery.php">← Wróć do startu</a>
            </div>

            <p class="section-kicker">Projekty</p>
            <h2>Dodane prace</h2>
        </div>

        <?php if ($works && $works->num_rows > 0): ?>
            <div class="gallery-grid">
                <?php while ($work = $works->fetch_assoc()): ?>
                    <?php renderWorkCard($work, "gallery"); ?>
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

<script src="gallery.js"></script>

</body>
</html>

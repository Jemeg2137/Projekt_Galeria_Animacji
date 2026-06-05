/*
|--------------------------------------------------------------------------
| Public gallery scripts
|--------------------------------------------------------------------------
| - zamykanie stanu rozmycia po powrocie na stronę,
| - custom select w filtrach,
| - animacja przejść między widokami,
| - popup podglądu pracy.
*/

(function () {
    function clearPageState() {
        document.body.classList.remove("page-leaving");
        document.body.classList.remove("modal-open");

        document.querySelectorAll(".work-modal").forEach(function (modal) {
            modal.classList.remove("is-open");

            if (modal.open) {
                modal.close();
            }
        });
    }

    function setupPageRestore() {
        window.addEventListener("pageshow", clearPageState);

        document.addEventListener("DOMContentLoaded", function () {
            document.body.classList.remove("page-leaving");
        });
    }

    function setupCustomSelects() {
        document.querySelectorAll(".custom-select-toggle").forEach(function (button) {
            button.addEventListener("click", function (event) {
                event.stopPropagation();

                const currentSelect = button.closest(".custom-select");

                document.querySelectorAll(".custom-select.open").forEach(function (select) {
                    if (select !== currentSelect) {
                        select.classList.remove("open");
                    }
                });

                currentSelect.classList.toggle("open");
            });
        });

        document.addEventListener("click", function () {
            document.querySelectorAll(".custom-select.open").forEach(function (select) {
                select.classList.remove("open");
            });
        });
    }

    function setupPageTransitions() {
        const transitionLinks = document.querySelectorAll(
            ".selection-row, .selection-back a, .site-nav a, .custom-option, .featured-button, .filter-actions a"
        );

        transitionLinks.forEach(function (link) {
            link.addEventListener("click", function (event) {
                const href = link.getAttribute("href");

                if (!href || href.startsWith("#") || link.target === "_blank") {
                    return;
                }

                event.preventDefault();

                document.body.classList.add("page-leaving");

                setTimeout(function () {
                    window.location.href = href;
                }, 650);
            });
        });
    }

    function stopModalMedia(modal) {
        modal.querySelectorAll("video").forEach(function (video) {
            video.pause();
        });

        modal.querySelectorAll("iframe").forEach(function (iframe) {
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
        const card = button.closest(".work-card, .home-featured-card");
        const inner = modal.querySelector(".work-modal-inner");

        modal.classList.remove("is-open");

        if (card) {
            setModalStartPosition(modal, card);
        } else {
            modal.style.setProperty("--start-left", "50%");
            modal.style.setProperty("--start-top", "50%");
            modal.style.setProperty("--start-width", "320px");
            modal.style.setProperty("--start-height", "240px");
        }

        if (!modal.open) {
            modal.showModal();
        }

        /*
            Wymuszenie pierwszego renderu stanu startowego.
            Dzięki temu przeglądarka widzi najpierw pozycję kafelka,
            a dopiero potem animuje modal do środka ekranu.
        */
        if (inner) {
            inner.getBoundingClientRect();
        }

        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                modal.classList.add("is-open");
                document.body.classList.add("modal-open");
            });
        });
    }

    function closeModal(modal) {
        modal.classList.remove("is-open");
        document.body.classList.remove("modal-open");
        stopModalMedia(modal);

        setTimeout(function () {
            if (modal.open) {
                modal.close();
            }
        }, 420);
    }

    function setupWorkModals() {
        document.querySelectorAll(".work-modal-open").forEach(function (button) {
            button.addEventListener("click", function () {
                const modalId = button.getAttribute("data-modal-target");
                const modal = document.getElementById(modalId);

                if (modal) {
                    openModal(modal, button);
                }
            });
        });

        document.querySelectorAll(".work-modal").forEach(function (modal) {
            const closeButton = modal.querySelector("[data-modal-close]");

            if (closeButton) {
                closeButton.addEventListener("click", function () {
                    closeModal(modal);
                });
            }

            modal.addEventListener("click", function (event) {
                if (event.target === modal) {
                    closeModal(modal);
                }
            });

            modal.addEventListener("cancel", function (event) {
                event.preventDefault();
                closeModal(modal);
            });
        });
    }

    setupPageRestore();
    setupCustomSelects();
    setupPageTransitions();
    setupWorkModals();
})();

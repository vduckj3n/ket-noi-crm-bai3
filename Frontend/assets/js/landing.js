// Menu trang giới thiệu; hủy listener khi AJAX chuyển sang trang khác.
export function initializeLanding() {
    const lifecycle = new AbortController();
    const { signal } = lifecycle;
    document.addEventListener(
        "crm:page-leaving",
        function () {
            return lifecycle.abort();
        },
        {
            once: true,
            signal,
        }
    );
    // Nút menu trong pages/landing.html được Bootstrap Collapse xử lý qua data-bs-toggle.
    // Phần dưới bổ sung đóng menu khi chọn liên kết, nhấn Escape hoặc bấm ngoài thanh điều hướng.
    const toggle = document.querySelector(".menu-toggle");
    const nav = document.querySelector("#main-nav");
    const menu = window.bootstrap.Collapse.getOrCreateInstance(nav, {
        toggle: false,
    });
    function closeMenu() {
        // Nếu đang mở bằng hiệu ứng, chờ mở xong rồi đóng để không bỏ sót Escape.
        if (
            nav.classList.contains("collapsing") &&
            toggle.getAttribute("aria-expanded") === "true"
        ) {
            nav.addEventListener(
                "shown.bs.collapse",
                function () {
                    return menu.hide();
                },
                {
                    once: true,
                }
            );
        } else {
            menu.hide();
        }
    }
    nav.addEventListener("click", function (event) {
        if (event.target.closest("a")) {
            closeMenu();
        }
    });
    document.addEventListener(
        "keydown",
        function (event) {
            if (event.key === "Escape" && toggle.getAttribute("aria-expanded") === "true") {
                closeMenu();
                toggle.focus();
            }
        },
        {
            signal,
        }
    );
    document.addEventListener(
        "click",
        function (event) {
            if (!event.target.closest(".nav-bar")) {
                closeMenu();
            }
        },
        {
            signal,
        }
    );
}

// Sự kiện dùng chung. Nút riêng của mỗi trang nằm trong pages/<tên trang>.js.
import { query, queryAll, closeModal } from "./ui.js";
import { initializeCustomersPage } from "./pages/customers.js";
import { initializeOpportunitiesPage } from "./pages/opportunities.js";
import { initializeCalendarPage } from "./pages/calendar.js";
import { initializeReportsPage } from "./pages/reports.js";
let lifecycle;
function initializeInterface(event) {
  // Hủy sự kiện trên nội dung cũ trước khi khởi tạo trang mới.
  if (lifecycle) {
    lifecycle.abort();
  }
  lifecycle = new AbortController();
  if (!query("#sidebar")) {
    return;
  }
  function listenOnDocument(type, handler) {
    document.addEventListener(type, handler, {
      signal: lifecycle.signal,
    });
  }
  for (const button of queryAll("[data-dismiss-alert]")) {
    button.addEventListener("click", function () {
      button.closest(".alert").remove();
    });
  }
  for (const button of queryAll("[data-close-modal]")) {
    button.addEventListener("click", function () {
      closeModal(button.closest(".modal"));
    });
  }
  for (const modal of queryAll(".modal")) {
    modal.addEventListener("click", function (clickEvent) {
      if (clickEvent.target === modal) {
        closeModal(modal);
      }
    });
  }
  listenOnDocument("keydown", function (keyEvent) {
    if (keyEvent.key === "Escape") {
      for (const modal of queryAll(".modal:not([hidden])")) {
        closeModal(modal);
      }
    }
    if (keyEvent.key !== "Tab") {
      return;
    }

    // Giữ focus trong hộp thoại khi di chuyển bằng Tab hoặc Shift+Tab.
    const modal = query(".modal:not([hidden])");
    if (!modal) {
      return;
    }
    const fields = queryAll(
      "button:not([disabled]),a[href],input:not([type=hidden]),select,textarea",
      modal,
    );
    const firstField = fields[0];
    const lastField = fields[fields.length - 1];
    if (keyEvent.shiftKey && document.activeElement === firstField) {
      keyEvent.preventDefault();
      lastField.focus();
    } else if (!keyEvent.shiftKey && document.activeElement === lastField) {
      keyEvent.preventDefault();
      firstField.focus();
    }
  });

  // Hủy xác nhận thì chặn submit trước khi navigation.js gửi POST.
  for (const form of queryAll("form[data-confirm]")) {
    form.addEventListener("submit", function (submitEvent) {
      if (!confirm(form.dataset.confirm)) {
        submitEvent.preventDefault();
      }
    });
  }
  const menuButton = query("#menu-toggle");
  if (menuButton) {
    menuButton.addEventListener("click", function () {
      query("#sidebar").classList.toggle("open");
      query("#sidebar-backdrop").classList.toggle("open");
    });
  }
  const backdrop = query("#sidebar-backdrop");
  if (backdrop) {
    backdrop.addEventListener(
      "click",
      function () {
        query("#sidebar").classList.remove("open");
        backdrop.classList.remove("open");
      },
      {
        signal: lifecycle.signal,
      },
    );
  }
  // Khởi tạo đúng các nút của trang vừa được dựng xong.
  switch (event.detail.page) {
    case "customers":
      initializeCustomersPage();
      break;
    case "opportunities":
      initializeOpportunitiesPage();
      break;
    case "calendar":
      initializeCalendarPage();
      break;
    case "reports":
      initializeReportsPage(lifecycle.signal);
      break;
  }
}
document.addEventListener("crm:page-leaving", function () {
  if (lifecycle) {
    lifecycle.abort();
  }
});
document.addEventListener("crm:page-loaded", initializeInterface);

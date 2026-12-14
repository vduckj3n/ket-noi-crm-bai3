import {
  requestBackend,
  postForm,
  receiveAndRenderPage,
  usePageStyles,
  removeElement,
} from "./api.js";
import { initializeLanding } from "./landing.js";
import "./pages/overview.js";
import "./pages/customers.js";
import "./pages/opportunities.js";
import "./pages/calendar.js";
import "./pages/reports.js";
import "./pages/login.js";
import "./pages/setup.js";
import "./charts.js";
import "./interface.js";
(function initializeNavigation() {
  const routes = new Set([
    "index.php",
    "customers.php",
    "opportunities.php",
    "calendar.php",
    "reports.php",
    "login.php",
    "setup.php",
  ]);
  const base = new URL("./", location.href);
  const navigationState = {
    renderedUserId: undefined,
    displayedURL: new URL(location.href),
  };
  let pending;
  let submitting = false;
  let queuedPop;
  function internalPage(url) {
    return (
      url.origin === base.origin &&
      url.pathname.startsWith(base.pathname) &&
      (url.pathname === base.pathname ||
        routes.has(url.pathname.slice(base.pathname.length)))
    );
  }
  function showError(message) {
    let status = document.getElementById("navigation-error");
    if (!status) {
      status = document.createElement("div");
      status.id = "navigation-error";
      status.className = "alert error";
      status.setAttribute("role", "alert");
      (
        document.querySelector(".modal:not([hidden]) .modal-body") ||
        document.querySelector(".main-content, .auth-card, #loading") ||
        document.body
      ).prepend(status);
    }
    status.textContent = message;
  }

  // Hai giao diện dùng CSS riêng để trang giới thiệu không ảnh hưởng hệ thống.
  async function loadPage(
    url = new URL(location.href),
    mode = "initial",
    options = {},
  ) {
    if (pending) {
      pending.abort();
    }
    const request = new AbortController();
    pending = request;
    const currentMain = document.querySelector(".main-content, .auth-card");
    if (currentMain) {
      currentMain.setAttribute("aria-busy", "true");
    }
    try {
      // api.js gửi HTTP, đọc kết quả và render; file này quản lý điều hướng và submit.
      let response;
      if (options.method === "POST") {
        response = await postForm(url.href, options.body, request.signal);
      } else {
        response = await requestBackend(url.href, options, request.signal);
      }
      const finalURL = new URL(response.url || url.href);
      if (!response.redirected) {
        finalURL.hash = url.hash;
      }
      if (finalURL.pathname === base.pathname) {
        if (!response.ok) {
          throw new Error("Không tải được trang giới thiệu.");
        }
        const html = await response.text();
        const view = new DOMParser().parseFromString(html, "text/html");
        await usePageStyles(true);
        if (request.signal.aborted) {
          return;
        }
        document.dispatchEvent(new Event("crm:page-leaving"));
        removeElement("link[data-page-style]");
        removeElement('meta[name="csrf-token"]');
        document.body.className = "";
        document.body.style.overflow = "";
        document.body.replaceChildren(...view.body.childNodes);
        document.title = view.title;
        navigationState.renderedUserId = undefined;
        navigationState.displayedURL = finalURL;
        if (mode === "push") {
          history.pushState(null, "", finalURL.href);
        } else if (mode !== "pop") {
          history.replaceState(null, "", finalURL.href);
        }
        document.dispatchEvent(
          new CustomEvent("crm:page-loaded", {
            detail: {
              page: "landing",
            },
          }),
        );
        initializeLanding();
        const section = document.getElementById(finalURL.hash.slice(1));
        if (section) {
          section.scrollIntoView();
        } else {
          window.scrollTo(0, 0);
        }
        return;
      }
      await receiveAndRenderPage(response, finalURL, {
        signal: request.signal,
        currentMain: currentMain,
        mode: mode,
        state: navigationState,
        validURL: internalPage(finalURL),
      });
    } catch (error) {
      if (error.name === "AbortError") {
        return;
      }
      // Không gửi lại POST khi mất mạng: thao tác có thể đã được máy chủ lưu.
      showError(
        error.message +
          (options.method === "POST"
            ? " Hãy kiểm tra dữ liệu trước khi gửi lại."
            : ""),
      );
    } finally {
      if (currentMain) {
        currentMain.removeAttribute("aria-busy");
      }
    }
  }

  // Luồng liên kết nội bộ: bấm menu/tab/ngày/phân trang -> loadPage(GET) -> nhận JSON -> render trang.
  // Link tải file, mailto/tel, liên kết # và mở tab mới được để trình duyệt xử lý bình thường.
  function handleLinkClick(event) {
    if (
      event.defaultPrevented ||
      event.button !== 0 ||
      event.ctrlKey ||
      event.metaKey ||
      event.shiftKey ||
      event.altKey
    ) {
      return;
    }
    const link = event.target.closest("a[href]");
    if (
      !link ||
      link.hasAttribute("download") ||
      (link.target && link.target !== "_self")
    ) {
      return;
    }
    const url = new URL(link.href);
    if (!internalPage(url) || url.hash) {
      return;
    }
    event.preventDefault();
    if (!submitting) {
      loadPage(url, "push");
    }
  }
  document.addEventListener("click", handleLinkClick);

  async function handleFormSubmit(event) {
    if (event.defaultPrevented) {
      return;
    }
    const form = event.target;
    const submitter = event.submitter;
    let target = form.target;
    let formAction = form.getAttribute("action") || location.href;
    let formMethod = form.method || "get";
    if (submitter) {
      target = submitter.getAttribute("formtarget") || form.target;
    }
    if (target && target !== "_self") {
      return;
    }
    if (submitter) {
      formAction = submitter.getAttribute("formaction") || formAction;
      formMethod = submitter.getAttribute("formmethod") || formMethod;
    }
    const url = new URL(formAction, location.href);
    const method = formMethod.toUpperCase();
    const action = url.pathname.slice(base.pathname.length);
    if (
      !(
        internalPage(url) ||
        (url.origin === base.origin &&
          url.pathname.startsWith(base.pathname) &&
          ["logout.php", "actions/save.php"].includes(action))
      )
    ) {
      return;
    }
    if (!["GET", "POST"].includes(method)) {
      return;
    }
    event.preventDefault();
    if (submitting) {
      return;
    }
    const data = new FormData(form);
    if (submitter && submitter.name) {
      data.append(submitter.name, submitter.value);
    }
    // Form tìm kiếm/lọc: đưa trường form lên URL, lấy dữ liệu mới và cập nhật lịch sử duyệt trang.
    if (method === "GET") {
      url.search = new URLSearchParams(data).toString();
      await loadPage(url, "push");
    } else {
      // Nút ghi dữ liệu: chặn gửi trùng và tạm khóa nút; loadPage theo redirect để hiện kết quả Backend.
      submitting = true;
      const buttons = [];
      const formButtons = form.querySelectorAll('button, input[type="submit"]');
      for (const button of formButtons) {
        if (!button.disabled) {
          buttons.push(button);
          button.disabled = true;
        }
      }
      try {
        await loadPage(url, "replace", {
          method: "POST",
          body: data,
        });
      } finally {
        submitting = false;
        for (const button of buttons) {
          button.disabled = false;
        }
        if (queuedPop) {
          const destination = queuedPop;
          queuedPop = undefined;
          history.replaceState(null, "", destination.href);
          await loadPage(destination, "pop");
        }
      }
    }
  }
  document.addEventListener("submit", handleFormSubmit);
  function handleHistoryChange() {
    // Liên kết #mục chỉ cuộn trong trang hiện tại, không tải/render lại nội dung.
    if (
      location.pathname === navigationState.displayedURL.pathname &&
      location.search === navigationState.displayedURL.search
    ) {
      return;
    }
    if (submitting) {
      queuedPop = new URL(location.href);
      return;
    }
    loadPage(new URL(location.href), "pop");
  }
  window.addEventListener("popstate", handleHistoryChange);
  if (location.pathname === base.pathname) {
    initializeLanding();
  } else {
    loadPage();
  }
})();

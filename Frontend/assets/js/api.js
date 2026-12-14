import {
  render,
  loadTemplates,
  setViewData,
  withMetricLabels,
} from "./view-helpers.js";


export function requestBackend(url, options = {}, signal) {
  return fetch(url, {
    ...options,
    headers: {
      Accept: "application/json",
    },
    credentials: "same-origin",
    cache: "no-store",
    signal: signal,
  });
}


export function postForm(url, formData, signal) {
  return requestBackend(
    url,
    {
      method: "POST",
      body: formData,
    },
    signal,
  );
}

// NHẬN KẾT QUẢ: đọc JSON PHP trả về và kiểm tra request có thành công không.

export async function readBackendResult(response, signal) {
  const result = await response.json();
  if (signal && signal.aborted) {
    return null;
  }
  if (!response.ok || !result.ok) {
    throw new Error(
      result.message || "Không tải được dữ liệu. Vui lòng thử lại.",
    );
  }
  return result;
}

const titles = {
  overview: "Tổng quan",
  customers: "Khách hàng",
  opportunities: "Giao dịch",
  calendar: "Lịch chăm sóc",
  reports: "Báo cáo",
  login: "Đăng nhập",
  setup: "Cài đặt",
};
// Chỉ nạp mẫu HTML mà trang đang mở cần dùng.
const pageTemplates = {
  overview: ["layout", "stat_card", "charts"],
  customers: ["layout", "form_state", "stat_card"],
  opportunities: ["layout", "form_state", "stat_card"],
  calendar: ["layout", "form_state"],
  reports: ["layout", "stat_card", "charts"],
  login: [],
  setup: [],
};

export function removeElement(selector) {
  const element = document.querySelector(selector);
  if (element) {
    element.remove();
  }
}
export async function usePageStyles(landing) {
  let file;
  if (landing) {
    file = "landing.css?v=6";
  } else {
    file = "app.css?v=4";
  }
  let style = document.querySelector(`link[href*="${file.split("?")[0]}"]`);
  if (!style) {
    style = document.createElement("link");
    style.rel = "stylesheet";
    style.href = "Frontend/assets/css/" + file;
    const loaded = new Promise(function (resolve, reject) {
      style.onload = resolve;
      style.onerror = function () {
        return reject(new Error("Không tải được giao diện."));
      };
    });
    document.head.append(style);
    await loaded;
  }
  document
    .querySelectorAll('link[href*="landing.css"], link[href*="app.css"]')
    .forEach(function (link) {
      link.disabled = link !== style;
    });
}

// Sau khi gửi: đọc kết quả backend, lấy dữ liệu trang rồi render ngay tại đây.
// Dùng chung cho mọi trang: JSON → mẫu HTML → render → thay DOM → khởi tạo nút.
export async function receiveAndRenderPage(response, finalURL, context) {
  const { signal, currentMain, mode, state, validURL } = context;
  const result = await readBackendResult(response, signal);
  if (signal.aborted) {
    return;
  }
  if (!validURL) {
    throw new Error("Địa chỉ trả về không hợp lệ.");
  }
  const data = {
    ...result,
    ...result.data,
    url: finalURL.href,
  };
  if (data.statCards) {
    data.statCards = withMetricLabels(data.page, data.statCards);
  }
  setViewData(data);
  const templateNames = pageTemplates[data.page].concat(data.page);
  const templateRequests = [];
  for (const name of templateNames) {
    templateRequests.push(loadTemplates(name, signal));
  }
  await Promise.all(templateRequests);
  if (signal.aborted) {
    return;
  }
  await usePageStyles(false);
  if (signal.aborted) {
    return;
  }
  const content = render[data.page](data);
  let html;
  if (data.currentUser) {
    html = render.layout({
      ...data,
      pageContent: content,
    });
  } else {
    html = content;
  }
  const view = new DOMParser().parseFromString(html, "text/html");
  if (!view.querySelector(".main-content, .auth-card")) {
    throw new Error("Nội dung trang không hợp lệ.");
  }
  const nextMain = view.querySelector(".main-content");
  const nextTopbar = view.querySelector(".topbar");
  let currentUserId;
  if (data.currentUser !== null && data.currentUser !== undefined) {
    currentUserId = data.currentUser.id;
  }
  const partial =
    currentMain &&
    currentMain.matches(".main-content") &&
    nextMain &&
    nextTopbar &&
    state.renderedUserId === currentUserId;

  // CSS riêng chỉ áp dụng cho trang tương ứng.
  removeElement("link[data-page-style]");
  if (
    ["overview", "calendar", "customers", "opportunities"].includes(data.page)
  ) {
    const style = document.createElement("link");
    style.rel = "stylesheet";
    style.href = `Frontend/assets/css/${data.page}.css?v=2`;
    style.dataset.pageStyle = data.page;
    document.head.append(style);
  }
  document.title = titles[data.page] + " · Kết Nối CRM";
  removeElement('meta[name="csrf-token"]');
  if (data.csrf) {
    const meta = document.createElement("meta");
    meta.name = "csrf-token";
    meta.content = data.csrf;
    document.head.append(meta);
  }
  removeElement("#navigation-error");
  document.body.className = data.currentUser
    ? "page-" + data.page
    : "auth-page";
  document.body.style.overflow = "";
  if (partial) {
    // Giữ sidebar khi vẫn đang hiển thị cùng tài khoản đăng nhập.
    currentMain.replaceWith(nextMain);
    document.querySelector(".topbar").replaceWith(nextTopbar);
    document.querySelectorAll("#sidebar .nav-link").forEach(function (link) {
      const active = new URL(link.href).pathname === finalURL.pathname;
      link.classList.toggle("active", active);
      if (active) {
        link.setAttribute("aria-current", "page");
      } else {
        link.removeAttribute("aria-current");
      }
    });
    const sidebar = document.querySelector("#sidebar");
    if (sidebar) {
      sidebar.classList.remove("open");
    }
    const backdrop = document.querySelector("#sidebar-backdrop");
    if (backdrop) {
      backdrop.classList.remove("open");
    }
  } else {
    // Đăng nhập/đăng xuất đổi giao diện mà không tạo document mới.
    document.dispatchEvent(new Event("crm:page-leaving"));
    document.body.replaceChildren(...view.body.childNodes);
  }
  state.renderedUserId = currentUserId;
  state.displayedURL = finalURL;
  if (mode === "push" && !response.redirected) {
    history.pushState(null, "", finalURL.href);
  } else if (mode !== "pop" || finalURL.href !== location.href) {
    history.replaceState(null, "", finalURL.href);
  }
  if (signal.aborted) {
    return;
  }
  document.dispatchEvent(
    new CustomEvent("crm:page-loaded", {
      detail: {
        page: data.page,
      },
    }),
  );
  window.scrollTo(0, 0);
}

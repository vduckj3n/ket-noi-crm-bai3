// Hàm dùng chung để đọc mẫu HTML, định dạng dữ liệu và dựng giao diện.
export const render = {};
const templates = new Map();
const loadedFiles = new Set();
let activeData = {};
export function setViewData(data) {
  activeData = data;
}
export async function loadTemplates(name, signal) {
  const sharedTemplates = ["layout", "form_state", "stat_card", "charts"];
  const filename = name.replaceAll("_", "-");
  let file;
  if (sharedTemplates.includes(name)) {
    file = "Frontend/shared/" + filename + ".html";
  } else {
    file = "Frontend/pages/" + name + ".html";
  }
  if (loadedFiles.has(file)) {
    return;
  }
  // Chỉ tải mẫu HTML tĩnh. Request dữ liệu PHP và gửi form nằm trong api.js.
  const response = await fetch(file, {
    signal: signal,
    cache: "no-store",
  });
  if (!response.ok) {
    throw new Error("Không tải được mẫu giao diện: " + name);
  }
  const source = await response.text();
  const templateDocument = new DOMParser().parseFromString(source, "text/html");
  const elements = templateDocument.querySelectorAll("template[id]");
  for (const element of elements) {
    // DOMParser thêm ="" cho chỗ điền cả thuộc tính. Bỏ phần tự thêm này.
    const html = element.innerHTML.replace(/(\{\{[\w-]+\}\})=""/g, "$1");
    templates.set(element.id, html);
  }
  loadedFiles.add(file);
}
export function template(name, data) {
  let html = templates.get(name);
  if (html === undefined) {
    throw new Error("Thiếu mẫu HTML: " + name);
  }
  html = html.replace(/\{\{([\w-]+)\}\}/g, function (match, key) {
    return text(data[key]);
  });
  html = html.replace(
    /<template data-slot="([\w-]+)"><\/template>/g,
    function (match, key) {
      return text(data[key]);
    },
  );
  return html;
}
export function text(value) {
  if (value === null || value === undefined || value === false) {
    return "";
  }
  if (value === true) {
    return "1";
  }
  return String(value);
}

// Kiểm tra có dữ liệu theo cùng quy tắc mà các trang đang sử dụng.
export function hasValue(value) {
  if (Array.isArray(value)) {
    return value.length > 0;
  }
  if (value && typeof value === "object") {
    return Object.keys(value).length > 0;
  }
  return Boolean(value) && value !== "0";
}

// Escape HTML trước khi đưa dữ liệu người dùng vào mẫu giao diện.
export function escapeHtml(value) {
  const replacements = {
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#039;",
  };
  return text(value).replace(/[&<>"']/g, function (character) {
    return replacements[character];
  });
}
export function valuesOf(value) {
  return Object.values(value || {});
}
export function entries(value) {
  if (Array.isArray(value)) {
    const result = new Array(value.length);
    value.forEach(function (item, index) {
      result[index] = [index, item];
    });
    return result;
  }
  return Object.entries(value || {});
}
export function toJson(value) {
  const json = JSON.stringify(value);
  return json.replace(/[<>&'\u2028\u2029]/g, function (character) {
    const characterCode = character.charCodeAt(0).toString(16).padStart(4, "0");
    return "\\u" + characterCode;
  });
}
export function compare(first, second) {
  if (first > second) {
    return 1;
  }
  if (first < second) {
    return -1;
  }
  return 0;
}
export function sumValues(items) {
  let total = 0;
  for (const item of valuesOf(items)) {
    total += Number(item);
  }
  return total;
}
export function getColumn(items, column, key) {
  if (key) {
    const pairs = [];
    for (const item of valuesOf(items)) {
      pairs.push([item[key], item[column]]);
    }
    return Object.fromEntries(pairs);
  }
  const values = [];
  for (const item of valuesOf(items)) {
    values.push(item[column]);
  }
  return values;
}
export function formatNumber(
  value,
  decimals = 0,
  decimal = ".",
  separator = ",",
) {
  const parts = Number(value).toFixed(decimals).split(".");
  parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, separator);
  return parts.join(decimal);
}
export function formatMoney(value) {
  return formatNumber(value, 0, ",", ".") + " đ";
}
export function formatCompactMoney(value) {
  if (value >= 1000000000) {
    return formatNumber(value / 1000000000, 2, ",", ".") + " tỷ";
  }
  if (value >= 1000000) {
    return formatNumber(value / 1000000, 1, ",", ".") + " triệu";
  }
  return formatMoney(value);
}
export function svgIcon(name, size = 20) {
  return `<svg width="${Number(size)}" height="${Number(size)}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="Frontend/assets/icons.svg#${escapeHtml(name)}"></use></svg>`;
}
export function avatar(name, id = 0) {
  const words = text(name).trim().split(/\s+/).slice(-2);
  let initials = "";
  for (const word of words) {
    const characters = Array.from(word);
    initials += characters[0] || "";
  }
  return `<span class="avatar color-${Number(id) % 6}">${escapeHtml(initials)}</span>`;
}
export function badge(label, className = "badge") {
  const colors = {
    "Thân thiết": "green",
    Mới: "blue",
    "Tiềm năng": "orange",
    VIP: "purple",
    "Hoàn thành": "green",
    "Đã hủy": "gray",
    "Quá hạn": "red",
    Cao: "red",
    Thường: "blue",
  };
  const color = colors[label] || "blue";
  return `<span class="${escapeHtml(className)} ${color}">${escapeHtml(label)}</span>`;
}
export function groups() {
  return activeData.catalogs.groups;
}
export function sources() {
  return activeData.catalogs.sources;
}
export function stages() {
  return activeData.catalogs.stages;
}

// Token ẩn trong form POST; backend so sánh với token của session.
export function csrfField() {
  return `<input type="hidden" name="csrf" value="${escapeHtml(activeData.csrf)}">`;
}
export function options(items, selected = "") {
  let html = "";
  for (const entry of entries(items)) {
    const key = entry[0];
    const label = entry[1];
    let value = key;
    if (Array.isArray(items)) {
      value = label;
    }
    let selectedAttribute = "";
    if (String(value) === String(selected)) {
      selectedAttribute = " selected";
    }
    html += `<option value="${escapeHtml(value)}"${selectedAttribute}>${escapeHtml(label)}</option>`;
  }
  return html;
}
export function staffOptions(staff, selected) {
  let html = '<option value="">Chọn nhân viên phụ trách</option>';
  for (const person of valuesOf(staff)) {
    let selectedAttribute = "";
    if (String(person.id) === String(selected)) {
      selectedAttribute = " selected";
    }
    html += `<option value="${Number(person.id)}"${selectedAttribute}>${escapeHtml(person.name)}</option>`;
  }
  return html;
}
export function customerOptions(customers) {
  let html = '<option value="">Chọn khách hàng</option>';
  for (const customer of valuesOf(customers)) {
    const label = customer.name + " · " + customer.company;
    html += `<option value="${Number(customer.id)}">${escapeHtml(label)}</option>`;
  }
  return html;
}
export function buildQueryString(data) {
  const parameters = new URLSearchParams();
  for (const entry of Object.entries(data)) {
    const key = entry[0];
    const value = entry[1];
    if (value !== null && value !== undefined) {
      parameters.set(key, text(value));
    }
  }
  return parameters.toString();
}
function pageURL(file, changes) {
  const currentURL = new URL(activeData.url || location.href);
  const parameters = {
    ...Object.fromEntries(currentURL.searchParams),
    ...changes,
  };
  return file + "?" + buildQueryString(parameters);
}
export function customerURL(changes = {}) {
  return pageURL("customers.php", changes);
}
export function parseDateTime(value) {
  const input = text(value);
  let dateText = input.replace(" ", "T");
  if (input.length === 10) {
    dateText += "T12:00:00";
  }
  return new Date(dateText);
}
export function formatDate(format, value) {
  let current;
  if (value instanceof Date) {
    current = value;
  } else if (typeof value === "number") {
    current = new Date(value * 1000);
  } else if (value) {
    current = parseDateTime(value);
  } else {
    current = parseDateTime(activeData.today);
  }
  const fields = {
    Y: current.getFullYear(),
    m: String(current.getMonth() + 1).padStart(2, "0"),
    n: current.getMonth() + 1,
    d: String(current.getDate()).padStart(2, "0"),
    j: current.getDate(),
    H: String(current.getHours()).padStart(2, "0"),
    i: String(current.getMinutes()).padStart(2, "0"),
  };
  return format.replace(/[YmndjHi]/g, function (key) {
    return fields[key];
  });
}

// Giữ dữ liệu lỗi đúng một lần; ui.js mở lại form sau khi dựng xong trang.
export function oldFormData(session) {
  if (session.old_input === null || session.old_input === undefined) {
    return "";
  }
  const html = template("old-form-data", {
    json_encode: toJson(session.old_input),
  });
  delete session.old_input;
  return html;
}

// Nhãn và định dạng cho các thẻ thống kê.
const metricLabels = {
  customers: {
    total: {
      label: "Tổng khách hàng",
      icon: "users",
      tone: "",
      context: "so với đầu tháng",
      format: "number",
    },
    new: {
      label: "Khách hàng mới",
      icon: "users",
      tone: "blue",
      context: "so với tháng trước",
      format: "number",
    },
    loyal: {
      label: "Khách hàng thân thiết",
      icon: "phone",
      tone: "purple",
      context: "so với đầu tháng",
      format: "number",
    },
    due: {
      label: "Cần liên hệ hôm nay",
      icon: "clock",
      tone: "orange",
      context: "so với hôm qua",
      format: "number",
      lower_is_better: true,
    },
  },
  opportunities: {
    open_value: {
      label: "Tổng giá trị đang xử lý",
      icon: "chart",
      tone: "",
      context: "so với đầu tháng",
      format: "money",
    },
    open_count: {
      label: "Giao dịch đang xử lý",
      icon: "board",
      tone: "blue",
      context: "so với đầu tháng",
      format: "number",
    },
    rate: {
      label: "Tỷ lệ chốt thành công",
      icon: "target",
      tone: "orange",
      context: "so với đầu tháng",
      format: "percent",
    },
  },
  reports: {
    value: {
      label: "Giá trị chốt thành công",
      icon: "chart",
      tone: "",
      context: "so với kỳ trước",
      format: "money",
    },
    new: {
      label: "Khách hàng mới",
      icon: "users",
      tone: "blue",
      context: "so với kỳ trước",
      format: "number",
    },
    rate: {
      label: "Tỷ lệ chốt thành công",
      icon: "target",
      tone: "purple",
      context: "so với kỳ trước",
      format: "percent",
    },
    average: {
      label: "Giá trị chốt trung bình",
      icon: "pie",
      tone: "orange",
      context: "so với kỳ trước",
      format: "money",
    },
  },
  overview: {
    total: {
      label: "Tổng khách hàng",
      icon: "users",
      tone: "",
      context: "so với đầu tháng",
      format: "number",
    },
    open_count: {
      label: "Giao dịch đang xử lý",
      icon: "target",
      tone: "blue",
      context: "so với đầu tháng",
      format: "number",
    },
    monthly_value: {
      label: "Giá trị chốt tháng",
      icon: "chart",
      tone: "purple",
      context: "so với tháng trước",
      format: "money",
    },
  },
};
export function withMetricLabels(page, cards) {
  const labeledCards = [];
  for (const [key, values] of Object.entries(cards)) {
    const labels = metricLabels[page][key];
    labeledCards.push([
      key,
      {
        ...labels,
        ...values,
      },
    ]);
  }
  return Object.fromEntries(labeledCards);
}

// Thẻ thống kê: chỉ định dạng và so sánh số API đã trả; không truy vấn CSDL.
function renderStatCard(card) {
  const { label, icon, tone, series, context, format } = card;
  const current = Number(card.current);
  const previous = Number(card.previous);
  let change;
  if (previous !== 0) {
    change = ((current - previous) / Math.abs(previous)) * 100;
  } else if (current === 0) {
    change = 0;
  } else {
    change = null;
  }
  const direction = compare(current, previous);
  let improved;
  if (hasValue(card.lower_is_better ?? false)) {
    improved = direction < 0;
  } else {
    improved = direction > 0;
  }
  let color;
  if (direction === 0) {
    color = "neutral";
  } else if (improved) {
    color = "positive";
  } else {
    color = "negative";
  }
  let changeLabel;
  if (change === null) {
    changeLabel = "Mới";
  } else {
    changeLabel =
      (change > 0 ? "+" : "") + formatNumber(change, 1, ",", ".") + "%";
  }
  let value;
  if (format === "money") {
    value = formatCompactMoney(current);
  } else if (format === "percent") {
    value = formatNumber(current, 1, ",", ".") + "%";
  } else {
    value = formatNumber(current, 0, ",", ".");
  }
  let trendArrow = "→";
  if (direction > 0) {
    trendArrow = "↗";
  } else if (direction < 0) {
    trendArrow = "↘";
  }
  return template("stat-card-view", {
    current: escapeHtml(current),
    previous: escapeHtml(previous),
    data_series: escapeHtml(toJson(series)),
    tone: escapeHtml(tone),
    icon_symbol: svgIcon(icon, 22),
    label: escapeHtml(label),
    value: escapeHtml(value),
    color,
    title: escapeHtml("Hiện tại: " + current + "; kỳ so sánh: " + previous),
    label_9: trendArrow,
    changeLabel: escapeHtml(changeLabel),
    context: escapeHtml(context),
    tone_12: escapeHtml(tone),
    data_values: escapeHtml(toJson(series)),
  });
}
function renderGrowthChart(labels, values, ranges) {
  const templateData = {};
  templateData.data_labels = escapeHtml(toJson(labels));
  templateData.data_values = escapeHtml(toJson(values));
  templateData.data_ranges = escapeHtml(toJson(ranges));
  return template("overview-growth-chart-view", templateData);
}
function renderSourceChart(data) {
  const templateData = {};
  templateData.data_values = escapeHtml(toJson(data));
  templateData.data_labels = escapeHtml(toJson(sources()));
  return template("overview-source-chart-view", templateData);
}
function renderRevenueChart(labels, values) {
  const templateData = {};
  templateData.data_labels = escapeHtml(toJson(labels));
  templateData.data_values = escapeHtml(toJson(values));
  return template("revenue-chart-view", templateData);
}
render.layout = function (pageData) {
  const templateData = {};
  const { currentUser, session, pageContent } = pageData;
  const page = pageData.page ?? "overview";
  const navigation = {
    overview: ["index.php", "Tổng quan", "home"],
    customers: ["customers.php", "Khách hàng", "users"],
    opportunities: ["opportunities.php", "Giao dịch", "chart"],
    calendar: ["calendar.php", "Lịch chăm sóc", "calendar"],
    reports: ["reports.php", "Báo cáo", "pie"],
  };
  const title = navigation[page][1];
  templateData.sidebarLinks = "";
  for (const [key, [url, label, iconName]] of entries(navigation)) {
    templateData.sidebarLinks += template("sidebar-link", {
      url: url,
      class: page === key ? "active" : "",
      label: page === key ? 'aria-current="page"' : "",
      icon_symbol: svgIcon(iconName),
      label_4: label,
    });
  }
  templateData.avatar = avatar(currentUser.name, 0);
  templateData.currentUser_name = escapeHtml(currentUser.name);
  if (currentUser.role === "admin") {
    templateData.label = "Quản trị viên";
  } else {
    templateData.label = "Nhân viên";
  }
  templateData.csrf_field = csrfField();
  templateData.icon_logout = svgIcon("logout");
  templateData.icon_menu = svgIcon("menu");
  templateData.icon_home = svgIcon("home", 18);
  templateData.icon_arrow = svgIcon("arrow", 14);
  templateData.title = escapeHtml(title);
  templateData.avatar_2 = avatar(currentUser.name);
  templateData.currentUser_name_2 = escapeHtml(currentUser.name);
  let flashMessageHtml = "";
  if (session.flash != null) {
    const sectionData = {};
    const [message, kind] = session.flash;
    delete session.flash;
    sectionData.kind = kind;
    sectionData.icon_symbol = svgIcon(kind === "error" ? "close" : "check", 18);
    sectionData.message = escapeHtml(message);
    sectionData.icon_close = svgIcon("close", 16);
    flashMessageHtml += template("flash-message", sectionData);
  }
  templateData.flashMessage = flashMessageHtml;
  templateData.pageContent = pageContent;
  return template("layout-shell", templateData);
};
export {
  renderStatCard,
  renderGrowthChart,
  renderSourceChart,
  renderRevenueChart,
};

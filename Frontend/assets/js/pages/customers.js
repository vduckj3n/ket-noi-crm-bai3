import { query, queryAll, openModal, fillForm, restoreForm } from "../ui.js";
// Nhận dữ liệu JSON từ controller và điền vào mẫu HTML của trang.
import {
  render,
  template,
  hasValue,
  escapeHtml,
  valuesOf,
  toJson,
  formatMoney,
  svgIcon,
  avatar,
  badge,
  groups,
  csrfField,
  options,
  customerURL,
  formatDate,
  renderStatCard,
  oldFormData,
  sources,
} from "../view-helpers.js";
render.customers = function (pageData) {
  const templateData = {};
  const {
    q: searchTerm,
    group,
    statCards,
    currentUser,
    customers,
    total,
    offset,
    perPage,
    p: currentPage,
    pages,
  } = pageData;
  templateData.icon_plus = svgIcon("plus");
  templateData.statCards = "";
  for (const card of valuesOf(statCards)) {
    templateData.statCards += renderStatCard(card);
  }
  templateData.groupOptions = options(groups(), group);
  templateData.icon_search = svgIcon("search", 17);
  templateData.q = escapeHtml(searchTerm);
  templateData.icon_search_2 = svgIcon("search", 15);
  let customerTableRowHtml = "";
  for (const customer of valuesOf(customers)) {
    const rowData = {};
    rowData.customer_id = customer.id;
    rowData.customer_name = escapeHtml(customer.name);
    rowData.avatar = avatar(customer.name, customer.id);
    rowData.customer_name_6 = escapeHtml(customer.name);
    rowData.label_7 = escapeHtml(
      hasValue(customer.company) ? customer.company : "Khách hàng cá nhân",
    );
    rowData.label_8 = escapeHtml(
      hasValue(customer.email) ? customer.email : "—",
    );
    rowData.label_9 = escapeHtml(
      hasValue(customer.phone) ? customer.phone : "Chưa có số điện thoại",
    );
    rowData.badge = badge(customer.customer_group, "customer-classification");
    rowData.customer_spending = escapeHtml(customer.spending);
    rowData.money = formatMoney(customer.spending);
    rowData.conditional = template("customer-edit-button", {
      customer_name: escapeHtml(customer.name),
      data_edit_customer: escapeHtml(toJson(customer)),
      icon_edit: svgIcon("edit", 16),
    });
    if (currentUser.role === "admin") {
      rowData.conditional_2 = template("customer-delete-form", {
        data_confirm: "Xóa khách hàng này?",
        csrf_field: csrfField(),
        value: "customer_delete",
        customer_id: customer.id,
        class: "danger",
        customer_name: escapeHtml(customer.name),
        icon_symbol: svgIcon("trash", 16),
      });
    } else {
      rowData.conditional_2 = "";
    }
    customerTableRowHtml += template("customer-table-row", rowData);
  }
  templateData.customerRows = customerTableRowHtml;
  if (!hasValue(customers)) {
    templateData.emptyCustomers = template("customers-empty-list", {
      icon_users: svgIcon("users", 35),
    });
  } else {
    templateData.emptyCustomers = "";
  }
  if (hasValue(total)) {
    templateData.label_3 = offset + 1;
  } else {
    templateData.label_3 = 0;
  }
  templateData.min = Math.min(offset + perPage, total);
  templateData.total = total;
  if (currentPage > 1) {
    templateData.previousPage = template("customers-previous-page", {
      href: escapeHtml(
        customerURL({
          p: currentPage - 1,
        }),
      ),
    });
  } else {
    templateData.previousPage = "";
  }
  let customersPageNumberHtml = "";
  for (
    let i = Math.max(1, currentPage - 2);
    i <= Math.min(pages, currentPage + 2);
    i++
  ) {
    customersPageNumberHtml += template("customers-page-number", {
      class: i === currentPage ? "current" : "",
      href: escapeHtml(
        customerURL({
          p: i,
        }),
      ),
      i: i,
    });
  }
  templateData.pageNumbers = customersPageNumberHtml;
  if (currentPage < pages) {
    templateData.nextPage = template("customers-next-page", {
      href: escapeHtml(
        customerURL({
          p: currentPage + 1,
        }),
      ),
    });
  } else {
    templateData.nextPage = "";
  }
  templateData.customerForm = renderCustomersForm(pageData);
  return template("customers-page", templateData);
};

export function initializeCustomersPage() {
  for (const button of queryAll("[data-edit-customer]")) {
    button.addEventListener("click", function () {
      const customer = JSON.parse(button.dataset.editCustomer);
      fillForm(query("#customer-form"), customer);
      query("#customer-modal-title").textContent = "Sửa khách hàng";
      openModal("customer-modal");
    });
  }
  const addButton = query("#add-customer");
  if (addButton) {
    addButton.addEventListener("click", function () {
      const form = query("#customer-form");
      form.reset();
      query("[name=id]", form).value = "";
      query("#customer-modal-title").textContent = "Thêm khách hàng";
      openModal("customer-modal");
    });
  }
  restoreForm("customer_save", "customer-form", "customer-modal");
}

// Dựng form riêng của trang; lỗi nhập liệu vẫn được kiểm tra lại ở backend.
function renderCustomersForm({ session }) {
  return (
    template("customer-form", {
      icon_close: svgIcon("close"),
      csrf_field: csrfField(),
      options: options(groups()),
      options_3: options(sources()),
      max: formatDate("Y-m-d"),
      icon_check: svgIcon("check", 16),
    }) + oldFormData(session)
  );
}

import { query, queryAll, openModal, fillForm, restoreForm } from "../ui.js";
import {
    render,
    template,
    escapeHtml,
    valuesOf,
    toJson,
    formatMoney,
    svgIcon,
    stages,
    csrfField,
    formatDate,
    parseDateTime,
    renderStatCard,
    oldFormData,
    options,
    staffOptions,
    customerOptions,
} from "../view-helpers.js";
render.opportunities = function (pageData) {
    const {
        statCards,
        q: searchTerm,
        stage,
        deals,
        currentUser,
        total,
        perPage,
        pages,
        p: currentPage,
        offset,
    } = pageData;

    // Link phân trang giữ từ khóa và giai đoạn đang chọn.
    function buildPageURL(changes = {}) {
        const parameters = {
            q: searchTerm,
            stage: stage,
            p: 1,
            ...changes,
        };
        return "opportunities.php?" + new URLSearchParams(parameters).toString();
    }
    let rowsHtml = "";
    for (const deal of deals) {
        const rowData = {};
        rowData.deal_title = escapeHtml(deal.title);
        rowData.deal_customer_name = escapeHtml(deal.customer_name);
        rowData.deal_company = escapeHtml(deal.company);
        rowData.money = formatMoney(deal.value);
        rowData.class = "blue";
        if (deal.stage === "Thành công") {
            rowData.class = "green";
        } else if (deal.stage === "Thất bại") {
            rowData.class = "red";
        }
        rowData.deal_stage = escapeHtml(deal.stage);
        rowData.label = "—";
        if (deal.expected_close) {
            rowData.label = formatDate("d/m/Y", parseDateTime(deal.expected_close));
        }
        rowData.deal_staff_name = escapeHtml(deal.staff_name);
        rowData.data_edit_opportunity = escapeHtml(toJson(deal));
        rowData.icon_edit = svgIcon("edit", 16);
        rowData.conditional = "";
        if (currentUser.role === "admin") {
            rowData.conditional = template("opportunity-delete-form", {
                csrf_field: csrfField(),
                deal_id: deal.id,
                icon_trash: svgIcon("trash", 16),
            });
        }
        rowsHtml += template("opportunity-table-row", rowData);
    }
    function renderPageLink(pageNumber, text, label) {
        const linkData = {};
        linkData.active = "";
        linkData.aria_current = "";
        if (pageNumber === currentPage) {
            linkData.active = "current";
            linkData.aria_current = 'aria-current="page"';
        }
        linkData.href = escapeHtml(
            buildPageURL({
                p: pageNumber,
            })
        );
        linkData.text = text;
        linkData.label = label;
        return template("opportunity-page-link", linkData);
    }
    let pageLinks = "";
    if (currentPage > 1) {
        pageLinks += renderPageLink(currentPage - 1, "‹", "Trang trước");
    }
    const firstPage = Math.max(1, currentPage - 2);
    const lastPage = Math.min(pages, currentPage + 2);
    for (let pageNumber = firstPage; pageNumber <= lastPage; pageNumber++) {
        pageLinks += renderPageLink(pageNumber, pageNumber, "Trang " + pageNumber);
    }
    if (currentPage < pages) {
        pageLinks += renderPageLink(currentPage + 1, "›", "Trang sau");
    }
    const templateData = {};
    templateData.icon_plus = svgIcon("plus");
    templateData.icon_search = svgIcon("search", 16);
    templateData.q = escapeHtml(searchTerm);
    templateData.statCards = "";
    for (const card of valuesOf(statCards)) {
        templateData.statCards += renderStatCard(card);
    }
    templateData.dealRows = rowsHtml;
    templateData.stageOptions = options(stages(), stage);
    templateData.emptyList = "";
    if (deals.length === 0) {
        templateData.emptyList = template("opportunities-empty-list", {});
    }
    templateData.first = 0;
    if (total) {
        templateData.first = offset + 1;
    }
    templateData.last = Math.min(offset + perPage, total);
    templateData.total = total;
    templateData.pageLinks = pageLinks;
    templateData.opportunityForm = renderOpportunitiesForm(pageData);
    return template("opportunities-page", templateData);
};
export function initializeOpportunitiesPage() {
    const form = query("#opportunity-form");
    for (const button of queryAll("[data-edit-opportunity]")) {
        button.addEventListener("click", function () {
            const opportunity = JSON.parse(button.dataset.editOpportunity);
            fillForm(form, opportunity);
            query("#opportunity-modal-title").textContent = "Sửa giao dịch";
            openModal("opportunity-modal");
        });
    }
    for (const button of queryAll("[data-add-opportunity]")) {
        button.addEventListener("click", function () {
            form.reset();
            query("[name=id]", form).value = "";
            query("[name=stage]", form).value = button.dataset.addOpportunity || "Mới tiếp nhận";
            query("#opportunity-modal-title").textContent = "Thêm giao dịch";
            openModal("opportunity-modal");
        });
    }
    restoreForm("opportunity_save", "opportunity-form", "opportunity-modal");
}
function renderOpportunitiesForm({ formCustomers, staff, currentUser, session }) {
    let defaultStaff = null;
    if (currentUser.role === "staff") {
        defaultStaff = currentUser.id;
    }
    const formData = {
        icon_close: svgIcon("close"),
        csrf_field: csrfField(),
        customer_options: customerOptions(formCustomers),
        options: options(stages()),
        options_4: options(["Thường", "Cao"]),
        staff_options: staffOptions(staff, defaultStaff),
    };
    return template("opportunity-form", formData) + oldFormData(session);
}

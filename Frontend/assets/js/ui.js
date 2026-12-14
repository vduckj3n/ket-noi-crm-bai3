// Các hàm giao diện dùng chung: tìm phần tử, hộp thoại, điền form và phân trang.
export function query(selector, root = document) {
    return root.querySelector(selector);
}
export function queryAll(selector, root = document) {
    return Array.from(root.querySelectorAll(selector));
}
let modalTrigger = null;
export function openModal(id) {
    const modal = document.getElementById(id);
    if (!modal) {
        return;
    }
    modalTrigger = document.activeElement;
    modal.hidden = false;
    document.body.style.overflow = "hidden";
    setTimeout(function () {
        const firstInput = query("input:not([type=hidden]),select,textarea,button", modal);
        if (firstInput) {
            firstInput.focus();
        }
    }, 30);
}
export function closeModal(modal) {
    modal.hidden = true;
    document.body.style.overflow = "";
    if (modalTrigger) {
        modalTrigger.focus();
    }
}
export function fillForm(form, data) {
    form.reset();
    const fields = queryAll("[name]", form);
    for (const field of fields) {
        if (Object.hasOwn(data, field.name)) {
            let value = data[field.name];
            if (value === null || value === undefined) {
                value = "";
            }
            field.value = value;
        }
    }
}

// Backend trả old_input khi lưu lỗi. Chỉ mở lại form đúng với action vừa gửi.
export function restoreForm(action, formId, modalId) {
    const savedInput = query("#old-form-data");
    if (!savedInput) {
        return;
    }
    const formData = JSON.parse(savedInput.textContent);
    if (formData.action !== action) {
        return;
    }
    const form = query("#" + formId);
    fillForm(form, formData);
    openModal(modalId);
}

// Phân trang dữ liệu đã tải sẵn. Nút trước/sau chỉ đổi dòng hiển thị, không gọi API.
export function setupClientPager(items, pager, size, compactSize, signal) {
    if (!pager) {
        return;
    }
    if (items.length === 0) {
        pager.replaceChildren();
        pager.hidden = pager.classList.contains("table-client-pager");
        return;
    }
    const pageLabel = query("[data-page-label]", pager);
    const previousButton = query("[data-page-prev]", pager);
    const nextButton = query("[data-page-next]", pager);
    let pageIndex = 0;
    function updatePage() {
        let pageSize = size;
        if (matchMedia("(max-width:760px)").matches) {
            pageSize = compactSize;
        }
        const pageCount = Math.max(1, Math.ceil(items.length / pageSize));
        pageIndex = Math.min(pageIndex, pageCount - 1);
        const firstIndex = pageIndex * pageSize;
        const lastIndex = Math.min(firstIndex + pageSize, items.length);
        for (let index = 0; index < items.length; index++) {
            items[index].hidden = index < firstIndex || index >= firstIndex + pageSize;
        }
        pager.hidden = pageCount <= 1;
        pageLabel.textContent = firstIndex + 1 + "–" + lastIndex + " / " + items.length;
        previousButton.disabled = pageIndex === 0;
        nextButton.disabled = pageIndex === pageCount - 1;
    }
    previousButton.addEventListener(
        "click",
        function () {
            pageIndex--;
            updatePage();
        },
        {
            signal: signal,
        }
    );
    nextButton.addEventListener(
        "click",
        function () {
            pageIndex++;
            updatePage();
        },
        {
            signal: signal,
        }
    );
    window.addEventListener("resize", updatePage, {
        signal: signal,
    });
    updatePage();
}
export function setupTablePager(panel, size, compactSize, signal) {
    const rows = queryAll("tbody tr", panel);
    const pager = query("[data-list-pager]", panel);
    setupClientPager(rows, pager, size, compactSize, signal);
}

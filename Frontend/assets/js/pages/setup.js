// Nhận dữ liệu JSON từ controller và điền vào mẫu HTML của trang.
import { render, template, hasValue, escapeHtml, svgIcon, csrfField } from "../view-helpers.js";
render.setup = function (pageData) {
    const templateData = {};
    const { installed, error, config } = pageData;
    if (hasValue(installed)) {
        templateData.label = "Ứng dụng đã sẵn sàng";
    } else {
        templateData.label = "Khởi đầu những kết nối tốt đẹp";
    }
    if (hasValue(error)) {
        templateData.errorMessage = template("setup-error", {
            error: escapeHtml(error),
        });
    } else {
        templateData.errorMessage = "";
    }
    if (hasValue(installed)) {
        templateData.installContent = template("setup-installed", {});
    } else {
        templateData.installContent = template("setup-install-form", {
            config_database: escapeHtml(config.database),
            csrf_field: csrfField(),
            icon_arrow: svgIcon("arrow"),
        });
    }
    return template("setup-page", templateData);
};

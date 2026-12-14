// Nhận dữ liệu JSON từ controller và điền vào mẫu HTML của trang.
import { render, template, hasValue, escapeHtml, svgIcon, csrfField } from "../view-helpers.js";
render.login = function (pageData) {
    const templateData = {};
    const { error, session, formValues } = pageData;
    if (hasValue(error)) {
        templateData.errorMessage = template("login-error", {
            error: escapeHtml(error),
        });
    } else {
        templateData.errorMessage = "";
    }
    let loginNoticeHtml = "";
    if (session.flash != null) {
        const sectionData = {};
        sectionData.label = escapeHtml(session.flash[0]);
        delete session.flash;
        loginNoticeHtml += template("login-notice", sectionData);
    }
    templateData.flashMessage = loginNoticeHtml;
    templateData.csrf_field = csrfField();
    templateData.value = escapeHtml(formValues.username ?? "");
    templateData.icon_arrow = svgIcon("arrow");
    return template("login-page", templateData);
};

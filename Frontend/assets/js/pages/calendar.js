// Lịch chăm sóc theo ngày: dựng danh sách, mở form tạo/sửa và chọn ngày.
import { query, queryAll, openModal, fillForm, restoreForm } from "../ui.js";
import {
  render,
  template,
  escapeHtml,
  toJson,
  svgIcon,
  avatar,
  formatDate,
  parseDateTime,
  csrfField,
  oldFormData,
  options,
  staffOptions,
  customerOptions,
} from "../view-helpers.js";

function dateAfter(calendarDate, days) {
  const selectedDay = new Date(calendarDate + "T12:00:00");
  selectedDay.setDate(selectedDay.getDate() + days);
  return formatDate("Y-m-d", selectedDay);
}

render.calendar = function (pageData) {
  const { calendarDate, events, today } = pageData;
  const day = parseDateTime(calendarDate);
  let pending = 0;
  let completed = 0;
  let appointments = "";

  for (const appointment of events) {
    if (appointment.status === "Chưa hoàn thành") {
      pending++;
    } else if (appointment.status === "Hoàn thành") {
      completed++;
    }

    const rowData = {};
    rowData.rowClass = "";
    rowData.statusClass = "pending";
    if (appointment.status === "Hoàn thành") {
      rowData.rowClass = "is-completed";
      rowData.statusClass = "done";
    } else if (appointment.status === "Đã hủy") {
      rowData.rowClass = "is-canceled";
      rowData.statusClass = "canceled";
    }
    rowData.appointmentData = escapeHtml(toJson(appointment));
    rowData.title = escapeHtml(appointment.title);
    rowData.startTime = formatDate("H:i", parseDateTime(appointment.starts_at));
    rowData.endTime =
      "đến " + formatDate("H:i", parseDateTime(appointment.ends_at));
    rowData.customerName = escapeHtml(appointment.customer_name);
    rowData.company = escapeHtml(appointment.company || "Khách hàng cá nhân");
    rowData.type = escapeHtml(appointment.type);
    rowData.overnight = "";
    if (
      appointment.starts_at.slice(0, 10) !== appointment.ends_at.slice(0, 10)
    ) {
      rowData.overnight =
        " · " +
        formatDate("d/m", parseDateTime(appointment.starts_at)) +
        " – " +
        formatDate("d/m", parseDateTime(appointment.ends_at));
    }
    rowData.avatar = avatar(appointment.staff_name, appointment.assigned_to);
    rowData.staffName = escapeHtml(appointment.staff_name);
    rowData.status = escapeHtml(appointment.status);
    rowData.icon_edit = svgIcon("edit", 16);
    appointments += template("calendar-appointment-row", rowData);
  }

  const templateData = {};
  templateData.icon_plus = svgIcon("plus", 18);
  templateData.icon_calendar = svgIcon("calendar", 21);
  templateData.icon_clock = svgIcon("clock", 21);
  templateData.icon_check = svgIcon("check", 21);
  templateData.total = events.length;
  templateData.pending = pending;
  templateData.completed = completed;
  templateData.dayHeading = "Lịch ngày " + formatDate("d/m", day);
  templateData.dayDescription = escapeHtml(
    day.toLocaleDateString("vi-VN", {
      weekday: "long",
      year: "numeric",
      month: "long",
      day: "numeric",
    }),
  );
  templateData.calendarDate = escapeHtml(calendarDate);
  templateData.previousURL = "calendar.php?date=" + dateAfter(calendarDate, -1);
  templateData.nextURL = "calendar.php?date=" + dateAfter(calendarDate, 1);
  templateData.todayCurrent = "";
  if (calendarDate === today) {
    templateData.todayCurrent = 'aria-current="date"';
  }
  templateData.appointments = appointments;
  templateData.emptyState = "";
  if (events.length === 0) {
    templateData.emptyState = template("calendar-empty-state", {
      icon_calendar: svgIcon("calendar", 32),
    });
  }
  templateData.appointmentForm = renderCalendarForm(pageData);
  return template("calendar-page", templateData);
};

function initializeDatePicker() {
  const dateInput = query("#simple-date-form [name=date]");
  if (dateInput) {
    dateInput.addEventListener("change", function () {
      if (dateInput.value && dateInput.checkValidity()) {
        dateInput.form.requestSubmit();
      }
    });
  }
}

export function initializeCalendarPage() {
  const form = query("#appointment-form");
  for (const button of queryAll("button[data-edit-appointment]")) {
    button.addEventListener("click", function () {
      const appointment = JSON.parse(button.dataset.editAppointment);
      appointment.starts_at = appointment.starts_at
        .replace(" ", "T")
        .slice(0, 16);
      appointment.ends_at = appointment.ends_at.replace(" ", "T").slice(0, 16);
      if (appointment.remind_at) {
        const startTime = new Date(appointment.starts_at);
        const reminderTime = new Date(appointment.remind_at.replace(" ", "T"));
        const minutesBefore = Math.round((startTime - reminderTime) / 60000);
        appointment.reminder = Math.max(0, minutesBefore);
      }
      fillForm(form, appointment);
      query("#appointment-modal-title").textContent = "Sửa lịch chăm sóc";
      openModal("appointment-modal");
    });
  }

  // Xóa ID để lần lưu tiếp theo thêm bản ghi mới.
  const addButton = query("#add-appointment");
  if (addButton) {
    addButton.addEventListener("click", function () {
      form.reset();
      query("[name=id]", form).value = "";
      query("#appointment-modal-title").textContent = "Tạo lịch chăm sóc";
      openModal("appointment-modal");
    });
  }

  // Nếu giờ kết thúc không còn sau giờ bắt đầu, gợi ý kết thúc sau 1 giờ.
  const startInput = query("#appointment-form [name=starts_at]");
  if (startInput) {
    startInput.addEventListener("change", function (event) {
      const endInput = query("#appointment-form [name=ends_at]");
      if (endInput.value <= event.target.value) {
        const endTime = new Date(event.target.value);
        endTime.setHours(endTime.getHours() + 1);
        const year = endTime.getFullYear();
        const month = String(endTime.getMonth() + 1).padStart(2, "0");
        const day = String(endTime.getDate()).padStart(2, "0");
        const hour = String(endTime.getHours()).padStart(2, "0");
        const minute = String(endTime.getMinutes()).padStart(2, "0");
        endInput.value =
          year + "-" + month + "-" + day + "T" + hour + ":" + minute;
      }
    });
  }
  initializeDatePicker();
  restoreForm("appointment_save", "appointment-form", "appointment-modal");
  const parameters = new URLSearchParams(location.search);
  if (parameters.get("new") === "1" && addButton) {
    addButton.click();
  }
}

function renderCalendarForm({
  formCustomers,
  staff,
  currentUser,
  calendarDate,
  session,
}) {
  let defaultStaff;
  if (currentUser.role === "staff") {
    defaultStaff = currentUser.id;
  } else {
    defaultStaff = null;
  }
  const day = calendarDate ?? formatDate("Y-m-d");
  return (
    template("appointment-form", {
      icon_close: svgIcon("close"),
      csrf_field: csrfField(),
      customer_options: customerOptions(formCustomers),
      returnDate: escapeHtml(day),
      value: escapeHtml(day + "T09:00"),
      value_4: escapeHtml(day + "T10:00"),
      options: options(["Gọi điện", "Cuộc họp", "Nhắc việc"]),
      options_6: options(
        {
          0: "Đúng giờ",
          15: "15 phút",
          30: "30 phút",
          60: "1 giờ",
        },
        "15",
      ),
      staff_options: staffOptions(staff, defaultStaff),
      options_8: options(["Chưa hoàn thành", "Hoàn thành", "Đã hủy"]),
    }) + oldFormData(session)
  );
}

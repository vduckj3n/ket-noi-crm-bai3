import { queryAll, setupTablePager } from "../ui.js";
// Nhận dữ liệu JSON từ controller và điền vào mẫu HTML của trang.
import {
  render,
  template,
  hasValue,
  escapeHtml,
  valuesOf,
  entries,
  sumValues,
  getColumn,
  formatMoney,
  svgIcon,
  avatar,
  parseDateTime,
  formatDate,
  renderStatCard,
  renderRevenueChart,
} from "../view-helpers.js";
render.reports = function (pageData) {
  const templateData = {};
  const { from, to, statCards, values, labels, stageCounts, performance } =
    pageData;
  // Xếp bảng hiệu suất theo giá trị chốt giảm dần; bằng nhau thì ID tăng dần.
  // Sao chép mảng để giữ nguyên dữ liệu nhận từ API.
  // Xếp bảng ở frontend; chỉ số của từng nhân viên do backend tính.
  const sortedPerformance = performance.slice();
  sortedPerformance.sort(function (first, second) {
    const revenueDifference = Number(second.revenue) - Number(first.revenue);
    if (revenueDifference) {
      return revenueDifference;
    }
    return Number(first.id) - Number(second.id);
  });
  templateData.monthLabel = "Tháng " + formatDate("n, Y", parseDateTime(from));
  templateData.icon_calendar = svgIcon("calendar", 17);
  templateData.statCards = "";
  for (const card of valuesOf(statCards)) {
    templateData.statCards += renderStatCard(card);
  }
  let reportChartsHtml = "";
  const chartsData = {};
  chartsData.revenue_chart = renderRevenueChart(labels, values);
  const counts = getColumn(stageCounts, "total", "stage");
  const sum = sumValues(counts);
  let i = 0;
  let reportStageRowHtml = "";
  for (const stage of valuesOf([
    "Mới tiếp nhận",
    "Đang tư vấn",
    "Đã gửi báo giá",
    "Đàm phán",
    "Thành công",
    "Thất bại",
  ])) {
    const rowData = {};
    const count = counts[stage] ?? 0;
    rowData.style = Math.max(28, 100 - i * 11);
    rowData.style_1 = [
      "#008c80",
      "#23a392",
      "#46b7a3",
      "#70c6b5",
      "#9bd9c9",
      "#b8d6d1",
    ][i];
    rowData.count = count;
    rowData.stage = escapeHtml(stage);
    if (hasValue(sum)) {
      rowData.label = Math.round((count / sum) * 100);
    } else {
      rowData.label = 0;
    }
    i++;
    reportStageRowHtml += template("report-stage-row", rowData);
  }
  chartsData.stage = reportStageRowHtml;
  reportChartsHtml += template("report-charts", chartsData);
  templateData.salesCharts = reportChartsHtml;
  let reportStaffPerformanceHtml = "";
  const performanceData = {};
  performanceData.date = formatDate("d/m/Y", parseDateTime(from));
  performanceData.date_1 = formatDate("d/m/Y", parseDateTime(to));
  let reportStaffRowHtml = "";
  for (const [i, person] of entries(sortedPerformance)) {
    const rowData = {};
    let percent;
    if (hasValue(person.tasks)) {
      percent = Math.round((person.completed / person.tasks) * 100);
    } else {
      percent = 0;
    }
    rowData.label = i + 1;
    rowData.avatar = avatar(person.name, person.id);
    rowData.person_name = escapeHtml(person.name);
    rowData.person_deals = person.deals;
    rowData.money = formatMoney(person.revenue);
    rowData.percent = percent;
    rowData.percent_6 = percent;
    rowData.person_completed = person.completed;
    rowData.person_tasks = person.tasks;
    reportStaffRowHtml += template("report-staff-row", rowData);
  }
  performanceData.rows = reportStaffRowHtml;
  reportStaffPerformanceHtml += template(
    "report-staff-performance",
    performanceData,
  );
  templateData.staffReport = reportStaffPerformanceHtml;
  return template("reports-page", templateData);
};

// NÚT BẤM CỦA TRANG: tìm theo id/data-* giống trong HTML để xem từng thao tác.
export function initializeReportsPage(signal) {
  // Nút ‹/› trong reports.html phân trang các bảng ngay tại FE; chỉ đổi dòng hiển thị; không gọi backend.
  queryAll(".main-content > section.panel").forEach(function (panel) {
    return setupTablePager(panel, 5, 4, signal);
  });
}

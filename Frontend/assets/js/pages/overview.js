// Nhận dữ liệu JSON từ controller và điền vào mẫu HTML của trang.
import {
  render,
  template,
  valuesOf,
  svgIcon,
  parseDateTime,
  formatDate,
  renderStatCard,
  renderGrowthChart,
  renderSourceChart,
} from "../view-helpers.js";
render.overview = function (pageData) {
  const templateData = {};
  const { month, from, statCards, values, sourceData } = pageData;
  const labels = [];
  const ranges = [];
  const selectedMonth = new Date(month + "-01T12:00:00");
  const daysInMonth = new Date(
    selectedMonth.getFullYear(),
    selectedMonth.getMonth() + 1,
    0,
  ).getDate();
  values.forEach(function (_, index) {
    const firstDay = index * 7 + 1;
    const lastDay = Math.min(firstDay + 6, daysInMonth);
    labels.push("Tuần " + (index + 1));
    ranges.push(
      String(firstDay).padStart(2, "0") +
        " – " +
        String(lastDay).padStart(2, "0") +
        "/" +
        month.slice(5),
    );
  });
  templateData.icon_calendar = svgIcon("calendar", 17);
  templateData.statCards = "";
  for (const card of valuesOf(statCards)) {
    templateData.statCards += renderStatCard(card);
  }
  templateData.monthLabel = "Tháng " + formatDate("n, Y", parseDateTime(from));
  templateData.title =
    "Khách hàng mới lũy kế trong tháng " +
    formatDate("n/Y", parseDateTime(from));
  templateData.label = "Theo tuần";
  templateData.date = formatDate("n, Y", parseDateTime(from));
  templateData.overview_growth_chart = renderGrowthChart(
    labels,
    values,
    ranges,
  );
  templateData.overview_source_chart = renderSourceChart(sourceData);
  return template("overview-page", templateData);
};

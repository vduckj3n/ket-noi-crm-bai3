// PHP trả số liệu JSON; JS render đưa vào data-*. File này tính tọa độ/tỷ lệ hiển thị và vẽ hình, không truy vấn CSDL.
(function initializeCharts() {
  const svgNamespace = "http://www.w3.org/2000/svg";
  let chartNumber = 0;
  function svgElement(tag, attributes = {}, text = "") {
    const element = document.createElementNS(svgNamespace, tag);
    for (const [name, value] of Object.entries(attributes)) {
      element.setAttribute(name, value);
    }
    if (text !== "") {
      element.textContent = text;
    }
    return element;
  }
  function htmlElement(tag, className = "", text = "") {
    const element = document.createElement(tag);
    element.className = className;
    element.textContent = text;
    return element;
  }
  function readData(element, name) {
    return JSON.parse(element.dataset[name]);
  }
  function drawSparkline(svg) {
    const values = readData(svg, "values").map(Number);
    if (!values.length) {
      return;
    }
    const colors = {
      "": "#009d84",
      blue: "#258bed",
      purple: "#9857e8",
      orange: "#ec9c24",
    };
    const color = colors[svg.dataset.tone] || colors[""];
    const lowest = Math.min(...values);
    const highest = Math.max(...values);
    const spread = Math.max(1, highest - lowest);
    const points = values.map(function (value, index) {
      return {
        x: 3 + (index * 84) / Math.max(1, values.length - 1),
        y: highest === lowest ? 25 : 42 - (32 * (value - lowest)) / spread,
      };
    });
    let path = `M ${points[0].x} ${points[0].y}`;
    for (let index = 1; index < points.length; index++) {
      const previous = points[index - 1];
      const current = points[index];
      const middle = (previous.x + current.x) / 2;
      path += ` C ${middle} ${previous.y} ${middle} ${current.y} ${current.x} ${current.y}`;
    }
    const gradientId = "metric-spark-" + ++chartNumber;
    const definitions = svgElement("defs");
    const gradient = svgElement("linearGradient", {
      id: gradientId,
      x1: 0,
      y1: 0,
      x2: 0,
      y2: 1,
    });
    gradient.append(
      svgElement("stop", {
        "stop-color": color,
        "stop-opacity": 0.23,
      }),
    );
    gradient.append(
      svgElement("stop", {
        offset: 1,
        "stop-color": color,
        "stop-opacity": 0,
      }),
    );
    definitions.append(gradient);
    svg.append(definitions);
    svg.append(
      svgElement("path", {
        d: path + " L 87 50 L 3 50 Z",
        fill: `url(#${gradientId})`,
      }),
    );
    svg.append(
      svgElement("path", {
        class: "spark-curve",
        d: path,
        fill: "none",
        stroke: color,
        "stroke-width": 1.8,
        "stroke-linecap": "round",
        "stroke-linejoin": "round",
      }),
    );
  }
  function drawGrowth(svg) {
    const values = readData(svg, "values").map(Number);
    const labels = readData(svg, "labels");
    const ranges = readData(svg, "ranges");
    const maximum = Math.max(4, Math.ceil(Math.max(...values) / 4) * 4);
    const points = values.map(function (value, index) {
      return {
        x: 48 + (index * 580) / Math.max(1, values.length - 1),
        y: 218 - (value / maximum) * 178,
      };
    });
    const gradientId = "growth-fill-" + ++chartNumber;
    const definitions = svgElement("defs");
    const gradient = svgElement("linearGradient", {
      id: gradientId,
      x1: 0,
      y1: 0,
      x2: 0,
      y2: 1,
    });
    gradient.append(
      svgElement("stop", {
        "stop-color": "#10b6a1",
        "stop-opacity": 0.3,
      }),
    );
    gradient.append(
      svgElement("stop", {
        offset: 1,
        "stop-color": "#10b6a1",
        "stop-opacity": 0.03,
      }),
    );
    definitions.append(gradient);
    svg.append(definitions);
    for (let index = 0; index <= 4; index++) {
      const y = 218 - index * 44.5;
      svg.append(
        svgElement("line", {
          class: "chart-grid",
          x1: 48,
          x2: 640,
          y1: y,
          y2: y,
        }),
      );
      svg.append(
        svgElement(
          "text",
          {
            x: 32,
            y: y + 4,
            "text-anchor": "end",
          },
          Math.round((maximum * index) / 4),
        ),
      );
    }
    for (const point of points) {
      svg.append(
        svgElement("line", {
          class: "chart-grid",
          x1: point.x,
          x2: point.x,
          y1: 40,
          y2: 218,
        }),
      );
    }
    const line = points
      .map(function (point) {
        return `${point.x},${point.y}`;
      })
      .join(" ");
    svg.append(
      svgElement("polygon", {
        points: `48,218 ${line} 628,218`,
        fill: `url(#${gradientId})`,
      }),
    );
    svg.append(
      svgElement("polyline", {
        points: line,
        fill: "none",
        stroke: "#00aa96",
        "stroke-width": 2.4,
      }),
    );
    points.forEach(function (point, index) {
      svg.append(
        svgElement("circle", {
          cx: point.x,
          cy: point.y,
          r: 4.5,
          fill: "#00a790",
          stroke: "white",
          "stroke-width": 2,
        }),
      );
      svg.append(
        svgElement(
          "text",
          {
            class: "chart-value",
            x: point.x,
            y: point.y - 13,
            "text-anchor": "middle",
          },
          values[index],
        ),
      );
      svg.append(
        svgElement(
          "text",
          {
            x: point.x,
            y: 242,
            "text-anchor": "middle",
          },
          labels[index],
        ),
      );
      svg.append(
        svgElement(
          "text",
          {
            class: "chart-range",
            x: point.x,
            y: 259,
            "text-anchor": "middle",
          },
          ranges[index],
        ),
      );
    });
  }
  function drawSources(root) {
    const rows = readData(root, "values");
    const labels = readData(root, "labels");
    const counts = Object.fromEntries(
      rows.map(function (row) {
        return [row.source, Number(row.total)];
      }),
    );
    const total = rows.reduce(function (sum, row) {
      return sum + Number(row.total);
    }, 0);
    const colors = ["#00a792", "#3298fb", "#9a63f5", "#ffb644"];
    const svg = svgElement("svg", {
      class: "source-ring",
      viewBox: "0 0 220 220",
      role: "img",
      "aria-label": "Tỷ trọng nguồn khách hàng hiện tại",
    });
    const legend = htmlElement("div", "source-legend");
    svg.append(
      svgElement("circle", {
        cx: 110,
        cy: 110,
        r: 81,
        fill: "none",
        stroke: "#eef3f5",
        "stroke-width": 48,
      }),
    );
    let angle = 0;
    labels.forEach(function (label, index) {
      const count = counts[label] || 0;
      let portion;
      if (total) {
        portion = count / total;
      } else {
        portion = 0;
      }
      if (portion) {
        const length = Math.max(0, portion * 100 - 0.35);
        svg.append(
          svgElement("circle", {
            cx: 110,
            cy: 110,
            r: 81,
            fill: "none",
            stroke: colors[index],
            "stroke-width": 48,
            pathLength: 100,
            "stroke-dasharray": `${length} ${100 - length}`,
            transform: `rotate(${angle - 90} 110 110)`,
          }),
        );
        if (portion >= 0.075) {
          const middle = ((angle + portion * 180) * Math.PI) / 180;
          svg.append(
            svgElement(
              "text",
              {
                x: 110 + Math.sin(middle) * 81,
                y: 114 - Math.cos(middle) * 81,
                "text-anchor": "middle",
                class: "ring-percent",
              },
              Math.round(portion * 100) + "%",
            ),
          );
        }
        angle += portion * 360;
      }
      const item = htmlElement("div");
      const marker = htmlElement("i");
      marker.style.background = colors[index];
      item.append(
        marker,
        htmlElement("span", "", label),
        htmlElement("strong", "", count),
        htmlElement("small", "", Math.round(portion * 100) + "%"),
      );
      legend.append(item);
    });
    svg.append(
      svgElement(
        "text",
        {
          x: 110,
          y: 109,
          "text-anchor": "middle",
          class: "ring-total",
        },
        total.toLocaleString("vi-VN"),
      ),
    );
    svg.append(
      svgElement(
        "text",
        {
          x: 110,
          y: 131,
          "text-anchor": "middle",
          class: "ring-caption",
        },
        "khách hàng",
      ),
    );
    root.append(svg, legend);
  }
  function drawRevenue(svg) {
    const values = readData(svg, "values").map(Number);
    const labels = readData(svg, "labels");
    const maximum = Math.max(1000000, ...values);
    const top = Math.ceil(maximum / 1000000 / 4) * 1000000 * 4;
    for (let index = 0; index <= 4; index++) {
      const y = 220 - index * 45;
      svg.append(
        svgElement("line", {
          class: "gridline",
          x1: 65,
          y1: y,
          x2: 625,
          y2: y,
        }),
      );
      svg.append(
        svgElement(
          "text",
          {
            x: 52,
            y: y + 4,
            "text-anchor": "end",
          },
          Math.round((top * index) / 4 / 1000000) + " tr",
        ),
      );
    }
    values.forEach(function (value, index) {
      const x = 85 + index * 89;
      const height = (value / top) * 180;
      svg.append(
        svgElement("rect", {
          x,
          y: 220 - height,
          width: 37,
          height,
          rx: 3,
          fill: index === values.length - 1 ? "#008c80" : "#39b5a4",
        }),
      );
      svg.append(
        svgElement(
          "text",
          {
            class: "revenue-value",
            x: x + 18,
            y: Math.max(25, 210 - height),
            "text-anchor": "middle",
          },
          Math.round(value / 1000000).toLocaleString("en-US"),
        ),
      );
      svg.append(
        svgElement(
          "text",
          {
            x: x + 18,
            y: 246,
            "text-anchor": "middle",
          },
          labels[index],
        ),
      );
    });
  }
  function renderCharts() {
    const renderers = {
      sparkline: drawSparkline,
      growth: drawGrowth,
      sources: drawSources,
      revenue: drawRevenue,
    };
    document.querySelectorAll("[data-chart]").forEach(function (element) {
      element.replaceChildren();
      renderers[element.dataset.chart](element);
    });
  }
  document.addEventListener("crm:page-loaded", renderCharts);
})();

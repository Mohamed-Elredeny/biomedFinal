<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Monthly Maintenance Report - Maternity Hospital</title>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --bg: #f4f6f9;
            --card: #fff;
            --muted: #6b7280;
            --accent: #0b6efd;
            --success: #28a745;
            --warning: #f59e0b;
            --danger: #dc3545;
            font-family: Inter, "Segoe UI", Roboto, Arial, sans-serif;
        }

        html,
        body {
            height: 100%;
        }

        body {
            margin: 0;
            background: var(--bg);
            color: #111;
            line-height: 1.4;
        }

        .page {
            max-width: 1100px;
            margin: 28px auto;
            padding: 22px;
            background: var(--card);
            border-radius: 10px;
            box-shadow: 0 6px 24px rgba(12, 18, 31, 0.06);
        }

        header {
            display: flex;
            align-items: flex-start;
            gap: 18px;
            border-bottom: 1px solid #eef2f7;
            padding-bottom: 14px;
        }

        .title-block {
            flex: 1;
        }

        .site-title {
            font-size: 20px;
            margin: 0;
            color: var(--accent);
            font-weight: 700;
        }

        .report-title {
            font-size: 18px;
            margin: 6px 0 0 0;
        }

        .meta {
            color: var(--muted);
            font-size: 13px;
            margin-top: 6px;
        }

        /* Dashboard summary row */
        .summary-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin-top: 18px;
        }

        .summary-card {
            background: var(--card);
            padding: 16px;
            border-radius: 10px;
            border-left: 6px solid #e6eefc;
            box-shadow: 0 1px 6px rgba(12, 18, 31, 0.04);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .summary-num {
            font-size: 26px;
            font-weight: 800;
            color: #0b4fd6;
        }

        .summary-label {
            color: var(--muted);
            font-size: 13px;
            margin-top: 6px;
        }

        /* PPM yearly chart container */
        .ppm-chart-card {
            margin-top: 18px;
            background: var(--card);
            padding: 14px;
            border-radius: 10px;
            box-shadow: 0 1px 6px rgba(12, 18, 31, 0.04);
        }

        .grid-two {
            display: grid;
            grid-template-columns: 1fr 420px;
            gap: 18px;
            margin-top: 20px;
        }

        /* Maintenance summary cards */
        .cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
        }

        .card {
            background: var(--card);
            padding: 12px;
            border-radius: 10px;
            border-left: 6px solid #f1f5f9;
            box-shadow: 0 1px 6px rgba(12, 18, 31, 0.04);
            text-align: center;
        }

        .card .num {
            font-size: 20px;
            font-weight: 700;
        }

        .card .label {
            font-size: 13px;
            color: var(--muted);
            margin-top: 6px;
        }

        /* charts and table */
        .charts {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .chart-box {
            background: var(--card);
            padding: 14px;
            border-radius: 10px;
            box-shadow: 0 1px 6px rgba(12, 18, 31, 0.04);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            font-size: 14px;
        }

        th,
        td {
            padding: 10px;
            border-bottom: 1px solid #f1f5f9;
            text-align: left;
        }

        th {
            background: #fbfdff;
            font-weight: 700;
            color: #24303f;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 999px;
            color: #fff;
            font-size: 13px;
        }

        .completed {
            background: var(--success);
        }

        .inprogress {
            background: var(--warning);
            color: #2b2b2b;
        }

        .pending {
            background: var(--danger);
        }

        footer {
            margin-top: 26px;
            color: var(--muted);
            font-size: 13px;
            text-align: center;
        }

        @media (max-width: 1000px) {
            .grid-two {
                grid-template-columns: 1fr;
            }

            .charts {
                grid-template-columns: 1fr;
            }

            .summary-row,
            .cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media print {
            body {
                background: white;
            }

            .page {
                box-shadow: none;
                margin: 0;
                border-radius: 0;
            }

            header {
                page-break-after: avoid;
            }
        }
    </style>
</head>

<body>
    <div class="page">
        <header>
            <div class="title-block">
                <div class="site-title">
                    Maternity Hospital — Biomedical Department
                </div>
                <div class="report-title">
                    Monthly Maintenance Report — September 2025
                </div>
                <div class="meta">
                    Prepared by: CMMS System · Generated: <span id="genDate"></span>
                </div>
            </div>
            <div style="text-align: right; color: var(--muted); font-size: 13px">
                <!-- small place for optional notes -->
                Report ID: MH-BIO-2025-09
            </div>
        </header>

        <!-- Dashboard summary (from screenshot) -->
        <section class="summary-row" aria-label="Dashboard summary">
            <div class="summary-card" style="border-left-color: #c6e7f8">
                <div class="summary-num">207</div>
                <div class="summary-label">PPM of Month</div>
            </div>
            <div class="summary-card" style="border-left-color: #e6f0ff">
                <div class="summary-num">1,688</div>
                <div class="summary-label">Equipment</div>
            </div>
            <div class="summary-card" style="border-left-color: #eaf7ec">
                <div class="summary-num">50</div>
                <div class="summary-label">Workorders</div>
            </div>
            <div class="summary-card" style="border-left-color: #fff0f0">
                <div class="summary-num">0</div>
                <div class="summary-label">Purchase Orders Amount</div>
            </div>
        </section>

        <!-- PPM yearly chart -->
        <section class="ppm-chart-card" aria-label="PPM Yearly Plan">
            <h3 style="margin: 0 0 8px 0; color: #1f2937">PPM Yearly Plan</h3>
            <div style="height: 280px">
                <canvas id="ppmYearChart"></canvas>
            </div>
        </section>

        <!-- Maintenance summary + charts -->
        <div class="grid-two">
            <div>
                <div style="margin-top: 12px">
                    <div class="cards">
                        <div class="card" style="border-left-color: #28a745;">
                            <div class="num">42</div>
                            <div class="label">Total Work Orders</div>
                        </div>
                        <div class="card" style="border-left-color: #28a745;">
                            <div class="num">86%</div>
                            <div class="label">Completion Rate</div>
                        </div>
                        <div class="card" style="border-left-color: #28a745;)">
                            <div class="num">2.3 h</div>
                            <div class="label">Avg. Response Time</div>
                        </div>
                        <div class="card" style="border-left-color: #28a745;)">
                            <div class="num">12,540 SAR</div>
                            <div class="label">Total Cost</div>
                        </div>
                    </div>
                </div>

                <!-- Recent maintenance table -->
                <div style="margin-top: 18px">
                    <h3 style="margin: 0 0 8px 0; color: #1f2937">
                        Recent Maintenance Activities
                    </h3>
                    <table aria-label="Recent maintenance activities table">
                        <thead>
                            <tr>
                                <th>Work Order ID</th>
                                <th>Department</th>
                                <th>Issue</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Duration</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>#1234</td>
                                <td>Emergency</td>
                                <td>AC Not Working</td>
                                <td>High</td>
                                <td><span class="status-badge completed">Completed</span></td>
                                <td>2h 15m</td>
                            </tr>
                            <tr>
                                <td>#1235</td>
                                <td>Surgery</td>
                                <td>Light Fixture</td>
                                <td>Medium</td>
                                <td><span class="status-badge completed">Completed</span></td>
                                <td>1h 30m</td>
                            </tr>
                            <tr>
                                <td>#1236</td>
                                <td>Radiology</td>
                                <td>Calibration</td>
                                <td>Medium</td>
                                <td>
                                    <span class="status-badge inprogress">In Progress</span>
                                </td>
                                <td>3h 45m</td>
                            </tr>
                            <tr>
                                <td>#1237</td>
                                <td>ICU</td>
                                <td>Oxygen Supply</td>
                                <td>High</td>
                                <td><span class="status-badge completed">Completed</span></td>
                                <td>4h 20m</td>
                            </tr>
                            <tr>
                                <td>#1238</td>
                                <td>Pharmacy</td>
                                <td>Refrigerator</td>
                                <td>Medium</td>
                                <td><span class="status-badge pending">Pending</span></td>
                                <td>-</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <aside>
                <div class="charts">
                    <div class="chart-box">
                        <h4 style="margin: 0 0 10px 0; color: #1f2937">
                            Task Status Distribution
                        </h4>
                        <canvas id="statusChart" height="200"></canvas>
                    </div>

                    <div class="chart-box">
                        <h4 style="margin: 0 0 10px 0; color: #1f2937">
                            Tasks per Department
                        </h4>
                        <canvas id="deptChart" height="200"></canvas>
                    </div>
                </div>
            </aside>
        </div>

        <footer>
            Source: CMMS System — Data extracted from dashboard screenshot. For
            dynamic updates, replace the static arrays in the script with your CMMS
            JSON or database feed.
        </footer>
    </div>

    <script>
        // Fill generated date
        document.getElementById("genDate").textContent =
            new Date().toLocaleString();

        /* ===== PPM Yearly Plan (bar) =====
           Values extracted from the screenshot:
           Jan:200, Feb:340, Mar:310, Apr:210, May:160, Jun:260,
           Jul:270, Aug:350, Sep:290, Oct:210, Nov:190, Dec:220
        */
        const ppmCtx = document.getElementById("ppmYearChart").getContext("2d");
        new Chart(ppmCtx, {
            type: "bar",
            data: {
                labels: [
                    "Jan",
                    "Feb",
                    "Mar",
                    "Apr",
                    "May",
                    "Jun",
                    "Jul",
                    "Aug",
                    "Sep",
                    "Oct",
                    "Nov",
                    "Dec",
                ],
                datasets: [{
                    label: "PPM Yearly Plan",
                    data: [
                        200, 340, 310, 210, 160, 260, 270, 350, 290, 210, 190, 220,
                    ],
                    backgroundColor: "rgba(11,110,237,0.12)",
                    borderColor: "rgba(11,110,237,0.9)",
                    borderWidth: 1,
                    borderRadius: 5,
                    barThickness: 20,
                }, ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 400, // limit the top of the scale
                        ticks: {
                            stepSize: 50
                        }, // nice even steps
                    },
                    x: {
                        ticks: {
                            color: "#555"
                        }
                    },
                },
            },
        });

        /* ===== Task Status Doughnut =====
           Example: Completed 30, In Progress 7, Pending 5
        */
        const statusCtx = document.getElementById("statusChart").getContext("2d");
        new Chart(statusCtx, {
            type: "doughnut",
            data: {
                labels: ["Completed", "In Progress", "Pending"],
                datasets: [{
                    data: [30, 7, 5],
                    backgroundColor: ["#28a745", "#f59e0b", "#dc3545"],
                    hoverOffset: 6,
                }, ],
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: "bottom"
                    }
                },
                maintainAspectRatio: false,
            },
        });

        /* ===== Tasks per Department (bar) =====
           Example counts inferred from table/dashboard:
           Emergency 10, Surgery 8, Radiology 9, ICU 7, Pharmacy 8
        */
        const deptCtx = document.getElementById("deptChart").getContext("2d");
        new Chart(deptCtx, {
            type: "bar",
            data: {
                labels: ["Emergency", "Surgery", "Radiology", "ICU", "Pharmacy"],
                datasets: [{
                    label: "Tasks",
                    data: [10, 8, 9, 7, 8],
                    backgroundColor: "rgba(11,110,237,0.14)",
                    borderColor: "rgba(11,110,237,0.9)",
                    borderWidth: 1,
                    borderRadius: 6,
                }, ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 2
                        }
                    }
                },
            },
        });
    </script>
</body>

</html>

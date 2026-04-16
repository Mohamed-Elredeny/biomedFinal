<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Maintenance Activity Report - June 2023</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f9f9f9;
        }

        .report-container {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .report-header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #3498db;
            padding-bottom: 20px;
        }

        .report-header h1 {
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .report-header p {
            color: #7f8c8d;
            font-size: 18px;
        }

        .section {
            margin-bottom: 30px;
        }

        .section h2 {
            color: #2c3e50;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th,
        td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f8f9fa;
            color: #2c3e50;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .summary-item {
            text-align: center;
            padding: 15px;
            border-radius: 8px;
            background-color: #f8f9fa;
        }

        .summary-value {
            font-size: 24px;
            font-weight: bold;
            color: #3498db;
            margin-bottom: 5px;
        }

        .summary-label {
            color: #7f8c8d;
            font-size: 14px;
        }

        .status-completed {
            color: #27ae60;
            font-weight: bold;
        }

        .status-progress {
            color: #f39c12;
            font-weight: bold;
        }

        .status-pending {
            color: #e74c3c;
            font-weight: bold;
        }

        .priority-high {
            color: #e74c3c;
            font-weight: bold;
        }

        .priority-medium {
            color: #f39c12;
            font-weight: bold;
        }

        .report-footer {
            text-align: center;
            margin-top: 40px;
            color: #7f8c8d;
            font-size: 14px;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }

        @media print {
            body {
                background-color: white;
                padding: 0;
            }

            .report-container {
                box-shadow: none;
                padding: 0;
            }
        }

        @media (max-width: 768px) {
            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>

<body>
    <div class="report-container">
        <div class="report-header">
            <h1>Maintenance Activity Report</h1>
            <p>June 1-30, 2023 | Generated: July 5, 2023</p>
        </div>

        <div class="section">
            <h2>Summary</h2>
            <div class="summary-grid">
                <div class="summary-item">
                    <div class="summary-value">42</div>
                    <div class="summary-label">Total Tasks</div>
                </div>
                <div class="summary-item">
                    <div class="summary-value">86%</div>
                    <div class="summary-label">Completion Rate</div>
                </div>
                <div class="summary-item">
                    <div class="summary-value">2.3h</div>
                    <div class="summary-label">Avg. Response Time</div>
                </div>
                <div class="summary-item">
                    <div class="summary-value">$12,540</div>
                    <div class="summary-label">Total Cost</div>
                </div>
            </div>
        </div>

        <div class="section">
            <h2>Task Status Overview</h2>
            <table>
                <thead>
                    <tr>
                        <th>Priority</th>
                        <th>Count</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="priority-high">High</td>
                        <td>12</td>
                        <td><span class="status-completed">Completed: 10</span></td>
                    </tr>
                    <tr>
                        <td class="priority-medium">Medium</td>
                        <td>18</td>
                        <td><span class="status-progress">In Progress: 5</span></td>
                    </tr>
                    <tr>
                        <td>Low</td>
                        <td>12</td>
                        <td><span class="status-pending">Pending: 7</span></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="section">
            <h2>Recent Maintenance Activities</h2>
            <table>
                <thead>
                    <tr>
                        <th>Work Order ID</th>
                        <th>Department</th>
                        <th>Issue Type</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Time Spent</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>#1234</td>
                        <td>Emergency</td>
                        <td>AC Not Working</td>
                        <td class="priority-high">High</td>
                        <td class="status-completed">Completed</td>
                        <td>2h 15m</td>
                    </tr>
                    <tr>
                        <td>#1235</td>
                        <td>Surgery</td>
                        <td>Light Fixture</td>
                        <td class="priority-high">High</td>
                        <td class="status-completed">Completed</td>
                        <td>1h 30m</td>
                    </tr>
                    <tr>
                        <td>#1236</td>
                        <td>Radiology</td>
                        <td>Equipment Calibration</td>
                        <td class="priority-medium">Medium</td>
                        <td class="status-progress">In Progress</td>
                        <td>3h 45m</td>
                    </tr>
                    <tr>
                        <td>#1237</td>
                        <td>ICU</td>
                        <td>Oxygen Supply</td>
                        <td class="priority-high">High</td>
                        <td class="status-completed">Completed</td>
                        <td>4h 20m</td>
                    </tr>
                    <tr>
                        <td>#1238</td>
                        <td>Pharmacy</td>
                        <td>Refrigerator Maintenance</td>
                        <td class="priority-medium">Medium</td>
                        <td class="status-pending">Pending</td>
                        <td>-</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="report-footer">
            <p>Report generated by Hospital Maintenance System | Confidential</p>
        </div>
    </div>
</body>

</html>

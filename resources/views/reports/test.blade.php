<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Work Order Report</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 40px;
        }

        .header-section {
            display: flex;
            justify-content: space-between;
            border-bottom: 2px solid #ccc;
            /* padding-bottom: 10px; */
            /* margin-bottom: 10px; */
        }

        /* .ar-text {
            text-align: right;
            direction: rtl;
        } */

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        th,
        td {
            border: 1px solid #ddd;
            /* padding: 8px; */
            text-align: left;
        }

        th {
            background-color: #f2f2f2;
            font-size: 0.9em
        }

        .details-table td:nth-child(even) {
            /* font-weight: bold; */
        }

        .checklist-table td,
        .checklist-table th {
            text-align: center;
            padding: 8px;
        }

        .checklist-table td:first-child,
        .checklist-table th:nth-child(2) {
            text-align: left;
        }

        /* .signature-box {
            border: 1px solid #000;
            padding: 10px;
            margin-top: 5px;
            height: 50px;
        } */

        /* .signatures-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        } */

        .tblheader {}

        .tblheader td {
            border: :none
        }

        .tblsignatire {
            font-size: 18px;
            margin-top: 20px;
        }

        .tblsignatire td {
            border: :none
        }

        .details-table td {
            font-size: 14px;
            padding: 4px;
        }

        .tblsparepart {
            padding: 8px;
        }
    </style>
</head>

<body>

    <div>


        <table class="tblheader" style=" font-size: 16px;">
            <tr>
                <td align="left">
                    Kingdome of Saudi Arabia<br>
                    Ministry of Health<br>
                    General Hospital<br>
                    Biomedical Department<br>
                    Contractor:Company
                </td>

                <td align="center">
                    <img src="moh.png" style="width:120px;">
                </td>

                <td align="right">
                    لمملكة العربية السعودية<br>
                    وزارة الصح<br>
                    مستشفي<br>
                    الصيانة الطبي<br>
                    المقاول : شركة
                </td>
            </tr>
        </table>
    </div>

    <h4 align="center"> WorkOrder No : 123</h4>


    {{-- <h2>Work Order Details</h2> --}}
    <table class="details-table">
        <tr>
            <th style="width: 20%;">WO Date:</th>
            <td style="width: 30%;">06-10-2025</td>
            <th style="width: 20%;">WO Type:</th>
            <td style="width: 30%;">PPM</td>
        </tr>
        <tr>
            <th>WO Status:</th>
            <td></td>
            <th>Site:</th>
            <td>Hospital</td>
        </tr>
        <tr>
            <th>Department:</th>
            <td>الطوارئ</td>
            <th>Equipment:</th>
            <td>THERMOMETER</td>
        </tr>
        <tr>
            <th>Manuafcture:</th>
            <td>WELCH ALLYN</td>
            <th>Model:</th>
            <td>NIL</td>
        </tr>
        <tr>
            <th>SN:</th>
            <td>12162776</td>
            <th>Equip Code:</th>
            <td>ERD-41</td>
        </tr>
        <tr>
            <th>Caller:</th>
            <td>biomed admin</td>
            <th>Engineer:</th>
            <td>Eng Sayed</td>
        </tr>
        <tr>
            <th>Start Date:</th>
            <td></td>
            <th>Finish Date:</th>
            <td></td>
        </tr>
    </table>

    <h3 style="margin-top: 40px">Checklist</h3>
    <div style=" height: 300px;">

        <table class="checklist-table">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 85%;">Procedure</th>
                    <th style="width: 10%;">OK</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td>VISUAL INSPECTION, THE APPERANCE OF THE UNIT FOR ANY DAMAGE</td>
                    <td><input type="checkbox"></td>
                </tr>
                <tr>
                    <td>2</td>
                    <td>CHECK MECHANICAL PART</td>
                    <td><input type="checkbox"></td>
                </tr>
                <tr>
                    <td>3</td>
                    <td>CLEAN AND LUBRICATE EXTERNAL MECHANISM IF NEEDED</td>
                    <td><input type="checkbox"></td>
                </tr>
                <tr>
                    <td>4</td>
                    <td>CHECK ANALOG / DIGITAL MEASURMENT INDICATOR FOR ACCURACY</td>
                    <td><input type="checkbox"></td>
                    {{-- <td>&Pi;</td> --}}
                </tr>
                <tr>
                    <td>5</td>
                    <td>CHECK THE BATTERY STATUS</td>
                    <td><input type="checkbox"></td>
                </tr>
                <tr>
                    <td>6</td>
                    <td>CHECK LCD AND ALL SEGMENT ARE ILLUMINATED</td>
                    <td><input type="checkbox"></td>
                </tr>
            </tbody>
        </table>
    </div>

    <h3>Spare Part</h3>
    <div style=" height: 150px;">

        <table class="tblsparepart">
            <thead>
                <tr style="  height: 10px !important">
                    <th>#</th>
                    <th>Part Name</th>
                    <th>Part Number</th>
                    <th>Qty</th>
                </tr>
            </thead>
            <tbody>
                <tr height=20px>
                    <td> &nbsp;</td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
                <tr height=20px>
                    <td> &nbsp;</td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
                <tr height=20px>
                    <td>&nbsp; </td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>
    {{-- <h3>Signatures</h3> --}}
    {{-- <div class="signatures-grid"> --}}






    <table class="tblsignatire">
        <tr>
            <td>
                Biomedical<br>
                Name :<br>
                Signature <br>
                Date :<br>
            </td>


            <td align="left">
                Department<br>
                Name :<br>
                Signature :<br>
                Date :<br>
            </td>
            <td>
                Director<br>
                Name :<br>
                Signature :<br>
                Date :<br>
            </td>
        </tr>


    </table>
    {{-- </div> --}}
</body>

</html>

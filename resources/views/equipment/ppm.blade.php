<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Equipment Report</title>

    <style>
        body {
            font-family: 'XBRiyaz', sans-serif;
        }

        .invoice-box {
            max-width: 800px;
            margin: auto;
            padding: 1px;
            border: 1px solid #eee;
            /* box-shadow: 0 0 10px rgba(0, 0, 0, .15); */
            font-size: 16px;
            line-height: 20px;
            font-family: 'XBRiyaz', sans-serif;
            color: #555;
        }

        .invoice-box table {
            width: 100%;
            line-height: inherit;
            /*1 text-align: left; */
        }

        .invoice-box table td {
            padding: 5px;
            vertical-align: top;
        }



        /** RTL **/
        .rtl {
            direction: rtl;
            font-family: 'XBRiyaz', sans-serif;
        }

        /* .rtl table {
        text-align: right;
    } */

        .rtl table tr td:nth-child(2) {
            /*2 text-align: left; */
        }

        @page {
            header: page-header;
            footer: page-footer;
        }

        .fixed-header,
        .fixed-footer {
            width: 100%;
            position: fixed;
            /* background: #333; */
            padding: 10px 0;
            /* color: #fff; */
        }

        .fixed-header {
            top: 0;
        }

        .fixed-footer {
            bottom: 0;
        }
    </style>
</head>

<body>


    MOI-Forensic Lab Maintenance
</body>

</html>
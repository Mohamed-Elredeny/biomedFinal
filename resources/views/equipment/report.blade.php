<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Equipment Report</title>

    <style>
        /* * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'XBRiyaz', sans-serif;
        } */

        table {
            width: 100%;
        }



        td,
        th {
            padding: 5px;
            vertical-align: top;
        }






        .data td:nth-child(1) {
            font-weight: bold;
            width: 40%;
            font-size: 16px;
        }

        .data td:nth-child(2) {
            /* font-weight:bold; */
            width: 60%;
            font-size: 16px;
            text-align: left
        }
    </style>
</head>

<body>
    @foreach ($equipments as $index => $equipment)
        <div style= "page-break-after: always;">
            <table>
                <tr>
                    <td align="left">
                        {{ $project->country_en }}<br>
                        {{ $project->ministry_en }}<br>
                        {{ $project->project_en }}<br>
                        {{ $project->department_en }}<br>
                        {{ $project->contractor_en }}
                    </td>

                    <td align="center">
                        <img src="{{ storage_path('app/public/') . $project->image }}" style="width:120px;">
                    </td>

                    <td align="right">
                        {{ $project->country_ar }}<br>
                        {{ $project->ministry_ar }}<br>
                        {{ $project->project_ar }}<br>
                        {{ $project->department_ar }}<br>
                        {{ $project->contractor_ar }}
                    </td>
                </tr>
            </table>
            <hr>
            <h4 align="center"> Equipment Code : {{ $equipment->code }}</h4>


            <table class="table table-hover data">


                <tr>
                    <td> Barcode: </td>
                    <td><?php echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG($equipment->code, 'C39', 1, 35) . '" alt="barcode"   />'; ?> </td>
                </tr>
                <tr>
                    <td> Name: </td>
                    <td>{{ $equipment->equipname->name_en }} </td>
                </tr>
                <tr>
                    <td> Code: </td>
                    <td> {{ $equipment->code }} </td>
                </tr>
                <tr>
                    <td> Manufacturer:</td>
                    <td> {{ $equipment->manufacturer->name_en }} </td>
                </tr>
                <tr>
                    <td> Model: </td>
                    <td>{{ $equipment->model }} </td>
                </tr>
                <tr>
                    <td> Serial Number:</td>
                    <td> {{ $equipment->serial_number }} </td>
                </tr>
                <tr>
                    <td> Department: </td>
                    <td>{{ $equipment->department->name_en }} </td>
                </tr>
                <tr>
                    <td> Room: </td>
                    <td>{{ $equipment->room }} </td>
                </tr>

                <tr>
                    <td> Site:</td>
                    <td> {{ $equipment->site->name_en }} </td>
                </tr>
                <tr>
                    <td> Supplier: </td>
                    <td>{{ $equipment->company->name_en }} </td>
                </tr>
                <tr>
                    <td> Install Date: </td>
                    <td> {{ $equipment->install_date ? $equipment->install_date->format('d-m-Y') : ' ' }} </td>
                </tr>
                <tr>
                    <td> Warranty End Date:</td>
                    <td> {{ $equipment->warranty_end_date ? $equipment->warranty_end_date->format('d-m-Y') : ' ' }}
                    </td>
                </tr>
                <tr>
                    <td> Class: </td>
                    <td> {{ $equipment->class }} </td>
                </tr>
                <tr>
                    <td> Purchase Number:</td>
                    <td> {{ $equipment->purchase_number }} </td>
                </tr>
                <tr>
                    <td> Purchase Date:</td>
                    <td> {{ $equipment->purchase_date }} </td>
                </tr>
                <tr>
                    <td> Price: </td>
                    <td> {{ $equipment->price }} </td>
                </tr>

                <tr>
                    <td> MANUFACTURING DATE: </td>
                    <td> {{ $equipment->manufacture_date }} </td>
                </tr>
                <tr>
                    <td> ECRI CODE: </td>
                    <td> {{ $equipment->ecri_code }} </td>
                </tr>
                <tr>
                    <td> ECRI Name: </td>
                    <td> {{ $equipment->ecri_name }} </td>
                </tr>



            </table>


        </div>
    @endforeach


</body>

</html>

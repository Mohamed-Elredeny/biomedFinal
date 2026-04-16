<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Work Order</title>
    
    <style>
    body {
        font-family: 'XBRiyaz' , sans-serif;
    }
    .invoice-box {
        max-width: 800px;
        margin: auto;
        padding: 1px;
        border: 1px solid #eee;
       /* box-shadow: 0 0 10px rgba(0, 0, 0, .15); */
        font-size: 16px;
        line-height: 20px;
        font-family: 'XBRiyaz' , sans-serif;
        color: #555;
    }
    
    .invoice-box table {
        width: 100%;
        line-height: inherit;
        text-align: left;
    }
    
    .invoice-box table td {
        padding: 5px;
        vertical-align: top;
    }
    
    /* .invoice-box table tr td:nth-child(2) {
        text-align: right;
    } */
    
    /* .invoice-box table tr.top table td {
        padding-bottom: 10px;
    } */
    
    /* .invoice-box table tr.top table td.title {
        font-size: 20px;
        line-height: 25px;
        color: #333;
    } */
    
    /* .invoice-box table tr.information table td {
        padding-bottom: 40px;
    } */
    
    /* .invoice-box table tr.heading td {
        background: #eee;
        border-bottom: 1px solid #ddd;
        font-weight: bold;
    } */
    
    /* .invoice-box table tr.details td {
        padding-bottom: 20px;
    } */
    
    /* .invoice-box table tr.item td{
        border-bottom: 1px solid #eee;
    }
    
    .invoice-box table tr.item.last td {
        border-bottom: none;
    } */
    
    /* .invoice-box table tr.total td:nth-child(2) {
        border-top: 2px solid #eee;
        font-weight: bold;
    } */
    
    @media only screen and (max-width: 600px) {
        .invoice-box table tr.top table td {
            width: 100%;
            display: block;
            text-align: center;
        }
        
        .invoice-box table tr.information table td {
            width: 100%;
            display: block;
            text-align: center;
        }
        table, th, td {
  border: 1px solid black;
  border-collapse: collapse;
}
    }
    
    /** RTL **/
    .rtl {
        direction: rtl;
        font-family: 'XBRiyaz' , sans-serif;
    }
    
    /* .rtl table {
        text-align: right;
    } */
    
    .rtl table tr td:nth-child(2) {
        text-align: left;
    }

    @page {
	header: page-header;
	footer: page-footer;
      }

      .fixed-header, .fixed-footer{
        width: 100%;
        position: fixed;        
        /* background: #333; */
        padding: 10px 0;
        /* color: #fff; */
    }
    .fixed-header{
        top: 0;
    }
    .fixed-footer{
        bottom: 0;
    }    
    </style>
</head>

<body>
    <div class="invoice-box  rtl">
    <div class="fixed-header">
       
        <table cellpadding="0" cellspacing="0">
            <!-- <tr class="top">
                <td >
                    <table> -->
                        <tr>
                        <td>
                        {{$project->country_ar}}<br>
                        {{$project->ministry_ar}}<br>
                        {{$project->project_ar}}<br>
                        {{$project->department_ar}}<br>
                        {{$project->contractor_ar}}

                            </td>
                            <td class="title">
                                <!-- <img src="moh.png" style="width:100px;"> -->  
                                <!-- src="{{ asset('uploads/product_images/default.png') }}" -->
                                <!-- @php $path="uploads/project/". {{$project->image}}  -->
                                <img src="{{ ('uploads/project/'. $project->image) }}"  style="width:120px;">

                            </td>
                            
                            <td align="left">
                            {{$project->country_en}}<br>
                        {{$project->ministry_en}}<br>
                        {{$project->project_en}}<br>
                        {{$project->department_en}}<br>
                        {{$project->contractor_en}}


                            </td>
                        </tr>
                    <!-- </table>
                </td>
            </tr> -->
            </tr>
        </table>
    </div>
  
    </div>
 <h4 align="center"> Equipment Code : {{ $equipment->code }}</h4> 
           <div class="invoice-box  ">
                    <table cellpadding="0" cellspacing="0"  style=" border: 1px solid black; font-size: 12px;">
                    
                        <tr>  <td > Equipment Name: {{ $equipment->equipname->name_en }}   </td>            </tr>
                        <tr>  <td > Equipment Code:  {{ $equipment->code }}   </td>            </tr>
                        <tr>  <td > Equipment Manufacturer: {{ $equipment->manufacturer->name_en }}   </td>            </tr>
                        <tr>  <td > Equipment Model: {{ $equipment->model }}   </td>            </tr>
                        <tr>  <td > Equipment Serial Number: {{ $equipment->serial_number }}   </td>            </tr>
                        <tr>  <td > Equipment Department: {{ $equipment->department->name_en }}   </td>            </tr>
                        <tr>  <td > Equipment Site: {{ $equipment->site->name_en }}   </td>            </tr>
                        <tr>  <td > Equipment Supplier: {{ $equipment->company->name_en }}   </td>            </tr>
                        <tr>  <td > Equipment Install Date: {{ $equipment->install_date }}   </td>            </tr>
                        <tr>  <td > Equipment Warranty Date: {{ $equipment->warranty_end_date }}   </td>            </tr>
                        <tr>  <td > Equipment Class:  {{ $equipment->class }}   </td>            </tr>
                        <tr>  <td > Equipment Purchase Number:  {{ $equipment->purchase_number }}   </td>            </tr>
                        <tr>  <td > Equipment Purchase Date:  {{ $equipment->purchase_date }}   </td>            </tr>
                        <tr>  <td > Equipment Price:  {{ $equipment->price }}   </td>            </tr>
                       
                          

                    </table>
            </div>
                 
</body>
</html>
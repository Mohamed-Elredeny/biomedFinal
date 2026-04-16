<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Subcontract</title>
    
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
 <h4 align="center"> Subcontract No : {{$subcontract->contract_no}}</h4> 
           <div class="invoice-box  ">
             <table cellpadding="0" cellspacing="0"  style=" border: 1px solid black; font-size: 12px;">
                    <!-- <table> -->
                        <tr>
                        <td > Contract No: {{$subcontract->contract_no}}  </td>  
                             
                           
                            <td align="left">   Contract Company: {{$subcontract->company->name_en}}  </td>
                          
                           
                          
                        </tr>
                        <tr>
                        <td > Start Date: {{$subcontract->start_date}}  </td>  
                             
                           
                            <td align="left">   End Date: {{$subcontract->end_date}}  </td>
                          
                           
                          
                        </tr>
                        <tr>
                        <td > Equipment Count: {{$subcontract->equipment_count}}  </td>      
                                
                           
                            <td align="left">    Price: {{$subcontract->price}}   </td>    
                          
                           
                          
                        </tr>
                        
                        </table>
                  </div>
                

                <h6 align="left" style="margin-bottom: 1px;">Contract Equipment </h6>
                <div class="invoice-box  "  style="margin-bottom: 1px;">
                <table class="table table-hover" style="font-size: 12px;">

<thead>
<tr>
<th align="left">#</th>
<th align="left">Equip Code</th>
<th align="left">Equip Name</th>

<th align="left">Manufacturer</th>
<th align="left">Model</th>
<th align="left">Serial Number</th>

</tr>
</thead>

<tbody>
@foreach ($equipment as $index=>$equip)
<tr>
<td>  {{$loop->iteration}} </td>
<td>{{ $equip->code }}</td>
<td>{{ $equip->equipname->name_en }}</td>
 <td>{{ $equip->manufacturer->name_en }}</td>
 <td>{{ $equip->model }}</td>
 <td>{{ $equip->serial_number }}</td>



</tr>

@endforeach
</tbody>

</table>
    </div>      
       
              
</body>
</html>
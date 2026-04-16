<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Subcontracts Report</title>
    
    <style>
        *{
         margin: 0;  
         padding: 0; 
         box-sizing:border-box;
        }
    body {
        font-family: 'XBRiyaz' , sans-serif;
    }
    
    table{
        width: 100%; 
    }
    
   
    
    .invoice-box table td {
        padding: 5px;
        vertical-align: top;
    }
    
   
    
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
        /* table, th, td {
  border: 1px solid black;
  border-collapse: collapse;
} */
    }
    
    @media print {
    body{
        width: 21cm;
        height: 29.7cm;
        /* margin: 30mm 45mm 30mm 45mm;  */
       
   } 
}   
   /* .data td{
    width:25%;
   }  */
   .data td:nth-child(1) , .data td:nth-child(3){
    font-weight:bold;
    width:25%;
    font-size :13px;
}
.data td:nth-child(2) , .data td:nth-child(4){
    /* font-weight:bold; */
    width:25%;
    font-size: 12px;
}

}
    </style>
</head>

<body>
   
            <table cellpadding="0" cellspacing="0">
                <tr>
                    <td align="left">
                        {{$project->country_en}}<br>
                        {{$project->ministry_en}}<br>
                        {{$project->project_en}}<br>
                        {{$project->department_en}}<br>
                        {{$project->contractor_en}}
                    </td>
                
                    <td   align="center">
                        <img src="{{ ('uploads/project/'. $project->image) }}"  style="width:120px;">
                    </td>
                        
                    <td align="right">
                        {{$project->country_ar}}<br>
                        {{$project->ministry_ar}}<br>
                        {{$project->project_ar}}<br>
                        {{$project->department_ar}}<br>
                        {{$project->contractor_ar}}
                    </td>
                </tr>
            </table>
       
        <h4 align="center"> Subcontract No : {{$subcontract->contract_no}}</h4> 
        <div class="invoice-box  ">
            <table class="data" cellpadding="0" cellspacing="0"  style=" border: 1px solid black;width:100%;" >
                <tr>
                    <td class="strong"> Contract No: </td> <td >{{$subcontract->contract_no}}   </td>  
                    <td  class="strong" align="left">   Contract Company: </td> <td>{{$subcontract->company->name_en}}  </td>
                            
                                </tr>
                                <tr>
                                <td > Start Date: </td> <td>{{$subcontract->start_date}}   </td>  
                                    
                                
                                    <td align="left">   End Date: </td><td>{{$subcontract->end_date}}  </td>
                                
                                
                                
                                </tr>
                                <tr>
                                <td > Equipment Count: </td><td>{{$subcontract->equipment_count}}  </td>      
                                        
                                
                                    <td align="left">    Price:</td><td> {{$subcontract->price}}   </td>    
                                
                                
                                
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
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Return parts report</title>
    
    <style>
        
    table
    {
        width: 100%;
    }
    
    .table_content thead tr
    {
          background-color: rgb(127, 161, 228) ;
        color:white ;

        
    }
     .table_content  th 
     {
         padding: 7px ;
     }
     .table_content td
     {
         padding: 5px ;
     }

     .table_content tbody tr 
     {
         border: 1px solid gray ;
     }


    </style>
</head>

<body>
         
    <table style="font-size: 14px;">
        <tr>
            <td align="left">
                {{$project->country_en}}<br>
                {{$project->ministry_en}}<br>
                {{$project->project_en}}<br>
                {{$project->department_en}}<br>
                {{$project->contractor_en}}
            </td>
                    
                <td  align="center">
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
   
    <table class=" table_content " style="font-size: 11px;text-align: center">


    <thead>
    <tr>
        <th>#</th>
        <th>@lang('site.take_no')</th>
        <th>@lang('site.takedate')</th>
        <th>@lang('site.workorder')</th>
       
     
    </tr>
    </thead>
    
    <tbody>
    @foreach ($takeparts as $index=>$takepart)
        <tr>
        <td>  {{$loop->iteration}}</td>
        <td>{{ $takepart->take_no }}</td>
        <td>{{ $takepart->take_date }}</td>

            <td>{{ $takepart->workorder_id }}</td>
         
           
            
            
        </tr>
    
    @endforeach
    </tbody>

</table><!-- end of table -->
  
   
</body>
</html>
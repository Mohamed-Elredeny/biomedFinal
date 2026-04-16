<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    /* @media print {
        @page {
            size: 3in 1.5in;
        }
    } */
</style>

{{-- echo '<img src="data:image/png;base64,' .
                DNS1D::getBarcodePNG($equipment->code, 'C128') .
                '" alt="barcode"   />'; 
                
                 echo DNS1D::getBarcodeSVG('4445645656', 'C39', 1, 35);
                --}}

@foreach ($equipments as $index => $equipment)
    <div style= "page-break-after: always;">

        <table>
            <tr>
                <th>
                    @php
                        echo '<img src="data:image/png;base64,' .
                            DNS1D::getBarcodePNG($equipment->code, 'C39', 1, 35) .
                            '" alt="barcode"   />';
                    @endphp

                </th>
                <th>
                    @php
                        echo $equipment->code;
                    @endphp
                </th>

            </tr>

        </table>






    </div>
@endforeach

<script>
    window.print();
</script>

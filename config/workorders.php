<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Corrective orders — closing on the requester's behalf
    |--------------------------------------------------------------------------
    |
    | A corrective order is closed by whoever asked for it. If they do not
    | answer within this many days of being told the work is finished, the
    | system closes it for them (and says so on the order). They are reminded
    | once, half-way through. Set to 0 to never close automatically.
    |
    */

    'auto_close_days' => (int) env('CORRECTIVE_AUTO_CLOSE_DAYS', 7),

];

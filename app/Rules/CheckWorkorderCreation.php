<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use App\Models\Workorder;

class CheckWorkorderCreation implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (request()->input('type')== 'Corrective'){
              $eq= request()->input('equipment') ;
        $existing = Workorder::where('equipment_id',$eq)->where('type', 'Corrective')->where('wo_status','<>' ,'Closed') ->exists() ;
        if ($existing) {
          
            $fail('title','You cannot create this item now. A similar item was posted by you within the last 24 hours.');
        }
        }
      



        // $userId = request()->input('user'); 
        
        // // 2. Define your complex query conditions
        // $isDuplicate = Post::where('user_id', $userId)
        //     ->where('title', 'LIKE', '%' . $value . '%') // Example of "similar" check
        //     ->where('created_at', '>=', now()->subHours(24))
        //     ->exists();

        // // 3. If the check fails (i.e., the item is a "non-unique" duplicate)
        // if ($isDuplicate) {
        //     $fail('You cannot create this item now. A similar item was posted by you within the last 24 hours.');
        // }
    }
}

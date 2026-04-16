<?php

namespace App\Nova\Fields;

use Laravel\Nova\Fields\Field;
use Laravel\Nova\Http\Requests\NovaRequest;

class JsJsonField extends Field
{
    public $component = 'js-json-field';
    
    public $showOnIndex = false;
    public $showOnDetail = false;
    public $showOnCreating = true;
    public $showOnUpdating = false;
    
    protected $jsArrayName;
    
    public function __construct($name, $attribute = null, $jsArrayName = null)
    {
        parent::__construct($name, $attribute);
        $this->jsArrayName = $jsArrayName ?? $attribute;
        $this->hideFromIndex();
        $this->hideFromDetail();
    }
    
    public function fill($request, $model)
    {
        return function ($model, $attribute) use ($request) {
            $value = $request->input($attribute);
            if ($value) {
                $decoded = json_decode($value, true);
                if (is_array($decoded)) {
                    $model->{$attribute} = $decoded;
                }
            }
        };
    }
    
    public function toHtml()
    {
        return '<input type="hidden" v-model="' . e($this->attribute) . '" name="' . e($this->attribute) . '" id="' . e($this->attribute) . '_field">';
    }
}

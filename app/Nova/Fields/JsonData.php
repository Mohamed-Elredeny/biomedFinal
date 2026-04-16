<?php

namespace App\Nova\Fields;

use Laravel\Nova\Contracts\Storable;
use Laravel\Nova\Fields\Field;

class JsonData extends Field
{
    public $component = 'json-data-field';
    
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
                $model->{$attribute} = json_decode($value, true);
            }
        };
    }
    
    public function resolve($resource, $attribute = null)
    {
        $attribute = $attribute ?? $this->attribute;
        $this->value = $resource->{$attribute};
    }
}

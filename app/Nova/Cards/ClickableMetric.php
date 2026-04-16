<?php

namespace App\Nova\Cards;

use Laravel\Nova\Card;

class ClickableMetric extends Card
{
    public $component = 'clickable-metric';
    
    protected $link;
    protected $icon;
    protected $iconBackground;

    public function __construct($title = '', $link = null)
    {
        parent::__construct();
        $this->title($title);
        $this->link($link);
    }

    public function link($link)
    {
        $this->link = $link;
        return $this;
    }

    public function icon($icon, $background = 'bg-blue-500')
    {
        $this->icon = $icon;
        $this->iconBackground = $background;
        return $this;
    }

    public function jsonSerialize(): array
    {
        return array_merge(parent::jsonSerialize(), [
            'link' => $this->link,
            'icon' => $this->icon,
            'iconBackground' => $this->iconBackground ?? 'bg-blue-500',
        ]);
    }
}

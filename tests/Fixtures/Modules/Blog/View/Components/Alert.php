<?php

namespace Modules\Blog\View\Components;

use Illuminate\View\Component;

class Alert extends Component
{
    public function __construct(public string $message = 'Default alert')
    {
    }

    public function render()
    {
        return view('blog::alert', ['message' => $this->message]);
    }
}

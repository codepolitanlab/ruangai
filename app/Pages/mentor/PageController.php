<?php

namespace App\Pages\mentor;

class PageController extends \App\Pages\comentor\PageController
{
    public $data = [
        'page_title'  => 'Mentor',
        'module'      => 'mentor',
        'active_page' => 'mentor',
        'body_class'  => 'rd-dashboard-page',
        'data_url'    => '/mentor/data/',
    ];
}

<?php

use App\Services\MQ5Service;

if (! function_exists('mq5')) {
    /**
     * Access the MQ5 Service.
     *
     * @return MQ5Service
     */
    function mq5()
    {
        return app(MQ5Service::class);
    }
}

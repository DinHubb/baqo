<?php

return [

    /*
     * The city served. Janaza times are always local to it, wherever the
     * visitor is, and the coordinates are used to calculate prayer times.
     */
    'timezone' => 'Asia/Dushanbe',
    'latitude' => 38.56,
    'longitude' => 68.77,

    /*
     * Asr begins when a shadow is this many times longer than the object
     * (plus its noon shadow): 2 in the Hanafi school.
     */
    'asr_shadow_factor' => 2,

    /*
     * Minutes the crew needs before the janaza; the extra time is for a
     * remote cemetery zone or a high floor without a lift.
     */
    'reserve_minutes' => [
        'base' => 270,
        'extra' => 30,
        'high_floor' => 5,
        'remote_zones' => ['В'],
    ],

    /*
     * The farewell (vidolash) starts this many minutes before the janaza.
     */
    'farewell_minutes_before' => 60,

];

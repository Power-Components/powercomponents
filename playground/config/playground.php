<?php

return [
    /*
     * Origins allowed to embed the playground in an iframe (CSP frame-ancestors)
     * and to receive its height messages. Space separated.
     */
    'docs_origins' => array_values(array_filter(explode(' ', (string) env('PLAYGROUND_DOCS_ORIGINS', 'http://localhost:5199')))),
];

<?php

return [

    // The route() helper is bundled by Vite (ziggy-js), only the route list
    // is printed into the page.
    'skip-route-function' => true,

    // Visitors only learn about storefront routes. The admin route map is
    // sent to signed in admins only, see resources/views/app.blade.php.
    'groups' => [
        'store' => ['home', 'search', 'locale', 'products.*', 'checkout', 'invoices.*', 'pages.*', 'customer.*', 'admin.login', 'admin.login.store'],
        'admin' => ['home', 'search', 'locale', 'products.*', 'checkout', 'invoices.*', 'pages.*', 'customer.*', 'admin.*'],
    ],

];

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Allowed Frame Ancestors for Public Showcase Pages
    |--------------------------------------------------------------------------
    |
    | Applied only to unauthenticated GET/HEAD responses on public showcase
    | routes (/, /programs, /programs/*) so portfolio previews (e.g. JuruKode)
    | can embed SocialCare cleanly, while login, dashboard, API, and payment
    | routes remain protected by X-Frame-Options: SAMEORIGIN.
    |
    */
    'showcase_frame_ancestors' => env(
        'SECURITY_SHOWCASE_FRAME_ANCESTORS',
        "'self' https: http://localhost:* http://127.0.0.1:*"
    ),

];

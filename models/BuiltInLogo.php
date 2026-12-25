<?php

namespace app\models;

/**
 * The logo shipped with the code. It has fixed attributes, so it also works without the logo tables.
 */
class BuiltInLogo extends LogoVersion {
    public function attributes() {
        return ['id', 'type', 'name', 'tooltip', 'link_url', 'svg'];
    }
}

<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

namespace OAuth2;

interface RequestInterface
{
    public function query($name, $default = null);

    public function request($name, $default = null);

    public function server($name, $default = null);

    public function headers($name, $default = null);

    public function getAllQueryParameters();
}

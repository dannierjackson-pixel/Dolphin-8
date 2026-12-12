<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

bx_import('BxDolMemberInfo');

/**
 * Member info objects.
 */
class BxPhotosMemberInfo extends BxDolMemberInfo
{
    /**
     * Constructor
     * @param $aObject array of member info options
     */
    public function __construct($aObject)
    {
        parent::__construct($aObject);
    }

    /**
     * Get member avatar from profile photos
     */
    public function get ($aData)
    {
        $sUrl = '';

        switch ($this->_sObject) {
        	case 'bx_photos_thumb_2x':
	            $sUrl = BxDolService::call('photos', 'profile_photo', array($aData['ID'], 'browse'), 'Search');
	            break;

	        case 'bx_photos_thumb':
	        case 'bx_photos_icon_2x':
	            $sUrl = BxDolService::call('photos', 'profile_photo', array($aData['ID'], 'thumb'), 'Search');
	            break;

	        case 'bx_photos_icon':
	            $sUrl = BxDolService::call('photos', 'profile_photo', array($aData['ID'], 'icon'), 'Search');
	            break;
        }

        if (!empty($sUrl))
            return $sUrl;

        if ('bx_photos_thumb' == $this->_sObject || 'bx_photos_icon' == $this->_sObject || 'bx_photos_thumb_2x' == $this->_sObject || 'bx_photos_icon_2x' == $this->_sObject)
            return getDefaultProfileThumbUrl();

        return parent::get($aData);
    }

    public function isAvatarSearchAllowed ()
    {
        return false;
    }

    public function isSetAvatarFromDefaultAlbumOnly ()
    {
        return true;
    }    
}

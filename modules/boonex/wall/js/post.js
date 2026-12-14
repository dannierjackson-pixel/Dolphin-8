function BxWallPost(oOptions) {    
    this._sActionsUrl = oOptions.sActionUrl;
    this._sObjName = oOptions.sObjName == undefined ? 'oWallPost' : oOptions.sObjName;
    this._iOwnerId = oOptions.iOwnerId == undefined ? 0 : parseInt(oOptions.iOwnerId);
    this._iGlobAllowHtml = 0;
    this._sAnimationEffect = oOptions.sAnimationEffect == undefined ? 'slide' : oOptions.sAnimationEffect;
    this._iAnimationSpeed = oOptions.iAnimationSpeed == undefined ? 'slow' : oOptions.iAnimationSpeed;
    this._aHtmlIds = oOptions.aHtmlIds == undefined ? {} : oOptions.aHtmlIds;
    this._oRequestParams = oOptions.oRequestParams == undefined ? {} : oOptions.oRequestParams;
}

BxWallPost.prototype.changePostType = function(oElement) {
    var $this = this;
    var sId = $(oElement).attr('id');
    var sType = sId.substr(sId.lastIndexOf('-') + 1, sId.length);
    
    var sSubType = '';
    if($(oElement).is('select'))
    	sSubType = $(oElement).val();

    this.loading();

    //--- Change Control ---//
    if($(oElement).is('a'))
    	$(oElement).parent().siblings('.active:visible').hide().siblings('.notActive:hidden').show().siblings('#' + sId + '-pas:visible').hide().siblings('#' + sId + '-act:hidden').show();

    //--- Change Content ---//
    var oContents = $(oElement).parents('.disignBoxFirst').find('.wall-ptype-cnt');
    if((sType == 'photo' || sType == 'sound' || sType == 'video') && sSubType != '' ) {
        jQuery.post (
            $this._sActionsUrl + 'get_uploader/' + this._iOwnerId + '/' + sType + (sSubType && sSubType.length >0 ? '/' + sSubType : ''),
            {},
            function(sResult) {
            	if($.trim(sResult).length) {
            		var oContent = oContents.filter('.wall_' + sType);
            		if(oContent.is(':visible')) {
	            		oContent.bxwallanim('hide', $this._sAnimationEffect, $this._iAnimationSpeed, function() {
	            			$(this).html(sResult).addWebForms().bxwallanim('show', $this._sAnimationEffect, $this._iAnimationSpeed, function() {
	            				$this.loading(false);
	            			});
	            		});

	            		return;
            		}

            		oContent.html(sResult).addWebForms();
            		$this._animContent(oElement, sType);
            	}
            }
        );
    }
    else
        this._animContent(oElement, sType);
};


BxWallPost.prototype.postSubmit = function(oForm) {
	this.loading();

    return true;
};

/**
 * Put the text of a post in the editor, so the author can change it.
 */
BxWallPost.prototype.editPost = function(iPostId) {
    var $this = this;
    var aLabels = window.oWallPostLabels || {save: 'Save', cancel: 'Cancel', submit: 'Submit'};

    var oData = this._getDefaultData();
    oData['WallPostId'] = iPostId;

    jQuery.post(
        this._sActionsUrl + 'get_post_text/',
        oData,
        function(sContent) {
            if(!jQuery.trim(sContent).length)
                return;

            var oForm = jQuery('#WallPostText');
            if(!oForm.length)
                return;

            if(window.tinymce && tinymce.get('wall_post_text'))
                tinymce.get('wall_post_text').setContent(sContent);
            else
                oForm.find('textarea[name=content]').val(sContent);

            oForm.find('input[name=WallPostAction]').val('edit');
            if(!oForm.find('input[name=WallPostId]').length)
                oForm.append('<input type="hidden" name="WallPostId" value="" />');
            oForm.find('input[name=WallPostId]').val(iPostId);

            var oSubmit = oForm.find('input[type=submit]');
            oSubmit.val(aLabels.save);

            if(!oForm.find('a.wall-post-cancel').length) {
                oSubmit.after('<a class="wall-post-cancel" href="javascript:void(0)">' + aLabels.cancel + '</a>');
                oForm.find('a.wall-post-cancel').on('click', function() {
                    $this.cancelEdit();
                });
            }

            jQuery('html, body').animate({scrollTop: oForm.offset().top - 20}, 300);
        }
    );
};

/**
 * Leave the edit mode and empty the editor.
 */
BxWallPost.prototype.cancelEdit = function() {
    var aLabels = window.oWallPostLabels || {save: 'Save', cancel: 'Cancel', submit: 'Submit'};

    var oForm = jQuery('#WallPostText');
    if(!oForm.length)
        return;

    oForm.find('input[name=WallPostAction]').val('post');
    oForm.find('input[name=WallPostId]').remove();
    oForm.find('input[type=submit]').val(aLabels.submit);
    oForm.find('a.wall-post-cancel').remove();

    if(window.tinymce && tinymce.get('wall_post_text'))
        tinymce.get('wall_post_text').setContent('');
    else
        oForm.find('textarea[name=content]').val('');
};

BxWallPost.prototype.loading = function(bShow) {
	$('#' + this._aHtmlIds['loading']).bx_loading(bShow);
};

BxWallPost.prototype._getPost = function(oElement, iPostId) {
    var $this = this;
    var oData = this._getDefaultData();
    oData['WallPostId'] = iPostId;

    // Hide Loading in Post block.
    this.loading(false);

    // Show Loading in View block. 
    var oLoading = $('#bx-wall-view-loading');
    if(oLoading)
    	oLoading.bx_loading();

    jQuery.post (
        this._sActionsUrl + 'get_post/',
        oData,
        function(sResult) {
        	if(oLoading)
            	oLoading.bx_loading();

        	if($.trim(sResult).length) {
        		if(!$('.wall-view .wall-events div.wall-divider-today').is(':visible'))
                    $('.wall-view .wall-events div.wall-divider-today').show();

        		if(!$('.wall-view .wall-events div.wall-load-more').is(':visible'))
                    $('.wall-view .wall-events div.wall-load-more').show();

        		if($('.wall-view .wall-events .wall-empty').is(':visible'))
                    $('.wall-view .wall-events .wall-empty').hide();

                $('.wall-view .wall-events div.wall-divider-today').after($(sResult).hide()).next('.wall-event:hidden').bxwallanim('show', $this._sAnimationEffect, $this._iAnimationSpeed, function() {
                	$(this).find('a.bx-link').dolEmbedly();
                });
        	}
        }
    );
};

BxWallPost.prototype._getDefaultData = function () {
    return {WallOwnerId: this._iOwnerId};
};

BxWallPost.prototype._animContent = function(oElement, sType) {
    var $this = this;
    this.loading();

    $(oElement).parents('.disignBoxFirst').find('.wall-ptype-cnt:visible').bxwallanim('hide', this._sAnimationEffect, this._iAnimationSpeed, function() {
        $(this).siblings('.wall-ptype-cnt').filter('.wall_' + sType).bxwallanim('show', $this._sAnimationEffect, $this._iAnimationSpeed, function() {
        	$this.loading(false);
        });
    });
};

BxWallPost.prototype._err = function (oElement, bShow, sMessage) {    
	if (bShow && !$(oElement).next('.wall-post-err').length)
        $(oElement).after(' <b class="wall-post-err">' + sMessage + '</b>');
    else if (!bShow && $(oElement).next('.wall-post-err').length)
        $(oElement).next('.wall-post-err').remove();    
};

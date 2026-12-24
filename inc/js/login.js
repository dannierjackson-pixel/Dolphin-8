function validateLoginForm(eForm) {
	if (! eForm)
		return false;
    
    $(eForm).ajaxSubmit({
        success: function(sResponce) {
            if(sResponce == 'OK')
                eForm.submit();
            else {
                var sErrKey = $(eForm).hasClass('admin_login_form') ? '_PROFILE_ERR' : '_MEMBER_LOGIN_ERR';
                alert(_t(sErrKey));
            }
        }
    });
}
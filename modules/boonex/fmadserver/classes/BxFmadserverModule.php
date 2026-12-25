<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 *
 * Based on FM Client Ad Server (Family Market CMS).
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolModule.php');

class BxFmadserverModule extends BxDolModule
{
    function __construct(&$aModule)
    {
        parent::__construct($aModule);

        require_once($this->_oConfig->getClassPath() . 'BxFmadserverLib.php');

        $GLOBALS['fmads_home_path'] = $this->_oConfig->getHomePath();
        $GLOBALS['fmads_home_url'] = $this->_oConfig->getHomeUrl();
        $GLOBALS['fmads_pdo'] = $this->_oDb->getPdo();
        $GLOBALS['fmads_template'] = $this->_oTemplate;

        fmads_session_start();
    }

    private function _includePage($sFile)
    {
        require($this->_oConfig->getHomePath() . 'classes/pages/' . $sFile);
    }

    //---------------------------------------------------------- front pages

    function actionHome()
    {
        $pdo = $this->_oDb->getPdo();
        if (fmads_current_user($pdo) !== null) {
            header('Location: ' . fmads_url('dashboard'));
            exit;
        }
        $this->_includePage('login.php');
    }

    function actionLogin()
    {
        $this->_includePage('login.php');
    }

    function actionRegister()
    {
        $this->_includePage('register.php');
    }

    function actionLogout()
    {
        $this->_includePage('logout.php');
    }

    function actionDashboard()
    {
        $this->_includePage('dashboard.php');
    }

    function actionAds()
    {
        $this->_includePage('ads.php');
    }

    function actionAd()
    {
        $this->_includePage('ad.php');
    }

    function actionCreateAd()
    {
        $this->_includePage('create-ad.php');
    }

    function actionEditAd()
    {
        $this->_includePage('edit-ad.php');
    }

    function actionDeleteAd()
    {
        $this->_includePage('delete-ad.php');
    }

    function actionAccount()
    {
        $this->_includePage('account.php');
    }

    function actionTopUp()
    {
        $this->_includePage('top-up.php');
    }

    function actionTopUpSuccess()
    {
        $this->_includePage('top-up-success.php');
    }

    function actionAdminOverview()
    {
        $this->_includePage('admin-overview.php');
    }

    function actionAdminAds()
    {
        $this->_includePage('admin-ads.php');
    }

    function actionAdminPricing()
    {
        $this->_includePage('admin-pricing.php');
    }

    function actionAdminUsers()
    {
        $this->_includePage('admin-users.php');
    }

    function actionAdminUser()
    {
        $this->_includePage('admin-user.php');
    }

    //---------------------------------------------------------- raw endpoints

    function actionExportAdStats()
    {
        $this->_includePage('export-ad-stats.php');
    }

    function actionServeAd()
    {
        $this->_includePage('serve-ad.php');
    }

    function actionClickAd()
    {
        $this->_includePage('click-ad.php');
    }

    function actionStripeWebhook()
    {
        $this->_includePage('stripe-webhook.php');
    }

    //---------------------------------------------------------- admin side

    function actionAdministration()
    {
        require_once(BX_DIRECTORY_PATH_INC . 'admin_design.inc.php');
        $logged['admin'] = member_auth(1, true, true);

        $pdo = $this->_oDb->getPdo();
        $sError = '';
        $bSaved = (($_GET['saved'] ?? '') === '1');

        $adminRow = false;
        $stmt = $pdo->query(
            "SELECT id, display_name, email
             FROM `bx_fmadserver_users`
             WHERE role = 'admin'
             ORDER BY id ASC
             LIMIT 1"
        );
        if ($stmt)
            $adminRow = $stmt->fetch();

        $sFormName = $adminRow ? (string)$adminRow['display_name'] : '';
        $sFormEmail = $adminRow ? (string)$adminRow['email'] : '';

        $sGeoSource = fmads_setting_get($pdo, 'geo_source', 'traffic') === 'local' ? 'local' : 'traffic';
        $sGeoFile = fmads_setting_get($pdo, 'geo_file', '');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $sFormName = trim((string)($_POST['admin_name'] ?? ''));
            $sFormEmail = strtolower(trim((string)($_POST['admin_email'] ?? '')));
            $sPassword = (string)($_POST['admin_password'] ?? '');

            $sPostGeoSource = (($_POST['geo_source'] ?? 'traffic') === 'local') ? 'local' : 'traffic';
            $sPostGeoFile = trim((string)($_POST['geo_file'] ?? ''));
            $sGeoSource = $sPostGeoSource;
            $sGeoFile = $sPostGeoFile;
            $aGeoCheck = $sPostGeoSource === 'local'
                ? fmads_geo_local_validate($sPostGeoFile)
                : array('ok' => true, 'error' => '');

            if (!fmads_verify_csrf($_POST['csrf'] ?? null)) {
                $sError = _t('_bx_fmadserver_admin_err_csrf');
            } elseif ($sFormName === '' || mb_strlen($sFormName) > 100) {
                $sError = _t('_bx_fmadserver_admin_err_name');
            } elseif (!filter_var($sFormEmail, FILTER_VALIDATE_EMAIL)) {
                $sError = _t('_bx_fmadserver_admin_err_email');
            } elseif ($sPassword !== '' && strlen($sPassword) < 12) {
                $sError = _t('_bx_fmadserver_admin_err_password');
            } elseif (!$adminRow && $sPassword === '') {
                $sError = _t('_bx_fmadserver_admin_err_password');
            } elseif ($sPostGeoSource === 'local' && empty($aGeoCheck['ok'])) {
                $sError = _t('_bx_fmadserver_geo_err_file', (string)($aGeoCheck['error'] ?? ''));
            } else {
                try {
                    $checkId = $adminRow ? (int)$adminRow['id'] : 0;
                    $check = $pdo->prepare(
                        'SELECT id FROM `bx_fmadserver_users`
                         WHERE email = :email AND id <> :id LIMIT 1'
                    );
                    $check->execute(array('email' => $sFormEmail, 'id' => $checkId));
                    if ($check->fetch()) {
                        $sError = _t('_bx_fmadserver_admin_err_email_exists');
                    } elseif ($adminRow) {
                        if ($sPassword !== '') {
                            $upd = $pdo->prepare(
                                "UPDATE `bx_fmadserver_users`
                                 SET display_name = :name, email = :email, password_hash = :hash
                                 WHERE id = :id"
                            );
                            $upd->execute(array(
                                'name' => $sFormName,
                                'email' => $sFormEmail,
                                'hash' => password_hash($sPassword, PASSWORD_DEFAULT),
                                'id' => (int)$adminRow['id'],
                            ));
                        } else {
                            $upd = $pdo->prepare(
                                "UPDATE `bx_fmadserver_users`
                                 SET display_name = :name, email = :email
                                 WHERE id = :id"
                            );
                            $upd->execute(array(
                                'name' => $sFormName,
                                'email' => $sFormEmail,
                                'id' => (int)$adminRow['id'],
                            ));
                        }
                    } else {
                        $ins = $pdo->prepare(
                            "INSERT INTO `bx_fmadserver_users`
                                (display_name, email, password_hash, role, status)
                             VALUES
                                (:name, :email, :hash, 'admin', 'active')"
                        );
                        $ins->execute(array(
                            'name' => $sFormName,
                            'email' => $sFormEmail,
                            'hash' => password_hash($sPassword, PASSWORD_DEFAULT),
                        ));
                    }

                    if ($sError === '') {
                        foreach (array('stripe_secret_key', 'stripe_publishable_key', 'stripe_webhook_secret') as $sKey) {
                            $sVal = trim((string)($_POST[$sKey] ?? ''));
                            if ($sVal !== '')
                                fmads_setting_set($pdo, $sKey, $sVal);
                        }

                        fmads_setting_set($pdo, 'articles_iframe_enabled', !empty($_POST['articles_iframe_enabled']) ? '1' : '0');
                        fmads_setting_set($pdo, 'geo_source', $sPostGeoSource);
                        fmads_setting_set($pdo, 'geo_file', $sPostGeoFile);

                        header('Location: ' . fmads_url('administration', array('saved' => 1)));
                        exit;
                    }
                } catch (Throwable $e) {
                    error_log('FM Ad Server settings save failed: ' . $e->getMessage());
                    $sError = _t('_bx_fmadserver_admin_err_save');
                }
            }
        }

        $aData = array(
            'saved' => $bSaved,
            'error' => $sError,
            'admin_exists' => (bool)$adminRow,
            'admin_email_saved' => $adminRow ? (string)$adminRow['email'] : '',
            'admin_name' => $sFormName,
            'admin_email' => $sFormEmail,
            'stripe_secret_set' => fmads_stripe_secret($pdo) !== '',
            'stripe_publishable_set' => fmads_stripe_publishable($pdo) !== '',
            'stripe_webhook_set' => fmads_stripe_webhook_secret($pdo) !== '',
            'articles_iframe_enabled' => fmads_articles_iframe_enabled($pdo),
            'webhook_url' => fmads_url('stripeWebhook'),
            'geo_source' => $sGeoSource,
            'geo_file' => $sGeoFile,
            'geo_status' => fmads_geo_admin_status($pdo, $sGeoSource, $sGeoFile),
        );

        $this->_oTemplate->showAdminPage(
            _t('_bx_fmadserver_admin_title'),
            $this->_oTemplate->adminSettingsHtml($aData)
        );
    }
}

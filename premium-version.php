<?php
/**
 * -----------------------------------------
 * RSS Grabber free v3.01 - 2026-12-31
 * -----------------------------------------
 * @copyright Copyright 2011, Schubertmedia/Nico Schubert
 * @link http://www.php-space.info/rss-grabber/ - Dokumentation und Informationen rund um das PHP Script.
 * @version free v3.01 (PHP 8.5)
 * @abstract
 * Das Script darf kostenlos verwendet werden. Es müssen aber alle Copyright Hinweise erhalten bleiben.
 * Für einen einmaligen Betrag von 9,95 EUR erhalten Sie die Premium-Version. In der Premium-Version sind keine
 * sichtbaren Copyright Hinweise mehr enthalten. Daduch unterstutzen Sie die Weiterentwiklung und würdigen diese Arbeit.
 */
if (file_exists(__DIR__ . '/inc/config.php') === false) {
    if (headers_sent() === false) {
        header('Location: ./install/');
    }
    exit;
}
require_once(__DIR__ . '/inc/config.php');
require_once(__DIR__ . '/db.php');
require_once(__DIR__ . '/classes/function.php');
require_once(__DIR__ . '/classes/parase.php');
// Öffentliche Seite: auth.php nur für den Zugangspunkt der Navigation,
// ohne jedem Besucher eine Sitzung anzulegen.
define('RSSG_SESSION_NUR_MIT_COOKIE', true);
require_once(__DIR__ . '/inc/auth.php');
$lang=[];
$lang_formular=[];
$lang_navigation_top=[];
$lang_navigation_top['zugang'] = rssg_nav_zugang();
$lang_formular['meldung']='';

$template_formular = new PARSE;
$template_formular -> TEMPLATE ($lang_formular,  __DIR__.'/tpl/premium_version.html');
$lang['inhalt']=$template_formular ->TEMPLATE_RETURN();

$template_navigation = new PARSE;
$template_navigation -> TEMPLATE ($lang_navigation_top,  __DIR__.'/tpl/navigation.html');
$lang['navigation']=$template_navigation ->TEMPLATE_RETURN();

$template = new PARSE;
$template -> TEMPLATE ($lang,  __DIR__.'/tpl/layout.html');
$template -> TEMPLATE_AUSGABE();
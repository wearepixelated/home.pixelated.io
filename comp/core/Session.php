<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:56:37
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/Session.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2023-09-15 07:31:15

------------------------------------------------------------------------------*/

namespace homeadmin\core;

/** @package homeadmin\core */
class Session
{
    protected const FLASH_KEY = 'flash_messages';

    
    public function __construct()
    {

        ini_set( 'session.cookie_domain', $_ENV['SESSION_COOKIE_DOM']);
        ini_set( 'session.gc_maxlifetime', $_ENV['SESSION_TIMEOUT'] );
        ini_set( 'session.cookie_lifetime', $_ENV['SESSION_TIMEOUT']);

        session_start();

        if($_ENV['SESSION_EN_ROLLING'] == 1 ){
            setcookie(  "PHPSESSID", 
                        session_id(), 
                        [
                            'expires' => time() + $_ENV['SESSION_TIMEOUT'],
                            'path' =>  '/',
                            'domain' => $_ENV['SESSION_COOKIE_DOM'],
                            'secure' => true,
                            'httponly' => true,
                            'samesite' => 'None'
                       ]);
        }
        
        $flashMessages = $_SESSION[self::FLASH_KEY] ?? [];
        foreach ($flashMessages as $key => &$flashMessage) {
            $flashMessage['remove'] = true;
        }
        $_SESSION[self::FLASH_KEY] = $flashMessages;
    }

    public function setFlash($key, $message)
    {
        $_SESSION[self::FLASH_KEY][$key] = [
            'remove' => false,
            'value' => $message
        ];
    }

    public function getFlash($key)
    {
        return $_SESSION[self::FLASH_KEY][$key]['value'] ?? false;
    }

    public function set($key, $value)
    {
        $_SESSION[$key] = $value;
    }

    public function get($key)
    {
        return $_SESSION[$key] ?? false;
    }

    public function remove($key)
    {
        unset($_SESSION[$key]);
    }

    public function __destruct()
    {
        $this->removeFlashMessages();
    }

    private function removeFlashMessages()
    {
        $flashMessages = $_SESSION[self::FLASH_KEY] ?? [];
        foreach ($flashMessages as $key => $flashMessage) {
            if ($flashMessage['remove']) {
                unset($flashMessages[$key]);
            }
        }
        $_SESSION[self::FLASH_KEY] = $flashMessages;
    }
}
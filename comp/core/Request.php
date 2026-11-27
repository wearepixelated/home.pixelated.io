<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:55:28
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/Request.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2024-07-19 12:57:13

------------------------------------------------------------------------------*/

namespace homeadmin\core;

/** @package homeadmin\core */
class Request
{

    public string $url = '';

    public function __construct()
    {
        if ( $_ENV['DEBUG_ELOG'] && $_ENV['DEBUG_IO'] && isset($_REQUEST) ) {
            $body = $this->getBody();
            $str =  PHP_EOL . " >>>>> ";
            $str .=  PHP_EOL . ' > DEBUG ADM - ' . strtoupper($this->getMethod()) . ' > ' . $this->getUrl() . PHP_EOL;
            $str .= ' > DEBUG ADM - IP  > ' . $_SERVER['REMOTE_ADDR'] . PHP_EOL;
            $str .= (isset($_SERVER['HTTP_X_REAL_IP'])) ? ' > DEBUG ADM - REAL IP > ' . $_SERVER['HTTP_X_REAL_IP'] . PHP_EOL : PHP_EOL;

            foreach( $body as $k => $v) {
               if(is_array($v)) {
                    foreach( $v as $kk => $vv ) {
                        $str .= '     |-[' . $k . '] => ' . $kk . ' - ' . $vv . PHP_EOL;
                    }
                }else {
                    $v = ( !in_array($k, ['password', 'passwordConfirm' ]) ) ? $v : '*********'; // Prevent password bleed to logs
                    $str .= '  |-[' . $k . '] => ' . $v . PHP_EOL;
                }
            }
            $str .= " <<<<< " . PHP_EOL . " ^ " . PHP_EOL . " | ";
            error_log($str);
        }

        $this->getUrl();
    }

    /**
     * Gets the HTTP method.
     *
     * @return     string  The method type.
     */
    public function getMethod(): string
    {
        return strtolower($_SERVER['REQUEST_METHOD']);
    }


    /**
     * Gets the HTTP content type.
     *
     * @return     string  The content type.
     */
    public function getContentType(): string
    {
        return strtolower($_SERVER['CONTENT_TYPE']);
    }


    /**
     * Gets the url.
     *
     * @return     string  The url.
     */
    public function getUrl(): string
    {
        $path = $_SERVER['REQUEST_URI'];
        
        $position = strpos($path, '?');
        if ($position !== false) {
            $path = substr($path, 0, $position);
        }

        $this->url = $path;

        return $path;
    }


     /**
     * Gets the first section of the url.
     *
     * @return     string  The first section of the  url.
     */
    public function sectionMatch( string $section): bool
    {
    
        return ( strtok($_SERVER['REQUEST_URI'], '/') == strtok($section, '/') );
    }


    /**
     * Determines if the HTTP Method is get.
     *
     * @return     bool  True if get, False otherwise.
     */
    public function isGet(): bool
    {
        return $this->getMethod() === 'get';
    }


    /**
     * Determines if the HTTP Method is post.
     *
     * @return     bool  True if post, False otherwise.
     */
    public function isPost(): bool
    {
        return $this->getMethod() === 'post';
    }


    /**
     * Determines if the HTTP Method is post/json.
     *
     * @return     string  True if json, False otherwise.
     */
    public function isJson(): bool
    {
        return ( $this->isPost() && $this->getContentType() === 'application/json');
    }


    /**
     * Was the page asked for by a script that swaps part of the page it already shows ( a live search, or a
     * tick refreshing a region ), not by the browser opening it. Set by refreshRegions() and liveForms.
     *
     * @return     bool  True if a live refresh, False otherwise.
     */
    public function isLiveRefresh(): bool
    {
        return ( ( $_SERVER['HTTP_X_LIVE_REFRESH'] ?? '' ) === '1' );
    }



    /**
     * Gets the HTTP body.
     *
     * @return     array  The body.
     */
    public function getBody()
    {
        $data = [];
        if ($this->isGet()) {
            foreach ($_GET as $key => $value) {
                $data[$key] = filter_input(INPUT_GET, $key, FILTER_SANITIZE_SPECIAL_CHARS);
            }
        }

        if ($this->isPost()) {
            foreach ($_POST as $key => $value) {
                if(!is_array($value)) {
                    $data[$key] = filter_input(INPUT_POST, $key, FILTER_SANITIZE_SPECIAL_CHARS);
                }else {
                    foreach( $value as $kkey => $vvalue ) {
                        $data[$key][$kkey] = filter_var( $vvalue, FILTER_SANITIZE_SPECIAL_CHARS);
                    }
                }
            }
        }

        if ($this->isJson()) {
            $json_str = file_get_contents('php://input');
            $json = json_decode($json_str);

            foreach ($json as $key => $value) {
                if ( !is_object( $value )) {
                    $data[$key] = filter_var( $value, FILTER_SANITIZE_SPECIAL_CHARS);
                }else {  // Handle the nested json objects
                    foreach ($value as $kkey => $vvalue) {
                        if ( !is_object( $vvalue )) {
                            $data[$key][$kkey] = filter_var( $vvalue, FILTER_SANITIZE_SPECIAL_CHARS);
                        }else {
                            foreach ($vvalue as $kkkey => $vvvalue) {
                                $data[$key][$kkey][$kkkey] = filter_var( $vvvalue, FILTER_SANITIZE_SPECIAL_CHARS);
                            }
                        }
                        
                    }
                }
                
            }
        }

        return $data;
    }


    /**
     * Take in a request and map an attribute to another
     *
     * @param      array  $map    The map
     *
     * @return     array  The body map.
     */
    public function getBodyMap( array $map ): array
    {
        // run through get Body first
        $data = $this->getBody();
        $mapped_data = [];
        foreach( $map as $from => $to ) {
            $mapped_data[$to] = $data[$from];
        }
        unset($data);
        return $mapped_data;

    }


}

<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:57:19
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/View.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2024-03-15 08:02:04

------------------------------------------------------------------------------*/

namespace homeadmin\core;

use Exception;

/** @package homeadmin\core */
class View
{
    public string $view_name = '';
    public string $title = '';

    /**
     * Render our view
     *
     * @param      string  $view    The view
     * @param      array   $params  The parameters
     *
     * @return     string  ( view HTML )
     */
    public function renderView(string $view, array $params): string
    {
        $this->view_name = $view;

        $layoutName = Application::$app->layout;
        if (Application::$app->controller) {
            $layoutName = Application::$app->controller->layout;
        }
        $viewContent = $this->renderViewOnly($view, $params);
        ob_start();
        include_once Application::$ROOT_DIR . "/comp/views/layouts/$layoutName.layout.php";
        $layoutContent = ob_get_clean();
        return str_replace('{{content}}', $viewContent, $layoutContent);
    }


    /**
     *  Render a view, omitting the layout wrapper
     *
     * @param      string  $view    The view
     * @param      array   $params  The parameters
     *
     * @return     string  ( VIEW )
     */
    public function renderViewOnly(string $view, array $params): string
    {
        $this->view_name = $view;

        foreach ($params as $key => $value) {
            $$key = $value;
        }
        ob_start();
            try
            {   if( !file_exists( Application::$ROOT_DIR . "/comp/views/$view.view.php" ) ){
                    throw new \Exception( "View -  /comp/views/$view.view.php could not be found in the file system." );
                }
                include Application::$ROOT_DIR . "/comp/views/$view.view.php";
            }catch (exception $exception) {
                include Application::$ROOT_DIR . "/comp/views/_error.view.php";
            }
        return ob_get_clean();
    }
}
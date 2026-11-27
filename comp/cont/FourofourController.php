<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:46:11
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/FourofourController.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2021-07-07 11:19:42

------------------------------------------------------------------------------*/

namespace homeadmin\cont;

use homeadmin\core\Controller;

/** @package homeadmin\cont */
class FourofourController extends Controller
{
    /**
     * Return the 404 index page
     *
     * @return     string  404 view
     */
    public function index(): string
    {
        http_response_code(404);
        $this->setLayout('fourofour');
        return $this->render('fourofour/fourofour.nologin');
    }
}

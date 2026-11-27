<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:50:44
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/form/Form.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2021-09-21 10:47:14

------------------------------------------------------------------------------*/

namespace homeadmin\core\form;


use homeadmin\core\Model;


class Form
{
    public static function begin($action, $method, $options = [])
    {
        $attributes = [];
        foreach ($options as $key => $value) {
            $attributes[] = "$key=\"$value\"";
        }
        echo sprintf('<form action="%s" method="%s" %s>', $action, $method, implode(" ", $attributes));
        return new Form();
    }

    public static function end()
    {
        echo '</form>';
    }

    public function field(Model $model, $attribute)
    {
        return new Field($model, $attribute);
    }

}
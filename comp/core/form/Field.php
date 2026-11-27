<?php 

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 09:15:32
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/form/Field.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2021-09-21 10:48:38

------------------------------------------------------------------------------*/

namespace homeadmin\core\form;


use homeadmin\core\Model;


class Field extends BaseField
{
    const TYPE_TEXT = 'text';
    const TYPE_PASSWORD = 'password';
    const TYPE_FILE = 'file';

    /**
     * Field constructor.
     *
     * @param \homeadmin\core\Model $model
     * @param string          $attribute
     */
    public function __construct(Model $model, string $attribute)
    {
        $this->type = self::TYPE_TEXT;
        parent::__construct($model, $attribute);
    }


    /**
     * render input fields
     *
     * @return     <type>  ( description_of_the_return_value )
     */
    public function renderInput()
    {
        return sprintf('<input type="%s" class="input%s" name="%s" value="%s">',
            $this->type,
            $this->model->hasError($this->attribute) ? ' invalid' : '',
            $this->attribute,
            $this->model->{$this->attribute},
        );
    }

    public function passwordField()
    {
        $this->type = self::TYPE_PASSWORD;
        return $this;
    }

}